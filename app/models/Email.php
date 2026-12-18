<?php

class Email
{
    public const PASSWORD_RESET_SUBJECT = 'Réinitialisation de votre mot de passe';

    private const CATEGORY_TYPES = [
        'compte' => ['compte_creation', 'compte_modification', 'mot_de_passe'],
        'reservation' => ['reservation_confirmation', 'reservation_annulation'],
        'paiement' => ['paiement_enregistre', 'paiement_retard'],
    ];

    public static function notifyAccount(PDO $database, int $userId, string $event): void
    {
        $messages = [
            'compte_creation' => [
                'Votre compte TaxiBrousse Manager est créé',
                'Votre compte TaxiBrousse Manager a été créé avec succès.',
            ],
            'compte_modification' => [
                'Les informations de votre compte ont été modifiées',
                'Les informations de votre compte TaxiBrousse Manager ont été modifiées.',
            ],
            'mot_de_passe' => [
                'Votre mot de passe a été modifié',
                'Le mot de passe de votre compte TaxiBrousse Manager a été modifié avec succès.',
            ],
        ];

        if (!isset($messages[$event])) {
            return;
        }

        self::notifySafely($database, static function () use ($database, $userId, $event, $messages): void {
            self::insert($database, $userId, $event, $messages[$event][0], $messages[$event][1]);
        });

        self::notifyAdministratorsOfAccountEvent($database, $userId, $event);
    }

    public static function passwordResetMessage(): string
    {
        return "Une demande de réinitialisation du mot de passe de votre compte TaxiBrousse Manager a été effectuée.\n\n"
            . "Pour choisir un nouveau mot de passe, utilisez le lien de réinitialisation associé à ce message. "
            . "Il est valable 30 minutes.\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message. "
            . 'Votre mot de passe actuel reste inchangé.';
    }

    public static function createPasswordReset(PDO $database, int $userId): int
    {
        $emailId = self::insert(
            $database,
            $userId,
            'mot_de_passe',
            self::PASSWORD_RESET_SUBJECT,
            self::passwordResetMessage()
        );

        self::notifySafely($database, static function () use ($database, $userId): void {
            $account = self::accountSummary($database, $userId);
            if ($account === null) {
                return;
            }

            self::insertForRole(
                $database,
                'administrateur',
                'mot_de_passe',
                'Demande de réinitialisation de mot de passe',
                sprintf(
                    '%s (%s) a demandé la réinitialisation de son mot de passe.',
                    $account['nom'],
                    $account['email']
                ),
                null,
                $userId
            );
        });

        return $emailId;
    }

    public static function notifyReservation(PDO $database, int $orderId, string $event): void
    {
        $messages = [
            'reservation_confirmation' => [
                'Votre réservation est confirmée',
                'Votre réservation #%d a été confirmée. Consultez son détail dans votre espace.',
            ],
            'reservation_annulation' => [
                'Votre réservation a été annulée',
                'Votre réservation #%d a été annulée.',
            ],
        ];
        $managerMessages = [
            'reservation_confirmation' => [
                'Nouvelle réservation confirmée',
                'La réservation #%d du client %s a été confirmée.',
            ],
            'reservation_annulation' => [
                'Réservation annulée',
                'La réservation #%d du client %s a été annulée.',
            ],
        ];
        if (!isset($messages[$event]) || !isset($managerMessages[$event])) {
            return;
        }

        self::notifySafely($database, static function () use (
            $database,
            $orderId,
            $event,
            $messages,
            $managerMessages
        ): void {
            $order = self::orderSummary($database, $orderId);
            if ($order === null) {
                return;
            }

            if ($order['utilisateur_id'] !== null) {
                self::insert(
                    $database,
                    (int) $order['utilisateur_id'],
                    $event,
                    $messages[$event][0],
                    sprintf($messages[$event][1], $orderId)
                );
            }

            self::insertForRole(
                $database,
                'gestionnaire',
                $event,
                $managerMessages[$event][0],
                sprintf($managerMessages[$event][1], $orderId, $order['client_nom'])
            );
        });
    }

    public static function notifyPayment(PDO $database, int $paymentId): void
    {
        self::notifySafely($database, static function () use ($database, $paymentId): void {
            $payment = self::paymentSummary($database, $paymentId);
            if ($payment === null) {
                return;
            }

            if ($payment['utilisateur_id'] !== null) {
                self::insert(
                    $database,
                    (int) $payment['utilisateur_id'],
                    'paiement_enregistre',
                    'Votre paiement a été enregistré',
                    sprintf(
                        'Le paiement en espèces de %s Ar pour la réservation #%d a été enregistré le %s.',
                        number_format((int) $payment['montant'], 0, ',', ' '),
                        (int) $payment['commande_id'],
                        $payment['date_paiement']
                    )
                );
            }

            self::insertForRole(
                $database,
                'gestionnaire',
                'paiement_enregistre',
                'Paiement enregistré',
                sprintf(
                    'Le paiement de %s Ar pour la réservation #%d du client %s a été enregistré.',
                    number_format((int) $payment['montant'], 0, ',', ' '),
                    (int) $payment['commande_id'],
                    $payment['client_nom']
                )
            );
        });
    }

    public static function generateLatePaymentNotifications(PDO $database, array $user): void
    {
        $role = $user['role'] ?? '';
        if ($role === 'administrateur') {
            return;
        }

        self::notifySafely($database, static function () use ($database, $user, $role): void {
            $now = DateMetier::nowForDatabase();

            if ($role === 'gestionnaire') {
                $statement = $database->prepare(
                    "INSERT OR IGNORE INTO emails
                        (utilisateur_id, destinataire_email, sujet, contenu, type, date_creation, commande_id)
                     SELECT u.id, u.email,
                            'Réservation en retard de paiement',
                            'La réservation #' || co.id || ' du client ' || c.nom || ' est en retard de paiement.',
                            'paiement_retard', :created_at, co.id
                     FROM commandes co
                     JOIN clients c ON c.id = co.client_id
                     JOIN utilisateurs u ON u.role = 'gestionnaire'
                     WHERE co.statut IN ('en_attente', 'confirmee')
                       AND co.date_limite_paiement IS NOT NULL
                       AND co.date_limite_paiement < :now
                       AND NOT EXISTS (
                           SELECT 1 FROM paiements pa WHERE pa.commande_id = co.id
                       )"
                );
                $statement->execute([
                    'created_at' => $now,
                    'now' => $now,
                ]);

                return;
            }

            $statement = $database->prepare(
                "INSERT OR IGNORE INTO emails
                    (utilisateur_id, destinataire_email, sujet, contenu, type, date_creation, commande_id)
                 SELECT u.id, u.email,
                        'Votre réservation est en retard de paiement',
                        'Le délai de paiement de votre réservation #' || co.id || ' est dépassé. '
                            || 'La réservation reste confirmée et les places restent réservées.',
                        'paiement_retard', :created_at, co.id
                 FROM commandes co
                 JOIN clients c ON c.id = co.client_id
                 JOIN utilisateurs u ON u.id = c.utilisateur_id
                 WHERE u.id = :user_id
                   AND co.statut IN ('en_attente', 'confirmee')
                   AND co.date_limite_paiement IS NOT NULL
                   AND co.date_limite_paiement < :now
                   AND NOT EXISTS (
                       SELECT 1 FROM paiements pa WHERE pa.commande_id = co.id
                   )"
            );
            $statement->execute([
                'created_at' => $now,
                'user_id' => (int) $user['id'],
                'now' => $now,
            ]);
        });
    }

    public static function paginate(PDO $database, array $user, string $category, int $requestedPage): array
    {
        $pageSize = 20;
        $conditions = ['utilisateur_id = :user_id'];
        $parameters = ['user_id' => (int) $user['id']];

        if (isset(self::CATEGORY_TYPES[$category])) {
            $types = self::CATEGORY_TYPES[$category];
            $placeholders = [];
            foreach ($types as $index => $type) {
                $name = 'type_' . $index;
                $placeholders[] = ':' . $name;
                $parameters[$name] = $type;
            }
            $conditions[] = 'type IN (' . implode(', ', $placeholders) . ')';
        }

        $where = ' WHERE ' . implode(' AND ', $conditions);
        $countStatement = $database->prepare('SELECT COUNT(*) FROM emails' . $where);
        $countStatement->execute($parameters);
        $total = (int) $countStatement->fetchColumn();
        $totalPages = max(1, (int) ceil($total / $pageSize));
        $page = min(max(1, $requestedPage), $totalPages);
        $statement = $database->prepare(
            'SELECT id, utilisateur_id, destinataire_email, sujet, type, date_creation, lu
             FROM emails' . $where . '
             ORDER BY date_creation DESC, id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', $pageSize, PDO::PARAM_INT);
        $statement->bindValue(':offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
        $statement->execute();

        return [
            'emails' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
        ];
    }

    public static function findVisible(PDO $database, array $user, int $emailId): ?array
    {
        $statement = $database->prepare(
            'SELECT * FROM emails WHERE id = :id AND utilisateur_id = :user_id'
        );
        $statement->execute([
            'id' => $emailId,
            'user_id' => (int) $user['id'],
        ]);
        $email = $statement->fetch(PDO::FETCH_ASSOC);

        return $email ?: null;
    }

    public static function markOwnAsRead(PDO $database, int $userId, int $emailId): bool
    {
        $statement = $database->prepare(
            'UPDATE emails SET lu = 1
             WHERE id = :id AND utilisateur_id = :user_id AND lu = 0'
        );
        $statement->execute(['id' => $emailId, 'user_id' => $userId]);
        if ($statement->rowCount() === 1) {
            return true;
        }

        $check = $database->prepare(
            'SELECT 1 FROM emails WHERE id = :id AND utilisateur_id = :user_id'
        );
        $check->execute(['id' => $emailId, 'user_id' => $userId]);
        return (bool) $check->fetchColumn();
    }

    public static function unreadCount(PDO $database, int $userId): int
    {
        $statement = $database->prepare(
            'SELECT COUNT(*) FROM emails WHERE utilisateur_id = :user_id AND lu = 0'
        );
        $statement->execute(['user_id' => $userId]);
        return (int) $statement->fetchColumn();
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'compte_creation' => 'Création de compte',
            'compte_modification' => 'Modification du compte',
            'mot_de_passe' => 'Sécurité du compte',
            'reservation_confirmation' => 'Confirmation de réservation',
            'reservation_annulation' => 'Annulation de réservation',
            'paiement_enregistre' => 'Paiement enregistré',
            'paiement_retard' => 'Paiement en retard',
            default => 'Notification',
        };
    }

    private static function notifyAdministratorsOfAccountEvent(
        PDO $database,
        int $userId,
        string $event
    ): void {
        $messages = [
            'compte_creation' => [
                'Nouveau compte créé',
                'Un compte %s a été créé : %s (%s).',
            ],
            'compte_modification' => [
                'Compte modifié',
                'Les informations du compte de %s (%s) ont été modifiées.',
            ],
            'mot_de_passe' => [
                'Mot de passe modifié',
                'Le mot de passe du compte de %s (%s) a été modifié.',
            ],
        ];
        if (!isset($messages[$event])) {
            return;
        }

        self::notifySafely($database, static function () use ($database, $userId, $event, $messages): void {
            $account = self::accountSummary($database, $userId);
            if ($account === null) {
                return;
            }

            $content = $event === 'compte_creation'
                ? sprintf(
                    $messages[$event][1],
                    self::roleLabel((string) $account['role']),
                    $account['nom'],
                    $account['email']
                )
                : sprintf($messages[$event][1], $account['nom'], $account['email']);

            self::insertForRole(
                $database,
                'administrateur',
                $event,
                $messages[$event][0],
                $content,
                null,
                $userId
            );
        });
    }

    private static function accountSummary(PDO $database, int $userId): ?array
    {
        $statement = $database->prepare(
            'SELECT nom, email, role FROM utilisateurs WHERE id = :id'
        );
        $statement->execute(['id' => $userId]);
        $account = $statement->fetch(PDO::FETCH_ASSOC);

        return $account ?: null;
    }

    private static function orderSummary(PDO $database, int $orderId): ?array
    {
        $statement = $database->prepare(
            'SELECT c.utilisateur_id, c.nom AS client_nom
             FROM commandes co
             JOIN clients c ON c.id = co.client_id
             WHERE co.id = :order_id'
        );
        $statement->execute(['order_id' => $orderId]);
        $order = $statement->fetch(PDO::FETCH_ASSOC);

        return $order ?: null;
    }

    private static function paymentSummary(PDO $database, int $paymentId): ?array
    {
        $statement = $database->prepare(
            'SELECT pa.commande_id, pa.montant, pa.date_paiement,
                    c.utilisateur_id, c.nom AS client_nom
             FROM paiements pa
             JOIN commandes co ON co.id = pa.commande_id
             JOIN clients c ON c.id = co.client_id
             WHERE pa.id = :payment_id'
        );
        $statement->execute(['payment_id' => $paymentId]);
        $payment = $statement->fetch(PDO::FETCH_ASSOC);

        return $payment ?: null;
    }

    private static function insertForRole(
        PDO $database,
        string $role,
        string $type,
        string $subject,
        string $content,
        ?int $orderId = null,
        ?int $excludeUserId = null
    ): void {
        $sql = 'SELECT id FROM utilisateurs WHERE role = :role';
        $parameters = ['role' => $role];
        if ($excludeUserId !== null) {
            $sql .= ' AND id <> :exclude_user_id';
            $parameters['exclude_user_id'] = $excludeUserId;
        }
        $statement = $database->prepare($sql);
        $statement->execute($parameters);
        $recipientIds = $statement->fetchAll(PDO::FETCH_COLUMN);

        foreach ($recipientIds as $recipientId) {
            self::insert(
                $database,
                (int) $recipientId,
                $type,
                $subject,
                $content,
                $orderId
            );
        }
    }

    private static function roleLabel(string $role): string
    {
        return match ($role) {
            'administrateur' => 'administrateur',
            'gestionnaire' => 'gestionnaire',
            default => 'utilisateur',
        };
    }

    private static function insert(
        PDO $database,
        int $userId,
        string $type,
        string $subject,
        string $content,
        ?int $orderId = null
    ): int {
        $statement = $database->prepare(
            'INSERT INTO emails
                (utilisateur_id, destinataire_email, sujet, contenu, type, date_creation, commande_id)
             SELECT id, email, :subject, :content, :type, :created_at, :order_id
             FROM utilisateurs WHERE id = :user_id'
        );
        $statement->execute([
            'subject' => $subject,
            'content' => $content,
            'type' => $type,
            'created_at' => DateMetier::nowForDatabase(),
            'order_id' => $orderId,
            'user_id' => $userId,
        ]);

        return (int) $database->lastInsertId();
    }

    private static function notifySafely(PDO $database, callable $create): void
    {
        try {
            $create();
        } catch (Throwable $exception) {
            error_log('Échec de création d’une notification par e-mail simulé.');
        }
    }
}

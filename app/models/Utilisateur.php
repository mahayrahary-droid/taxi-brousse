<?php

class Utilisateur
{
    public static function findById(PDO $database, int $id): ?array
    {
        $statement = $database->prepare(
            'SELECT id, nom, email, role FROM utilisateurs WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public static function findByEmail(PDO $database, string $email): ?array
    {
        $statement = $database->prepare(
            'SELECT id, nom, email, mot_de_passe, role
             FROM utilisateurs WHERE email = :email'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public static function emailExists(PDO $database, string $email): bool
    {
        $statement = $database->prepare(
            'SELECT id FROM utilisateurs WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);

        return (bool) $statement->fetch();
    }

    public static function emailInUse(PDO $database, string $email, int $userId): bool
    {
        $statement = $database->prepare(
            'SELECT id FROM utilisateurs
             WHERE email = :email AND id != :id
             LIMIT 1'
        );
        $statement->execute([
            'email' => $email,
            'id' => $userId,
        ]);

        return (bool) $statement->fetch();
    }

    public static function passwordMatches(PDO $database, int $userId, string $password): bool
    {
        $statement = $database->prepare(
            'SELECT mot_de_passe FROM utilisateurs WHERE id = :id'
        );
        $statement->execute(['id' => $userId]);
        $hash = $statement->fetchColumn();

        return is_string($hash) && password_verify($password, $hash);
    }

    public static function updateProfile(
        PDO $database,
        int $userId,
        string $name,
        string $email
    ): void {
        $statement = $database->prepare(
            'UPDATE utilisateurs
             SET nom = :nom, email = :email
             WHERE id = :id'
        );
        $statement->execute([
            'nom' => $name,
            'email' => $email,
            'id' => $userId,
        ]);
    }

    public static function updatePassword(PDO $database, int $userId, string $password): void
    {
        $statement = $database->prepare(
            'UPDATE utilisateurs SET mot_de_passe = :mot_de_passe WHERE id = :id'
        );
        $statement->execute([
            'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $userId,
        ]);
    }

    public static function create(
        PDO $database,
        string $name,
        string $email,
        string $password,
        string $role = 'utilisateur'
    ): int {
        $statement = $database->prepare(
            'INSERT INTO utilisateurs (nom, email, mot_de_passe, role)
             VALUES (:nom, :email, :mot_de_passe, :role)'
        );
        $statement->execute([
            'nom' => $name,
            'email' => $email,
            'mot_de_passe' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
        ]);

        return (int) $database->lastInsertId();
    }

    public static function administratorExists(PDO $database): bool
    {
        $statement = $database->query(
            "SELECT id FROM utilisateurs WHERE role = 'administrateur' LIMIT 1"
        );

        return (bool) $statement->fetch();
    }

    public static function countByRole(PDO $database): array
    {
        $counts = [
            'administrateur' => 0,
            'gestionnaire' => 0,
            'utilisateur' => 0,
        ];
        $statement = $database->query(
            'SELECT role, COUNT(*) AS total FROM utilisateurs GROUP BY role'
        );

        foreach ($statement as $row) {
            $counts[$row['role']] = (int) $row['total'];
        }

        return $counts;
    }

    public static function latestUsers(PDO $database): array
    {
        $statement = $database->query(
            'SELECT nom, email, role, date_creation
             FROM utilisateurs
             ORDER BY id DESC
             LIMIT 10'
        );

        return $statement->fetchAll();
    }

    public static function managers(PDO $database): array
    {
        $statement = $database->prepare(
            'SELECT nom, email, date_creation
             FROM utilisateurs
             WHERE role = :role
             ORDER BY nom COLLATE NOCASE'
        );
        $statement->execute(['role' => 'gestionnaire']);

        return $statement->fetchAll();
    }

    public static function createManager(
        PDO $database,
        string $name,
        string $email,
        string $password
    ): int {
        return self::create($database, $name, $email, $password, 'gestionnaire');
    }

    public static function users(PDO $database, string $search = ''): array
    {
        $statement = $database->prepare(
            'SELECT id, nom, email, date_creation
             FROM utilisateurs
             WHERE role = :role
               AND (nom LIKE :search COLLATE NOCASE OR email LIKE :search COLLATE NOCASE)
             ORDER BY nom COLLATE NOCASE'
        );
        $statement->execute([
            'role' => 'utilisateur',
            'search' => '%' . $search . '%',
        ]);

        return $statement->fetchAll();
    }

    public static function userById(PDO $database, int $userId): ?array
    {
        $statement = $database->prepare(
            'SELECT id, nom, email, role
             FROM utilisateurs
             WHERE id = :id AND role = :role'
        );
        $statement->execute([
            'id' => $userId,
            'role' => 'utilisateur',
        ]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public static function createUser(
        PDO $database,
        string $name,
        string $email,
        string $password
    ): int {
        return self::create($database, $name, $email, $password, 'utilisateur');
    }

    public static function updateUser(
        PDO $database,
        int $userId,
        string $name,
        string $email
    ): void {
        $statement = $database->prepare(
            'UPDATE utilisateurs
             SET nom = :nom, email = :email
             WHERE id = :id AND role = :role'
        );
        $statement->execute([
            'nom' => $name,
            'email' => $email,
            'id' => $userId,
            'role' => 'utilisateur',
        ]);
    }

    public static function isEmailVerified(PDO $database, int $userId): bool
    {
        $statement = $database->prepare(
            'SELECT email_verified_at FROM utilisateurs WHERE id = :id'
        );
        $statement->execute(['id' => $userId]);
        $row = $statement->fetch();

        return $row && $row['email_verified_at'] !== null;
    }

    public static function resendVerificationLink(PDO $database, string $email): bool
    {
        $statement = $database->prepare(
            'SELECT id, email FROM utilisateurs WHERE email = :email LIMIT 1'
        );
        $statement->execute(['email' => $email]);

        $user = $statement->fetch();
        if (!$user) {
            return false;
        }

        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

        $stmt = $database->prepare(
            'INSERT INTO email_verification_tokens (utilisateur_id, token, expires_at)
             VALUES (:utilisateur_id, :token, :expires_at)'
        );
        $stmt->execute([
            'utilisateur_id' => $user['id'],
            'token' => $token,
            'expires_at' => $expiresAt,
        ]);

        $verificationUrl = "/verifier-email/$token";
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $fullUrl = 'http://' . $host . $verificationUrl;

        $mailSent = mail($user['email'], 'Validation de votre adresse e-mail',
            "Bonjour,\n\nCliquez sur ce lien pour valider votre adresse e-mail : $fullUrl\n\nCe lien expire dans 24 heures.",
            "From: no-reply@taxi-brousse.local\nX-Mailer: PHP/" . phpversion()
        );

        return $mailSent;
    }

    public static function findByVerificationToken(PDO $database, string $token): ?array
    {
        $statement = $database->prepare(
            'SELECT evt.id, utilisateur_id, utilisateurs.email, utilisateurs.nom, utilisateurs.role, utilisateurs.email_verified_at
             FROM email_verification_tokens evt
             JOIN utilisateurs ON evt.utilisateur_id = utilisateurs.id
             WHERE evt.token = :token AND evt.expires_at > NOW()
               AND evt.used_at IS NULL'
        );
        $statement->execute(['token' => $token]);

        return $statement->fetch() ?: null;
    }

    public static function markEmailAsVerified(PDO $database, int $userId): bool
    {
        $statement = $database->prepare(
            'UPDATE utilisateurs SET email_verified_at = NOW() WHERE id = :id'
        );
        $statement->execute(['id' => $userId]);

        return $statement->rowCount() === 1;
    }

    public static function consumeVerificationToken(PDO $database, int $userId): bool
    {
        $statement = $database->prepare(
            'UPDATE email_verification_tokens SET used_at = NOW() WHERE utilisateur_id = :utilisateur_id AND used_at IS NULL'
        );
        $statement->execute(['utilisateur_id' => $userId]);

        return $statement->rowCount() === 1;
    }

    public static function roles(): array
    {
        return ['utilisateur', 'gestionnaire', 'administrateur'];
    }

    public static function roleLabel(string $role): string
    {
        return [
            'utilisateur' => 'Utilisateur',
            'gestionnaire' => 'Gestionnaire',
            'administrateur' => 'Administrateur',
        ][$role] ?? $role;
    }

    public static function changeRole(
        PDO $database,
        int $userId,
        string $role,
        ?int $actorUserId = null
    ): bool {
        if (!in_array($role, self::roles(), true)) {
            throw new InvalidArgumentException('Rôle invalide.');
        }

        $current = self::findById($database, $userId);
        if (!$current || $current['role'] === $role) {
            return false;
        }

        $statement = $database->prepare(
            'UPDATE utilisateurs SET role = :role WHERE id = :id'
        );
        $statement->execute([
            'role' => $role,
            'id' => $userId,
        ]);
        if ($statement->rowCount() !== 1) {
            return false;
        }

        AuditLog::record(
            $database,
            $actorUserId,
            'account.role_changed',
            'utilisateur',
            $userId,
            ['from' => $current['role'], 'to' => $role]
        );

        return true;
    }
}

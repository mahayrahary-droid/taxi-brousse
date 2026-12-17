<?php

class PasswordReset
{
    public const TOKEN_TTL_MINUTES = 30;
    public const MAX_REQUESTS_PER_EMAIL = 3;
    public const MAX_REQUESTS_PER_IP = 10;
    public const WINDOW_MINUTES = 60;

    public static function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function canRequest(PDO $database, string $email, string $ip): bool
    {
        $since = DateMetier::now()->modify('-' . self::WINDOW_MINUTES . ' minutes')->format('Y-m-d H:i:s');

        $byEmail = $database->prepare(
            'SELECT COUNT(*) FROM password_resets
             WHERE email = :email COLLATE NOCASE AND date_creation >= :since'
        );
        $byEmail->execute(['email' => $email, 'since' => $since]);
        if ((int) $byEmail->fetchColumn() >= self::MAX_REQUESTS_PER_EMAIL) {
            return false;
        }

        $byIp = $database->prepare(
            'SELECT COUNT(*) FROM password_resets
             WHERE requested_ip = :ip AND date_creation >= :since'
        );
        $byIp->execute(['ip' => $ip, 'since' => $since]);

        return (int) $byIp->fetchColumn() < self::MAX_REQUESTS_PER_IP;
    }

    public static function recordAttempt(
        PDO $database,
        string $email,
        string $ip,
        DateTimeImmutable $createdAt
    ): int {
        $statement = $database->prepare(
            'INSERT INTO password_resets (email, requested_ip, date_creation)
             VALUES (:email, :ip, :created_at)'
        );
        $statement->execute([
            'email' => $email,
            'ip' => $ip,
            'created_at' => $createdAt->format('Y-m-d H:i:s'),
        ]);

        return (int) $database->lastInsertId();
    }

    public static function create(
        PDO $database,
        int $userId,
        int $emailId,
        string $token,
        DateTimeImmutable $createdAt,
        ?int $requestId = null
    ): array {
        $user = Utilisateur::findById($database, $userId);
        if ($user === null) {
            throw new RuntimeException('Le compte associé à la réinitialisation est introuvable.');
        }

        $expiresAt = $createdAt->modify('+' . self::TOKEN_TTL_MINUTES . ' minutes');
        $values = [
            'user_id' => $userId,
            'email' => $user['email'],
            'email_id' => $emailId,
            'token_hash' => self::hashToken($token),
            'created_at' => $createdAt->format('Y-m-d H:i:s'),
            'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
        ];

        if ($requestId !== null) {
            $statement = $database->prepare(
                'UPDATE password_resets
                 SET utilisateur_id = :user_id, email_id = :email_id,
                     token_hash = :token_hash, date_expiration = :expires_at
                 WHERE id = :request_id AND token_hash IS NULL'
            );
            $statement->execute([
                'user_id' => $userId,
                'email_id' => $emailId,
                'token_hash' => self::hashToken($token),
                'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
                'request_id' => $requestId,
            ]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('La demande de réinitialisation ne peut pas être associée au jeton.');
            }
            $id = $requestId;
        } else {
            $statement = $database->prepare(
                'INSERT INTO password_resets
                    (utilisateur_id, email, token_hash, email_id, date_creation, date_expiration)
                 VALUES (:user_id, :email, :token_hash, :email_id, :created_at, :expires_at)'
            );
            $statement->execute($values);
            $id = (int) $database->lastInsertId();
        }

        return [
            'id' => $id,
            'token_hash' => self::hashToken($token),
            'date_expiration' => $expiresAt->format('Y-m-d H:i:s'),
        ];
    }

    public static function invalidateActive(PDO $database, int $userId, string $usedAt): void
    {
        $statement = $database->prepare(
            'UPDATE password_resets
             SET date_utilisation = :used_at
             WHERE utilisateur_id = :user_id AND token_hash IS NOT NULL AND date_utilisation IS NULL'
        );
        $statement->execute(['used_at' => $usedAt, 'user_id' => $userId]);
    }

    public static function consume(PDO $database, int $resetId, string $usedAt): bool
    {
        $statement = $database->prepare(
            'UPDATE password_resets SET date_utilisation = :used_at
             WHERE id = :id AND token_hash IS NOT NULL AND date_utilisation IS NULL'
        );
        $statement->execute(['used_at' => $usedAt, 'id' => $resetId]);

        return $statement->rowCount() === 1;
    }

    public static function status(PDO $database, string $token): array
    {
        if ($token === '' || strlen($token) > 256) {
            return ['status' => 'invalid', 'reset' => null];
        }

        $statement = $database->prepare(
            'SELECT id, utilisateur_id, email_id, date_creation, date_expiration, date_utilisation
             FROM password_resets WHERE token_hash = :token_hash LIMIT 1'
        );
        $statement->execute(['token_hash' => self::hashToken($token)]);
        $reset = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$reset) {
            return ['status' => 'invalid', 'reset' => null];
        }
        if ($reset['date_utilisation'] !== null) {
            return ['status' => 'used', 'reset' => $reset];
        }

        $expiresAt = DateMetier::parse((string) $reset['date_expiration']);
        if ($expiresAt === null || $expiresAt <= DateMetier::now()) {
            return ['status' => 'expired', 'reset' => $reset];
        }

        return ['status' => 'valid', 'reset' => $reset];
    }
}

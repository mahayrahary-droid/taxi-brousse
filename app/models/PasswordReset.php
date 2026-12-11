<?php

class PasswordReset
{
    public const TOKEN_TTL_MINUTES = 30;
    public const REQUEST_COOLDOWN_SECONDS = 60;
    public const MAX_REQUESTS_PER_HOUR = 5;

    public static function generateToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function canRequest(PDO $database, int $userId): bool
    {
        $now = DateMetier::now();
        $hourAgo = $now->modify('-1 hour')->format('Y-m-d H:i:s');
        $statement = $database->prepare(
            'SELECT COUNT(*) AS request_count, MAX(date_creation) AS last_request
             FROM password_resets
             WHERE utilisateur_id = :user_id
               AND date_creation >= :hour_ago'
        );
        $statement->execute([
            'user_id' => $userId,
            'hour_ago' => $hourAgo,
        ]);
        $summary = $statement->fetch(PDO::FETCH_ASSOC);

        if ($summary === false) {
            return true;
        }
        if ((int) $summary['request_count'] >= self::MAX_REQUESTS_PER_HOUR) {
            return false;
        }

        $lastRequest = $summary['last_request'] === null
            ? null
            : DateMetier::parse((string) $summary['last_request']);
        if ($lastRequest === null) {
            return true;
        }

        return $lastRequest <= $now->modify('-' . self::REQUEST_COOLDOWN_SECONDS . ' seconds');
    }

    public static function create(
        PDO $database,
        int $userId,
        int $emailId,
        string $token,
        DateTimeImmutable $createdAt
    ): array {
        $tokenHash = self::hashToken($token);
        $expiresAt = $createdAt->modify('+' . self::TOKEN_TTL_MINUTES . ' minutes');
        $statement = $database->prepare(
            'INSERT INTO password_resets
                (utilisateur_id, token_hash, email_id, date_creation, date_expiration)
             VALUES
                (:user_id, :token_hash, :email_id, :created_at, :expires_at)'
        );
        $statement->execute([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'email_id' => $emailId,
            'created_at' => $createdAt->format('Y-m-d H:i:s'),
            'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
        ]);

        return [
            'id' => (int) $database->lastInsertId(),
            'token_hash' => $tokenHash,
            'date_expiration' => $expiresAt->format('Y-m-d H:i:s'),
        ];
    }

    public static function invalidateActive(PDO $database, int $userId, string $usedAt): void
    {
        $statement = $database->prepare(
            'UPDATE password_resets
             SET date_utilisation = :used_at
             WHERE utilisateur_id = :user_id AND date_utilisation IS NULL'
        );
        $statement->execute([
            'used_at' => $usedAt,
            'user_id' => $userId,
        ]);
    }

    public static function consume(PDO $database, int $resetId, string $usedAt): bool
    {
        $statement = $database->prepare(
            'UPDATE password_resets
             SET date_utilisation = :used_at
             WHERE id = :id AND date_utilisation IS NULL'
        );
        $statement->execute([
            'used_at' => $usedAt,
            'id' => $resetId,
        ]);

        return $statement->rowCount() === 1;
    }

    public static function status(PDO $database, string $token): array
    {
        if ($token === '' || strlen($token) > 256) {
            return ['status' => 'invalid', 'reset' => null];
        }

        $statement = $database->prepare(
            'SELECT id, utilisateur_id, email_id, date_creation, date_expiration, date_utilisation
             FROM password_resets
             WHERE token_hash = :token_hash
             LIMIT 1'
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

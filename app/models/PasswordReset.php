<?php

class PasswordReset
{
    public const TOKEN_TTL_SECONDS = 3600;
    public const MAX_REQUESTS = 3;
    public const WINDOW_MINUTES = 15;

    public const GENERIC_NOTICE = 'Si un compte correspond à cette adresse, un lien de réinitialisation vient d’être envoyé.';

    public static function request(PDO $database, string $email, string $ip): array
    {
        $email = trim($email);
        $now = DateMetier::now();

        if (self::isRateLimited($database, $email, $ip, $now)) {
            return [
                'accepted' => true,
                'rate_limited' => true,
                'token' => null,
            ];
        }

        $statement = $database->prepare(
            'INSERT INTO password_resets (email, requested_ip, created_at)
             VALUES (:email, :ip, :created_at)'
        );
        $statement->execute([
            'email' => $email,
            'ip' => $ip,
            'created_at' => $now->format('Y-m-d H:i:s'),
        ]);
        $resetId = (int) $database->lastInsertId();

        $user = filter_var($email, FILTER_VALIDATE_EMAIL)
            ? Utilisateur::findByEmail($database, $email)
            : null;
        if (!$user) {
            return [
                'accepted' => true,
                'rate_limited' => false,
                'token' => null,
            ];
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = $now->modify('+' . self::TOKEN_TTL_SECONDS . ' seconds');

        $database->beginTransaction();
        try {
            $invalidate = $database->prepare(
                'UPDATE password_resets
                 SET used_at = :used_at
                 WHERE email = :email AND used_at IS NULL AND id <> :id'
            );
            $invalidate->execute([
                'used_at' => $now->format('Y-m-d H:i:s'),
                'email' => $email,
                'id' => $resetId,
            ]);

            $update = $database->prepare(
                'UPDATE password_resets
                 SET token_hash = :token_hash, expires_at = :expires_at
                 WHERE id = :id'
            );
            $update->execute([
                'token_hash' => $tokenHash,
                'expires_at' => $expiresAt->format('Y-m-d H:i:s'),
                'id' => $resetId,
            ]);
            $database->commit();
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        }

        return [
            'accepted' => true,
            'rate_limited' => false,
            'token' => $token,
        ];
    }

    public static function validate(PDO $database, string $token): array
    {
        $row = self::findByToken($database, $token);
        if (!$row) {
            return ['status' => 'invalid', 'email' => null];
        }
        if ($row['used_at'] !== null) {
            return ['status' => 'used', 'email' => $row['email']];
        }
        if ($row['expires_at'] === null || $row['expires_at'] < DateMetier::nowForDatabase()) {
            return ['status' => 'expired', 'email' => $row['email']];
        }

        return ['status' => 'valid', 'email' => $row['email']];
    }

    public static function consume(PDO $database, string $token, string $newPassword): int
    {
        $database->beginTransaction();

        try {
            $row = self::findByToken($database, $token);
            if (!$row) {
                throw new DomainException('Ce lien de réinitialisation est invalide.');
            }
            if ($row['used_at'] !== null) {
                throw new DomainException('Ce lien de réinitialisation a déjà été utilisé.');
            }
            if ($row['expires_at'] === null || $row['expires_at'] < DateMetier::nowForDatabase()) {
                throw new DomainException('Ce lien de réinitialisation a expiré. Demandez-en un nouveau.');
            }

            $user = Utilisateur::findByEmail($database, $row['email']);
            if (!$user) {
                throw new DomainException('Ce lien de réinitialisation n’est plus valable.');
            }

            $now = DateMetier::nowForDatabase();
            Utilisateur::updatePassword($database, (int) $user['id'], $newPassword);

            $statement = $database->prepare(
                'UPDATE password_resets SET used_at = :used_at WHERE id = :id'
            );
            $statement->execute([
                'used_at' => $now,
                'id' => (int) $row['id'],
            ]);

            $invalidate = $database->prepare(
                'UPDATE password_resets
                 SET used_at = :used_at
                 WHERE email = :email AND used_at IS NULL AND id <> :id'
            );
            $invalidate->execute([
                'used_at' => $now,
                'email' => $row['email'],
                'id' => (int) $row['id'],
            ]);

            AuditLog::record(
                $database,
                (int) $user['id'],
                'account.password_reset',
                'utilisateur',
                (int) $user['id']
            );

            $database->commit();

            return (int) $user['id'];
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        }
    }

    public static function isRateLimited(
        PDO $database,
        string $email,
        string $ip,
        ?DateTimeImmutable $now = null
    ): bool {
        $now ??= DateMetier::now();
        $since = $now->modify('-' . self::WINDOW_MINUTES . ' minutes')->format('Y-m-d H:i:s');

        $byEmail = $database->prepare(
            'SELECT COUNT(*) FROM password_resets
             WHERE email = :email AND created_at >= :since'
        );
        $byEmail->execute(['email' => $email, 'since' => $since]);
        if ((int) $byEmail->fetchColumn() >= self::MAX_REQUESTS) {
            return true;
        }

        $byIp = $database->prepare(
            'SELECT COUNT(*) FROM password_resets
             WHERE requested_ip = :ip AND created_at >= :since'
        );
        $byIp->execute(['ip' => $ip, 'since' => $since]);

        return (int) $byIp->fetchColumn() >= self::MAX_REQUESTS;
    }

    private static function findByToken(PDO $database, string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        $statement = $database->prepare(
            'SELECT id, email, expires_at, used_at
             FROM password_resets
             WHERE token_hash = :token_hash
             LIMIT 1'
        );
        $statement->execute(['token_hash' => hash('sha256', $token)]);
        $row = $statement->fetch();

        return $row ?: null;
    }
}

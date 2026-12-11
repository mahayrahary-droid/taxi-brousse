<?php

class AuditLog
{
    private const PAGE_SIZE = 50;

    public static function transaction(PDO $database, callable $operation): mixed
    {
        if ($database->inTransaction()) {
            return $operation();
        }

        $database->beginTransaction();
        try {
            $result = $operation();
            $database->commit();

            return $result;
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        }
    }

    public static function record(
        PDO $database,
        ?int $actorUserId,
        string $action,
        string $entityType,
        ?int $entityId,
        array $details = []
    ): void {
        $statement = $database->prepare(
            'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, details)
             VALUES (:actor_user_id, :action, :entity_type, :entity_id, :details)'
        );
        $statement->execute([
            'actor_user_id' => $actorUserId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details' => json_encode(
                self::removeSensitiveValues($details),
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
            ),
        ]);
    }

    public static function paginate(PDO $database, int $requestedPage): array
    {
        $total = (int) $database->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $requestedPage), $totalPages);
        $offset = ($page - 1) * self::PAGE_SIZE;

        $statement = $database->prepare(
            'SELECT log.id, log.action, log.entity_type, log.entity_id, log.details,
                    log.created_at, u.nom AS actor_name, u.email AS actor_email
             FROM audit_logs log
             LEFT JOIN utilisateurs u ON u.id = log.actor_user_id
             ORDER BY log.id DESC
             LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue(':limit', self::PAGE_SIZE, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $entries = $statement->fetchAll(PDO::FETCH_ASSOC);
        foreach ($entries as &$entry) {
            $entry['details'] = json_decode($entry['details'], true, 512, JSON_THROW_ON_ERROR);
        }
        unset($entry);

        return [
            'entries' => $entries,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
        ];
    }

    private static function removeSensitiveValues(array $details): array
    {
        foreach ($details as $key => $value) {
            if (preg_match('/password|mot_de_passe|token|secret|csrf/i', (string) $key)) {
                unset($details[$key]);
            } elseif (is_array($value)) {
                $details[$key] = self::removeSensitiveValues($value);
            }
        }

        return $details;
    }
}

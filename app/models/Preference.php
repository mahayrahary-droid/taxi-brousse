<?php

class Preference
{
    public const LANGUAGES = [
        'fr' => 'Français',
        'mg' => 'Malagasy',
    ];

    public static function defaults(): array
    {
        return [
            'langue' => 'fr',
            'notifications' => 1,
        ];
    }

    public static function get(PDO $database, int $userId): array
    {
        $statement = $database->prepare(
            'SELECT langue, notifications
             FROM user_preferences
             WHERE utilisateur_id = :utilisateur_id'
        );
        $statement->execute(['utilisateur_id' => $userId]);
        $preferences = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$preferences) {
            return self::defaults();
        }

        return [
            'langue' => array_key_exists($preferences['langue'], self::LANGUAGES)
                ? $preferences['langue']
                : 'fr',
            'notifications' => (int) $preferences['notifications'] === 1 ? 1 : 0,
        ];
    }

    public static function save(
        PDO $database,
        int $userId,
        string $language,
        bool $notifications
    ): void {
        if (!array_key_exists($language, self::LANGUAGES)) {
            throw new InvalidArgumentException('Langue invalide.');
        }

        $statement = $database->prepare(
            'INSERT INTO user_preferences (utilisateur_id, langue, notifications, updated_at)
             VALUES (:utilisateur_id, :langue, :notifications, :updated_at)
             ON CONFLICT(utilisateur_id) DO UPDATE SET
                langue = excluded.langue,
                notifications = excluded.notifications,
                updated_at = excluded.updated_at'
        );
        $statement->execute([
            'utilisateur_id' => $userId,
            'langue' => $language,
            'notifications' => $notifications ? 1 : 0,
            'updated_at' => DateMetier::nowForDatabase(),
        ]);
    }
}

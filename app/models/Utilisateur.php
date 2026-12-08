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
}

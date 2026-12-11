<?php

class Categorie
{
    private const PAGE_SIZE = 20;

    public static function paginate(PDO $database, string $search, int $requestedPage): array
    {
        $conditions = '';
        $parameters = [];
        if ($search !== '') {
            $escapedSearch = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $conditions = " WHERE nom LIKE :search ESCAPE '!'";
            $parameters['search'] = '%' . $escapedSearch . '%';
        }

        $count = $database->prepare('SELECT COUNT(*) FROM categories' . $conditions);
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $totalPages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $requestedPage), $totalPages);
        $offset = ($page - 1) * self::PAGE_SIZE;

        $statement = $database->prepare(
            'SELECT c.id, c.nom, COUNT(p.id) AS nombre_produits
             FROM categories c
             LEFT JOIN produits p ON p.categorie_id = c.id'
            . ($search !== '' ? " WHERE c.nom LIKE :search ESCAPE '!'" : '') .
            ' GROUP BY c.id
              ORDER BY c.nom COLLATE NOCASE, c.id
              LIMIT :limit OFFSET :offset'
        );
        if ($search !== '') {
            $statement->bindValue(':search', $parameters['search'], PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', self::PAGE_SIZE, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'categories' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
        ];
    }

    public static function all(PDO $database): array
    {
        return $database->query(
            'SELECT id, nom FROM categories ORDER BY nom COLLATE NOCASE, id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function findById(PDO $database, int $id): ?array
    {
        $statement = $database->prepare(
            'SELECT c.id, c.nom, COUNT(p.id) AS nombre_produits
             FROM categories c
             LEFT JOIN produits p ON p.categorie_id = c.id
             WHERE c.id = :id
             GROUP BY c.id'
        );
        $statement->execute(['id' => $id]);
        $category = $statement->fetch(PDO::FETCH_ASSOC);

        return $category ?: null;
    }

    public static function products(PDO $database, int $categoryId): array
    {
        $statement = $database->prepare(
            'SELECT id, nom, description, prix, actif, deleted_at
             FROM produits
             WHERE categorie_id = :categorie_id
             ORDER BY nom COLLATE NOCASE, id'
        );
        $statement->execute(['categorie_id' => $categoryId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function nameExists(PDO $database, string $name, ?int $exceptId = null): bool
    {
        $sql = 'SELECT 1 FROM categories WHERE nom = :nom COLLATE NOCASE';
        if ($exceptId !== null) {
            $sql .= ' AND id <> :id';
        }

        $statement = $database->prepare($sql);
        $parameters = ['nom' => $name];
        if ($exceptId !== null) {
            $parameters['id'] = $exceptId;
        }
        $statement->execute($parameters);

        return $statement->fetchColumn() !== false;
    }

    public static function create(PDO $database, string $name): int
    {
        $statement = $database->prepare('INSERT INTO categories (nom) VALUES (:nom)');
        $statement->execute(['nom' => $name]);

        return (int) $database->lastInsertId();
    }

    public static function update(PDO $database, int $id, string $name): void
    {
        $statement = $database->prepare(
            'UPDATE categories SET nom = :nom WHERE id = :id'
        );
        $statement->execute(['nom' => $name, 'id' => $id]);
    }

    public static function deleteIfUnused(PDO $database, int $id): bool
    {
        $statement = $database->prepare(
            'DELETE FROM categories
             WHERE id = :id
               AND NOT EXISTS (
                   SELECT 1 FROM produits WHERE categorie_id = :categorie_id
               )'
        );
        $statement->execute(['id' => $id, 'categorie_id' => $id]);

        return $statement->rowCount() === 1;
    }
}

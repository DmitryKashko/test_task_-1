<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CategoryRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findAllWithPosts(): array
    {
        $sql = '
            SELECT
                c.id,
                c.name,
                c.description,
                c.created_at,
                COUNT(pc.post_id) AS posts_count
            FROM categories c
            INNER JOIN post_categories pc ON pc.category_id = c.id
            GROUP BY c.id, c.name, c.description, c.created_at
            HAVING COUNT(pc.post_id) > 0
            ORDER BY c.name ASC
        ';

        return $this->pdo->query($sql)->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                c.id,
                c.name,
                c.description,
                c.created_at,
                COUNT(pc.post_id) AS posts_count
            FROM categories c
            LEFT JOIN post_categories pc ON pc.category_id = c.id
            WHERE c.id = :id
            GROUP BY c.id, c.name, c.description, c.created_at
            LIMIT 1
        ';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $category = $statement->fetch();

        return is_array($category) ? $category : null;
    }
}

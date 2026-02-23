<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class PostRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findLatestByCategory(int $categoryId, int $limit = 3): array
    {
        $safeLimit = max(1, $limit);

        $sql = '
            SELECT
                p.id,
                p.image,
                p.title,
                p.description,
                p.content,
                p.views_count,
                p.created_at
            FROM posts p
            INNER JOIN post_categories pc ON pc.post_id = p.id
            WHERE pc.category_id = :category_id
            ORDER BY p.created_at DESC
            LIMIT :limit
        ';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $statement->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findByCategoryPaginated(int $categoryId, string $sort, int $page, int $perPage): array
    {
        $safePage = max(1, $page);
        $safePerPage = max(1, $perPage);
        $offset = ($safePage - 1) * $safePerPage;
        $orderBy = $this->resolveSortColumn($sort);

        $sql = sprintf(
            '
            SELECT
                p.id,
                p.image,
                p.title,
                p.description,
                p.content,
                p.views_count,
                p.created_at
            FROM posts p
            INNER JOIN post_categories pc ON pc.post_id = p.id
            WHERE pc.category_id = :category_id
            ORDER BY %s DESC
            LIMIT :limit OFFSET :offset
            ',
            $orderBy
        );

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $statement->bindValue(':limit', $safePerPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function countByCategory(int $categoryId): int
    {
        $sql = '
            SELECT COUNT(*) AS total
            FROM post_categories pc
            WHERE pc.category_id = :category_id
        ';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':category_id', $categoryId, PDO::PARAM_INT);
        $statement->execute();

        $result = $statement->fetch();
        if (!is_array($result)) {
            return 0;
        }

        return (int) ($result['total'] ?? 0);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $sql = '
            SELECT
                p.id,
                p.image,
                p.title,
                p.description,
                p.content,
                p.views_count,
                p.created_at
            FROM posts p
            WHERE p.id = :id
            LIMIT 1
        ';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $post = $statement->fetch();
        if (!is_array($post)) {
            return null;
        }

        $post['categories'] = $this->findCategoriesByPostId($id);

        return $post;
    }

    public function incrementViews(int $id): void
    {
        $sql = '
            UPDATE posts
            SET views_count = views_count + 1
            WHERE id = :id
        ';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function findSimilar(int $postId, int $limit = 3): array
    {
        $safeLimit = max(1, $limit);

        $sql = '
            SELECT
                p.id,
                p.image,
                p.title,
                p.description,
                p.content,
                p.views_count,
                p.created_at,
                COUNT(*) AS shared_categories
            FROM posts p
            INNER JOIN post_categories pc ON pc.post_id = p.id
            WHERE p.id != :post_id
              AND pc.category_id IN (
                SELECT category_id
                FROM post_categories
                WHERE post_id = :source_post_id
              )
            GROUP BY p.id, p.image, p.title, p.description, p.content, p.views_count, p.created_at
            ORDER BY shared_categories DESC, p.created_at DESC
            LIMIT :limit
        ';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':post_id', $postId, PDO::PARAM_INT);
        $statement->bindValue(':source_post_id', $postId, PDO::PARAM_INT);
        $statement->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function findCategoriesByPostId(int $postId): array
    {
        $sql = '
            SELECT c.id, c.name, c.description
            FROM categories c
            INNER JOIN post_categories pc ON pc.category_id = c.id
            WHERE pc.post_id = :post_id
            ORDER BY c.name ASC
        ';

        $statement = $this->pdo->prepare($sql);
        $statement->bindValue(':post_id', $postId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    private function resolveSortColumn(string $sort): string
    {
        return match ($sort) {
            'views' => 'p.views_count',
            default => 'p.created_at',
        };
    }
}

<?php

declare(strict_types=1);

use App\Core\Database;

require_once __DIR__ . '/../vendor/autoload.php';

$dbConfig = require __DIR__ . '/../config/database.php';
$pdo = Database::getConnection($dbConfig);

$categories = [
    ['PHP', 'Практика разработки на чистом PHP без фреймворков.'],
    ['MySQL', 'Запросы, индексы и оптимизация работы с данными.'],
    ['Smarty', 'Шаблонизация и структура представлений.'],
    ['Docker', 'Контейнеризация и локальная инфраструктура проекта.'],
    ['Frontend', 'Базовая верстка и организация UI для блога.'],
    ['DevOps', 'Скрипты запуска, окружения и автоматизация задач.'],
];

$postTemplates = [
    ['Как настроить роутер в чистом PHP', 'Разбираем минимальный роутер с параметрами пути.'],
    ['PDO и подготовленные запросы', 'Безопасная работа с MySQL через PDO.'],
    ['Пагинация без фреймворка', 'Строим пагинацию на SQL LIMIT/OFFSET.'],
    ['Сортировка постов по просмотрам', 'Как добавить сортировку по популярности и дате.'],
    ['Структура шаблонов в Smarty', 'Наследование layout и переиспользуемые блоки.'],
    ['Категории и связь many-to-many', 'Проектируем таблицу связей post_categories.'],
    ['Оптимизация SQL запросов', 'Индексы и анализ популярных выборок.'],
    ['Docker для PHP + Nginx + MySQL', 'Минимальный compose для разработки.'],
    ['Обработка 404 в MVC', 'Единый подход к not found страницам.'],
    ['Похожие статьи по категориям', 'Алгоритм рекомендаций для страницы поста.'],
    ['Архитектура репозиториев', 'Выносим SQL из контроллеров.'],
    ['Сидинг тестовых данных', 'Как быстро наполнить проект контентом.'],
];

$imagePool = [
    'https://images.unsplash.com/photo-1518770660439-4636190af475?w=1200',
    'https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=1200',
    'https://images.unsplash.com/photo-1516116216624-53e697fedbea?w=1200',
    'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?w=1200',
    'https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=1200',
];

try {
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    $pdo->exec('TRUNCATE TABLE post_categories');
    $pdo->exec('TRUNCATE TABLE posts');
    $pdo->exec('TRUNCATE TABLE categories');
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    $pdo->beginTransaction();

    $categoryInsert = $pdo->prepare(
        'INSERT INTO categories (name, description, created_at) VALUES (:name, :description, :created_at)'
    );

    $categoryIds = [];
    foreach ($categories as $index => [$name, $description]) {
        $createdAt = (new DateTimeImmutable(sprintf('-%d days', 40 - $index * 3)))->format('Y-m-d H:i:s');
        $categoryInsert->execute([
            ':name' => $name,
            ':description' => $description,
            ':created_at' => $createdAt,
        ]);
        $categoryIds[] = (int) $pdo->lastInsertId();
    }

    $postInsert = $pdo->prepare(
        'INSERT INTO posts (image, title, description, content, views_count, created_at)
         VALUES (:image, :title, :description, :content, :views_count, :created_at)'
    );
    $postCategoryInsert = $pdo->prepare(
        'INSERT INTO post_categories (post_id, category_id) VALUES (:post_id, :category_id)'
    );

    $totalPosts = 24;
    for ($i = 0; $i < $totalPosts; $i++) {
        [$titleBase, $descriptionBase] = $postTemplates[$i % count($postTemplates)];

        $title = $titleBase . ' #' . ($i + 1);
        $description = $descriptionBase;
        $content = implode("\n\n", [
            'Это демонстрационная статья для тестового наполнения блога.',
            'Материал описывает базовые принципы построения проекта на чистом PHP с MySQL и Smarty.',
            'Текст создан для проверки пагинации, сортировки, главной страницы и блока похожих статей.',
        ]);
        $viewsCount = random_int(0, 500);
        $createdAt = (new DateTimeImmutable(sprintf('-%d days', $totalPosts - $i)))->format('Y-m-d H:i:s');
        $image = $imagePool[$i % count($imagePool)];

        $postInsert->execute([
            ':image' => $image,
            ':title' => $title,
            ':description' => $description,
            ':content' => $content,
            ':views_count' => $viewsCount,
            ':created_at' => $createdAt,
        ]);

        $postId = (int) $pdo->lastInsertId();

        $firstCategory = $categoryIds[$i % count($categoryIds)];
        $secondCategory = $categoryIds[($i + 2) % count($categoryIds)];
        $assignedCategories = $firstCategory === $secondCategory
            ? [$firstCategory]
            : [$firstCategory, $secondCategory];

        foreach ($assignedCategories as $categoryId) {
            $postCategoryInsert->execute([
                ':post_id' => $postId,
                ':category_id' => $categoryId,
            ]);
        }
    }

    $pdo->commit();
    echo "Seed completed successfully.\n";
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    try {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    } catch (Throwable) {
    }

    fwrite(STDERR, 'Seed failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\PostRepository;

final class CategoryController
{
    public function __construct(
        private readonly View $view,
        private readonly CategoryRepository $categoryRepository,
        private readonly PostRepository $postRepository
    )
    {
    }

    public function show(string $id): void
    {
        $categoryId = (int) $id;
        if ($categoryId <= 0) {
            $this->notFound();
            return;
        }

        $category = $this->categoryRepository->findById($categoryId);
        if ($category === null) {
            $this->notFound();
            return;
        }

        $sort = isset($_GET['sort']) && $_GET['sort'] === 'views' ? 'views' : 'date';
        $perPage = 10;
        $requestedPage = max(1, (int) ($_GET['page'] ?? 1));
        $totalItems = $this->postRepository->countByCategory($categoryId);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page = min($requestedPage, $totalPages);

        $posts = $this->postRepository->findByCategoryPaginated($categoryId, $sort, $page, $perPage);

        $this->view->render('category.tpl', [
            'title' => (string) $category['name'],
            'category' => $category,
            'posts' => $posts,
            'sort' => $sort,
            'page' => $page,
            'totalPages' => $totalPages,
            'hasPosts' => $totalItems > 0,
        ]);
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->view->render('404.tpl', [
            'title' => '404',
            'message' => 'Категория не найдена.',
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\PostRepository;

final class HomeController
{
    public function __construct(
        private readonly View $view,
        private readonly CategoryRepository $categoryRepository,
        private readonly PostRepository $postRepository
    )
    {
    }

    public function index(): void
    {
        $categories = $this->categoryRepository->findAllWithPosts();
        foreach ($categories as &$category) {
            $category['posts'] = $this->postRepository->findLatestByCategory((int) $category['id'], 3);
        }
        unset($category);

        $this->view->render('home.tpl', [
            'title' => 'Simple Blog',
            'categories' => $categories,
        ]);
    }
}

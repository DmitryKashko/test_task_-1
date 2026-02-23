<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\PostRepository;

final class PostController
{
    public function __construct(
        private readonly View $view,
        private readonly PostRepository $postRepository
    )
    {
    }

    public function show(string $id): void
    {
        $postId = (int) $id;
        if ($postId <= 0) {
            $this->notFound();
            return;
        }

        $post = $this->postRepository->findById($postId);
        if ($post === null) {
            $this->notFound();
            return;
        }

        $this->postRepository->incrementViews($postId);
        $post['views_count'] = (int) $post['views_count'] + 1;

        $similarPosts = $this->postRepository->findSimilar($postId, 3);

        $this->view->render('post.tpl', [
            'title' => (string) $post['title'],
            'post' => $post,
            'similarPosts' => $similarPosts,
        ]);
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->view->render('404.tpl', [
            'title' => '404',
            'message' => 'Статья не найдена.',
        ]);
    }
}

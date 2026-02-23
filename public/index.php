<?php

declare(strict_types=1);

use App\Controllers\HomeController;
use App\Controllers\CategoryController;
use App\Controllers\PostController;
use App\Core\Database;
use App\Core\Router;
use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\PostRepository;

require_once __DIR__ . '/../vendor/autoload.php';

$appConfig = require __DIR__ . '/../config/app.php';
$dbConfig = require __DIR__ . '/../config/database.php';

date_default_timezone_set((string) $appConfig['timezone']);

$templatesDir = __DIR__ . '/../templates';
$defaultCompileDir = __DIR__ . '/../var/cache/templates_c';
$fallbackCompileDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . '/smarty_templates_c';
$compileDir = $defaultCompileDir;

if ((!is_dir($compileDir) && !@mkdir($compileDir, 0755, true)) || !is_writable($compileDir)) {
    $compileDir = $fallbackCompileDir;
    if (!is_dir($compileDir) && !@mkdir($compileDir, 0755, true)) {
        throw new RuntimeException('Cannot create Smarty compile directory.');
    }
}

$pdo = Database::getConnection($dbConfig);

$view = new View($templatesDir, $compileDir);
$categoryRepository = new CategoryRepository($pdo);
$postRepository = new PostRepository($pdo);

$homeController = new HomeController($view, $categoryRepository, $postRepository);
$categoryController = new CategoryController($view, $categoryRepository, $postRepository);
$postController = new PostController($view, $postRepository);

$router = new Router();
$router->get('/', [$homeController, 'index']);
$router->get('/category/{id}', [$categoryController, 'show']);
$router->get('/post/{id}', [$postController, 'show']);
$router->setNotFoundHandler(static function () use ($view): void {
    $view->render('404.tpl', [
        'title' => '404',
        'message' => 'Страница не найдена.',
    ]);
});

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$router->dispatch($method, $path);

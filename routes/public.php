<?php

/*
 * Public website: pages, services, products, branches, articles, contact form, sitemap, robots.txt, media files.
 * Owned by the public-site module.
 */

use App\Controllers\Public\ArticleController;
use App\Controllers\Public\BranchController;
use App\Controllers\Public\ContactController;
use App\Controllers\Public\HomeController;
use App\Controllers\Public\MediaFileController;
use App\Controllers\Public\PageController;
use App\Controllers\Public\ProductController;
use App\Controllers\Public\ServiceController;
use App\Controllers\Public\SitemapController;

/** @var App\Core\Router $router */
$router->get('/', [HomeController::class, '__invoke'])->name('home');
$router->get('/about', [PageController::class, 'about'])->name('about');
$router->get('/privacy', [PageController::class, 'privacy'])->name('privacy');

$router->get('/services', [ServiceController::class, 'index'])->name('services.index');
$router->get('/services/{slug}', [ServiceController::class, 'show'])->name('services.show');

$router->get('/products', [ProductController::class, 'index'])->name('products.index');
$router->get('/products/{slug}', [ProductController::class, 'show'])->name('products.show');

$router->get('/branches', [BranchController::class, 'index'])->name('branches.index');
$router->get('/branches/{slug}', [BranchController::class, 'show'])->name('branches.show');

$router->get('/health-resources', [ArticleController::class, 'index'])->name('articles.index');
$router->get('/health-resources/{slug}', [ArticleController::class, 'show'])->name('articles.show');

$router->get('/contact', [ContactController::class, 'create'])->name('contact');
$router->post('/contact', [ContactController::class, 'store'], ['throttle:contact'])->name('contact.store');

// Media library images, stored in the database.
$router->get('/media/{path}', [MediaFileController::class, '__invoke'])->where('path', '[a-z]+/[A-Za-z0-9]+\.[a-z0-9]+')->name('media.file');

$router->get('/sitemap.xml', [SitemapController::class, '__invoke'])->name('sitemap');
$router->get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

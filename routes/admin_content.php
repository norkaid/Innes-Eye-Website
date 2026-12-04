<?php

/*
 * Admin: website content, media library, settings and content transfer.
 * Staff only; every action is permission-checked.
 *
 * @var App\Core\Router $router
 */

use App\Controllers\Admin\ArticleCategoryController;
use App\Controllers\Admin\ArticleController;
use App\Controllers\Admin\BranchController;
use App\Controllers\Admin\ContentTransferController;
use App\Controllers\Admin\MediaController;
use App\Controllers\Admin\ProductCategoryController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\ServiceController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\TeamMemberController;

$router->group(['prefix' => '/admin', 'name' => 'admin.', 'middleware' => ['auth', 'staff']], function ($router) {
    // Services
    $router->group(['middleware' => ['can:services.manage']], function ($router) {
        $router->get('/services', [ServiceController::class, 'index'])->name('services.index');
        $router->get('/services/create', [ServiceController::class, 'create'])->name('services.create');
        $router->post('/services', [ServiceController::class, 'store'])->name('services.store');
        $router->get('/services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit')->where('service', '\d+');
        $router->put('/services/{service}', [ServiceController::class, 'update'])->name('services.update')->where('service', '\d+');
        $router->patch('/services/{service}', [ServiceController::class, 'update'])->where('service', '\d+');
        $router->delete('/services/{service}', [ServiceController::class, 'destroy'])->name('services.destroy')->where('service', '\d+');
        $router->patch('/services/{service}/restore', [ServiceController::class, 'restore'])->name('services.restore')->where('service', '\d+');
    });

    // Products and product categories
    $router->group(['middleware' => ['can:products.manage']], function ($router) {
        $router->get('/products', [ProductController::class, 'index'])->name('products.index');
        $router->get('/products/create', [ProductController::class, 'create'])->name('products.create');
        $router->post('/products', [ProductController::class, 'store'])->name('products.store');
        $router->get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit')->where('product', '\d+');
        $router->put('/products/{product}', [ProductController::class, 'update'])->name('products.update')->where('product', '\d+');
        $router->patch('/products/{product}', [ProductController::class, 'update'])->where('product', '\d+');
        $router->delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy')->where('product', '\d+');
        $router->patch('/products/{product}/restore', [ProductController::class, 'restore'])->name('products.restore')->where('product', '\d+');

        $router->get('/categories', [ProductCategoryController::class, 'index'])->name('categories.index');
        $router->get('/categories/create', [ProductCategoryController::class, 'create'])->name('categories.create');
        $router->post('/categories', [ProductCategoryController::class, 'store'])->name('categories.store');
        $router->get('/categories/{category}/edit', [ProductCategoryController::class, 'edit'])->name('categories.edit')->where('category', '\d+');
        $router->put('/categories/{category}', [ProductCategoryController::class, 'update'])->name('categories.update')->where('category', '\d+');
        $router->patch('/categories/{category}', [ProductCategoryController::class, 'update'])->where('category', '\d+');
        $router->delete('/categories/{category}', [ProductCategoryController::class, 'destroy'])->name('categories.destroy')->where('category', '\d+');
    });

    // Branches, opening hours and the services offered at each
    $router->group(['middleware' => ['can:branches.manage']], function ($router) {
        $router->get('/branches', [BranchController::class, 'index'])->name('branches.index');
        $router->get('/branches/create', [BranchController::class, 'create'])->name('branches.create');
        $router->post('/branches', [BranchController::class, 'store'])->name('branches.store');
        $router->get('/branches/{branch}/edit', [BranchController::class, 'edit'])->name('branches.edit')->where('branch', '\d+');
        $router->put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update')->where('branch', '\d+');
        $router->patch('/branches/{branch}', [BranchController::class, 'update'])->where('branch', '\d+');
        $router->delete('/branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy')->where('branch', '\d+');
        $router->patch('/branches/{branch}/restore', [BranchController::class, 'restore'])->name('branches.restore')->where('branch', '\d+');
    });

    // Health articles (draft → preview → publish) and their categories
    $router->group(['middleware' => ['can:articles.manage']], function ($router) {
        $router->get('/articles', [ArticleController::class, 'index'])->name('articles.index');
        $router->get('/articles/create', [ArticleController::class, 'create'])->name('articles.create');
        $router->post('/articles', [ArticleController::class, 'store'])->name('articles.store');
        $router->get('/articles/{article}', [ArticleController::class, 'show'])->name('articles.show')->where('article', '\d+');
        $router->get('/articles/{article}/edit', [ArticleController::class, 'edit'])->name('articles.edit')->where('article', '\d+');
        $router->put('/articles/{article}', [ArticleController::class, 'update'])->name('articles.update')->where('article', '\d+');
        $router->patch('/articles/{article}', [ArticleController::class, 'update'])->where('article', '\d+');
        $router->delete('/articles/{article}', [ArticleController::class, 'destroy'])->name('articles.destroy')->where('article', '\d+');
        $router->patch('/articles/{article}/restore', [ArticleController::class, 'restore'])->name('articles.restore')->where('article', '\d+');

        $router->get('/article-categories', [ArticleCategoryController::class, 'index'])->name('article-categories.index');
        $router->post('/article-categories', [ArticleCategoryController::class, 'store'])->name('article-categories.store');
        $router->put('/article-categories/{articleCategory}', [ArticleCategoryController::class, 'update'])->name('article-categories.update')->where('articleCategory', '\d+');
        $router->patch('/article-categories/{articleCategory}', [ArticleCategoryController::class, 'update'])->where('articleCategory', '\d+');
        $router->delete('/article-categories/{articleCategory}', [ArticleCategoryController::class, 'destroy'])->name('article-categories.destroy')->where('articleCategory', '\d+');
    });

    // Team profiles (About page)
    $router->group(['middleware' => ['can:team.manage']], function ($router) {
        $router->get('/team', [TeamMemberController::class, 'index'])->name('team.index');
        $router->get('/team/create', [TeamMemberController::class, 'create'])->name('team.create');
        $router->post('/team', [TeamMemberController::class, 'store'])->name('team.store');
        $router->get('/team/{team}/edit', [TeamMemberController::class, 'edit'])->name('team.edit')->where('team', '\d+');
        $router->put('/team/{team}', [TeamMemberController::class, 'update'])->name('team.update')->where('team', '\d+');
        $router->patch('/team/{team}', [TeamMemberController::class, 'update'])->where('team', '\d+');
        $router->delete('/team/{team}', [TeamMemberController::class, 'destroy'])->name('team.destroy')->where('team', '\d+');
    });

    // Media library
    $router->group(['middleware' => ['can:media.manage']], function ($router) {
        $router->get('/media', [MediaController::class, 'index'])->name('media.index');
        $router->post('/media', [MediaController::class, 'store'])->name('media.store');
        $router->get('/media/{medium}/edit', [MediaController::class, 'edit'])->name('media.edit')->where('medium', '\d+');
        $router->patch('/media/{medium}', [MediaController::class, 'update'])->name('media.update')->where('medium', '\d+');
        $router->delete('/media/{medium}', [MediaController::class, 'destroy'])->name('media.destroy')->where('medium', '\d+');
    });

    // Content transfer (Super Admin)
    $router->group(['middleware' => ['can:content.transfer']], function ($router) {
        $router->get('/content-transfer', [ContentTransferController::class, 'index'])->name('content-transfer.index');
        $router->post('/content-transfer/export', [ContentTransferController::class, 'export'])->name('content-transfer.export');
        $router->post('/content-transfer/import', [ContentTransferController::class, 'import'])->name('content-transfer.import');
    });

    // Settings: each section is permission-checked again in the controller.
    $router->get('/settings', [SettingsController::class, 'edit'], ['can:settings.access'])->name('settings.edit');
    $router->put('/settings', [SettingsController::class, 'update'], ['can:settings.access'])->name('settings.update');
    $router->post('/settings/test-notification', [SettingsController::class, 'test'], ['can:settings.system', 'throttle:10,1'])->name('settings.test');
});

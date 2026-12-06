<?php

namespace Tests\Feature;

use App\Core\App;
use App\Core\DB;
use App\Enums\ArticleStatus;
use App\Models\Media;
use Tests\Support\Factory;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    public function test_public_pages_load(): void
    {
        foreach (['/', '/about', '/privacy', '/services', '/products', '/branches', '/health-resources', '/contact'] as $url) {
            $this->get($url)->assertOk();
        }
        // Pages owned by other modules (booking, sign-in), checked once their routes exist.
        foreach (['appointments.create' => '/appointments/book', 'appointments.received' => '/appointments/received', 'login' => '/login', 'register' => '/register', 'password.request' => '/forgot-password'] as $name => $url) {
            if (App::router()->has($name)) {
                $this->get($url)->assertOk();
            }
        }
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin');
    }

    public function test_pages_render_with_content(): void
    {
        [$branch, $service] = Factory::branchWithService();
        Factory::product();
        Factory::article();
        Factory::teamMember(['name' => 'Dr Ama Owusu', 'qualifications' => 'OD']);

        $this->get('/')->assertOk()->assertSee($service->name)->assertSee($branch->name)->assertSee('Helpful eye-health advice');
        $this->get('/about')->assertOk()->assertSee('Dr Ama Owusu');
        $this->get('/contact')->assertOk()->assertSee($branch->name)->assertSee('Send an enquiry');
        $this->get('/branches')->assertOk()->assertSee($branch->name);
    }

    public function test_pages_have_seo_metadata(): void
    {
        $this->get('/services')
            ->assertSee('<title>Eye-care services |', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('property="og:title"', false);
    }

    public function test_detail_pages_load_for_published_content(): void
    {
        [$branch, $service] = Factory::branchWithService();
        $product = Factory::product();
        $article = Factory::article();

        $this->get("/services/{$service->slug}")->assertOk()->assertSee($service->name)->assertSee($branch->name);
        $this->get("/products/{$product->slug}")->assertOk()->assertSee($product->name)->assertSee('Enquire About This Product');
        $this->get("/branches/{$branch->slug}")->assertOk()->assertSee($branch->name)->assertSee('Opening hours')->assertSee($service->name);
        $this->get("/health-resources/{$article->slug}")->assertOk()->assertSee($article->title)->assertSee('not a substitute for a professional');
    }

    public function test_only_published_content_is_visible(): void
    {
        $published = Factory::service(['name' => 'Visible Service']);
        $draft = Factory::service(['name' => 'Hidden Service', 'is_published' => false]);
        $draftProduct = Factory::product(['name' => 'Hidden Frame', 'is_published' => false]);
        $hiddenCategoryProduct = Factory::product(['name' => 'Frame In Hidden Category', 'product_category_id' => Factory::category(['is_active' => false])->id]);
        $draftArticle = Factory::article(['title' => 'Hidden Article', 'status' => ArticleStatus::Draft]);
        $futureArticle = Factory::article(['title' => 'Scheduled Article']);
        $futureArticle->forceFill(['published_at' => now()->addDays(7)])->save();
        $inactiveBranch = Factory::branch(['name' => 'Closed Branch', 'is_active' => false]);

        $this->get('/services')->assertSee('Visible Service')->assertDontSee('Hidden Service');
        $this->get("/services/{$draft->slug}")->assertNotFound();
        $this->get('/products')->assertDontSee('Hidden Frame')->assertDontSee('Frame In Hidden Category');
        $this->get("/products/{$draftProduct->slug}")->assertNotFound();
        $this->get("/products/{$hiddenCategoryProduct->slug}")->assertNotFound();
        $this->get('/health-resources')->assertDontSee('Hidden Article')->assertDontSee('Scheduled Article');
        $this->get("/health-resources/{$draftArticle->slug}")->assertNotFound();
        $this->get("/health-resources/{$futureArticle->slug}")->assertNotFound();
        $this->get('/branches')->assertDontSee('Closed Branch');
        $this->get("/branches/{$inactiveBranch->slug}")->assertNotFound();
        $this->get('/sitemap.xml')->assertSee($published->slug)->assertDontSee($draft->slug);
    }

    public function test_product_search_and_category_filters(): void
    {
        $frames = Factory::category(['name' => 'Frames']);
        $sun = Factory::category(['name' => 'Sunglasses']);
        Factory::product(['name' => 'Round Titanium', 'brand' => 'Alpha', 'product_category_id' => $frames->id]);
        Factory::product(['name' => 'Square Acetate', 'brand' => 'Beta', 'product_category_id' => $frames->id]);
        Factory::product(['name' => 'Aviator Shades', 'brand' => 'Alpha', 'product_category_id' => $sun->id]);

        $this->get('/products?category='.$sun->slug)->assertSee('Aviator Shades')->assertDontSee('Round Titanium');
        $this->get('/products?q=Titanium')->assertSee('Round Titanium')->assertDontSee('Square Acetate')->assertDontSee('Aviator Shades');
        $this->get('/products?q=Alpha&category='.$frames->slug)->assertSee('Round Titanium')->assertDontSee('Aviator Shades')->assertDontSee('Square Acetate');
        $this->get('/products?q=nothing-matches')->assertSee('No products found');
    }

    public function test_service_search_and_branch_filter(): void
    {
        $branch = Factory::branch();
        $a = Factory::service(['name' => 'Glaucoma Screening']);
        Factory::service(['name' => 'Contact Lens Fitting']);
        $branch->syncServices([$a->id]);

        $this->get('/services?q=glaucoma')->assertSee('Glaucoma Screening')->assertDontSee('Contact Lens Fitting');
        $this->get('/services?branch='.$branch->slug)->assertSee('Glaucoma Screening')->assertDontSee('Contact Lens Fitting');
    }

    public function test_article_category_filter(): void
    {
        $cat = \App\Models\ArticleCategory::create(['name' => 'Children']);
        Factory::article(['title' => 'Kids Vision', 'article_category_id' => $cat->id]);
        Factory::article(['title' => 'Dry Eyes']);

        $this->get('/health-resources')->assertSee('Children')->assertSee('Kids Vision')->assertSee('Dry Eyes');
        $this->get('/health-resources?category='.$cat->slug)->assertSee('Kids Vision')->assertDontSee('Dry Eyes');
    }

    public function test_product_page_shows_a_strip_of_the_other_products(): void
    {
        $cat = Factory::category();
        $current = Factory::product(['product_category_id' => $cat->id, 'name' => 'Current Frame']);
        $other = Factory::product(['product_category_id' => $cat->id, 'name' => 'Other Frame']);
        Factory::product(['product_category_id' => $cat->id, 'name' => 'Hidden Frame', 'is_published' => false]);

        $html = $this->get('/products/'.$current->slug)->assertOk()
            ->assertSee('More from our collection')
            ->assertSee('class="ie-strip__name">Other Frame<', false)
            ->assertSee('href="'.route('products.show', $other->slug).'" class="ie-strip__item"', false)
            ->assertDontSee('class="ie-strip__name">Current Frame<', false)
            ->assertDontSee('Hidden Frame')
            ->content();
        // The first copy of each product is a real link; the repeats that make the loop seamless are hidden from screen readers.
        $this->assertSame(1, substr_count($html, '<li class="ie-strip__tile">'));
        $this->assertTrue(substr_count($html, 'ie-strip__tile is-clone" aria-hidden="true"') > 1, 'Expected hidden repeats for the seamless loop.');
    }

    public function test_password_pages_load_the_show_password_button(): void
    {
        $this->get('/login')->assertOk()->assertSee('type="password"', false)->assertSee('js/password-toggle.js', false);
        $this->get('/register')->assertOk()->assertSee('js/password-toggle.js', false);
        $this->assertTrue(is_file(dirname(__DIR__, 2).'/public/js/password-toggle.js'), 'Missing public/js/password-toggle.js');
    }

    public function test_products_are_paginated(): void
    {
        $cat = Factory::category();
        for ($i = 0; $i < 15; $i++) {
            Factory::product(['product_category_id' => $cat->id]);
        }

        // 3 per page (one row of the 3-column grid); 15 products make 5 pages.
        $this->get('/products')->assertSee('Showing <strong>1–3</strong> of <strong>15</strong>', false)->assertSee('aria-label="Pagination"', false)
            ->assertSee('aria-label="Go to page 5"', false)->assertSee('rel="next"', false);
        $this->get('/products?page=2')->assertOk()->assertSee('Showing <strong>4–6</strong> of <strong>15</strong>', false)->assertSee('rel="prev"', false);
        $this->get('/products?page=5')->assertOk()->assertSee('Showing <strong>13–15</strong> of <strong>15</strong>', false);
        // Page links keep the chosen category.
        $this->get('/products?category='.$cat->slug)->assertSee('category='.$cat->slug.'&amp;page=2', false);
    }

    public function test_services_are_paginated(): void
    {
        for ($i = 0; $i < 7; $i++) {
            Factory::service();
        }

        $this->get('/services')->assertOk()->assertSee('Showing <strong>1–3</strong> of <strong>7</strong>', false)->assertSee('aria-label="Go to page 2"', false);
        $this->get('/services?page=3')->assertOk()->assertSee('Showing <strong>7–7</strong> of <strong>7</strong>', false);
    }

    public function test_purchasable_product_shows_cart_button_only_when_it_can_be_bought(): void
    {
        $product = Factory::product(['name' => 'Online Frame', 'price' => 450, 'stock_quantity' => 3]);
        $key = config('services.paystack.secret_key');
        $shop = config('innes.features.shop');
        try {
            $this->checkCartButton($product);
        } finally {
            \App\Core\Config::set('services.paystack.secret_key', $key);
            \App\Core\Config::set('innes.features.shop', $shop);
        }
    }

    private function checkCartButton(\App\Models\Product $product): void
    {
        // Shop off (no Paystack key): enquiry only.
        \App\Core\Config::set('services.paystack.secret_key', null);
        $this->get("/products/{$product->slug}")->assertOk()->assertSee('Enquire About This Product')->assertDontSee('Add to cart')->assertSee('(confirm in branch)');

        \App\Core\Config::set('services.paystack.secret_key', 'sk_test_x');
        \App\Core\Config::set('innes.features.shop', true);
        if (App::router()->has('shop.cart.add')) {
            $this->get("/products/{$product->slug}")->assertOk()->assertSee('Add to cart')->assertSee('Only 3 left')->assertDontSee('Enquire About This Product');
        } else {
            $this->get("/products/{$product->slug}")->assertOk()->assertSee('Enquire About This Product');
        }
        $this->get('/products')->assertSee('Buy online');
    }

    public function test_article_markdown_is_sanitised(): void
    {
        $article = Factory::article(['body' => "## Heading\n\n<script>alert('x')</script>\n\n[bad](javascript:alert(1))"]);

        $this->get("/health-resources/{$article->slug}")
            ->assertOk()
            ->assertSee('<h2>Heading</h2>', false)
            ->assertDontSee("<script>alert('x')</script>", false)
            ->assertDontSee('javascript:alert', false);
    }

    public function test_robots_and_sitemap_contents(): void
    {
        $service = Factory::service();
        $this->get('/robots.txt')->assertHeader('Content-Type', 'text/plain')->assertSee('Sitemap: '.url('/sitemap.xml'));
        $xml = $this->get('/sitemap.xml')->content();
        $this->assertStringContainsString('<?xml version="1.0" encoding="UTF-8"?>', $xml);
        $this->assertStringContainsString(url('/services/'.$service->slug), $xml);
        $this->assertNotNull(simplexml_load_string($xml) ?: null, 'The sitemap is not valid XML.');
    }

    public function test_media_files_are_served_from_the_database(): void
    {
        $media = Media::create(['folder' => 'general', 'path' => 'media/general/AbC123.png', 'original_name' => 'x.png', 'mime_type' => 'image/png', 'size_bytes' => 4], true);
        DB::table('media_contents')->insert(['media_id' => $media->id, 'data' => "\x89PNG"]);
        $evil = Media::create(['folder' => 'general', 'path' => 'media/general/Evil1.svg', 'original_name' => 'x.svg', 'mime_type' => 'image/svg+xml', 'size_bytes' => 6], true);
        DB::table('media_contents')->insert(['media_id' => $evil->id, 'data' => '<svg/>']);

        $response = $this->get('/media/general/AbC123.png')->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame("\x89PNG", $response->content());
        $this->assertStringContainsString('immutable', (string) $response->header('Cache-Control'));
        $this->get('/media/general/AbC123.png', ['If-None-Match' => $response->header('ETag')])->assertStatus(304);
        $this->get('/media/general/Evil1.svg')->assertOk()->assertHeader('Content-Type', 'application/octet-stream');
        $this->get('/media/general/Missing1.png')->assertNotFound();
        $this->get('/media/../.env')->assertNotFound();
    }
}

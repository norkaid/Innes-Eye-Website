<?php

namespace Tests\Feature;

use App\Core\UploadedFile;
use App\Enums\ArticleStatus;
use App\Models\Branch;
use App\Models\HealthArticle;
use App\Models\Product;
use App\Models\Service;
use Tests\Support\Factory;
use Tests\TestCase;

class AdminContentTest extends TestCase
{
    public function test_service_crud_with_branches_and_image(): void
    {
        $admin = $this->staff('content-manager');
        $branch = Factory::branch();

        $this->actingAs($admin)->post('/admin/services', [
            'name' => 'Dry Eye Clinic', 'short_description' => 'Help for dry eyes.', 'is_published' => '1',
            'branches' => [$branch->id], 'image' => $this->fakeImage('eye.jpg', 800, 600),
        ])->assertRedirect('/admin/services')->assertSessionHasNoErrors();

        $service = Service::query()->where('slug', 'dry-eye-clinic')->firstOrFail();
        $this->assertTrue($service->is_published);
        $this->assertContains((int) $branch->id, $service->branchIds());
        $this->assertDatabaseHas('media', ['path' => $service->image_path, 'folder' => 'services']);
        $this->get('/'.$service->image_path)->assertOk();
        $this->get('/services/dry-eye-clinic')->assertOk();

        $this->actingAs($admin)->put("/admin/services/{$service->id}", [
            'name' => 'Dry Eye Clinic', 'short_description' => 'Updated.', 'is_published' => '0', 'remove_image' => '1',
        ])->assertSessionHasNoErrors();
        $service->refresh();
        $this->assertFalse($service->is_published);
        $this->assertNull($service->image_path);
        $this->assertSame([], $service->branchIds());
        $this->get('/services/dry-eye-clinic')->assertNotFound();

        $this->actingAs($admin)->delete("/admin/services/{$service->id}")->assertRedirect();
        $this->assertTrue($service->refresh()->trashed());
        $this->actingAs($admin)->get('/admin/services?archived=1')->assertOk()->assertSee('Dry Eye Clinic');
        $this->actingAs($admin)->patch("/admin/services/{$service->id}/restore")->assertRedirect();
        $this->assertFalse($service->refresh()->trashed());
    }

    public function test_product_crud_without_inventing_price_or_stock(): void
    {
        $admin = $this->staff('content-manager');
        $cat = Factory::category();

        $this->actingAs($admin)->post('/admin/products', [
            'name' => 'Test Frame', 'product_category_id' => $cat->id, 'availability_status' => 'enquire', 'is_published' => '1',
        ])->assertSessionHasNoErrors();
        $product = Product::query()->where('name', 'Test Frame')->firstOrFail();
        $this->assertNull($product->price);
        $this->get('/products/'.$product->slug)->assertOk()->assertDontSee('GH₵');

        $this->actingAs($admin)->put("/admin/products/{$product->id}", [
            'name' => 'Test Frame', 'product_category_id' => $cat->id, 'availability_status' => 'available', 'price' => '450.00', 'is_published' => '1',
        ])->assertSessionHasNoErrors();
        $this->get('/products/'.$product->slug)->assertSee('GH₵ 450.00');

        $this->actingAs($admin)->post('/admin/products', ['name' => '', 'product_category_id' => 999, 'availability_status' => 'in-stock-forever'])
            ->assertSessionHasErrors(['name', 'product_category_id', 'availability_status']);

        $this->actingAs($admin)->delete("/admin/products/{$product->id}");
        $this->assertTrue($product->refresh()->trashed());
        $this->get('/products/'.$product->slug)->assertNotFound();
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $admin = $this->staff('content-manager');
        $product = Factory::product();
        $empty = Factory::category();

        $this->actingAs($admin)->delete("/admin/categories/{$product->product_category_id}")->assertSessionHas('error');
        $this->assertDatabaseHas('product_categories', ['id' => $product->product_category_id]);
        $this->actingAs($admin)->delete("/admin/categories/{$empty->id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('product_categories', ['id' => $empty->id]);
    }

    public function test_uploads_reject_invalid_formats_and_oversized_files(): void
    {
        $admin = $this->staff('content-manager');
        $cat = Factory::category();
        $base = ['name' => 'Upload Test', 'product_category_id' => $cat->id, 'availability_status' => 'enquire'];

        $this->actingAs($admin)->post('/admin/products', $base + ['image' => $this->fakeFile('doc.pdf', "%PDF-1.4\n%test", 'application/pdf')])->assertSessionHasErrors('image');
        $this->actingAs($admin)->post('/admin/products', $base + ['image' => $this->fakeFile('shell.php', '<?php echo 1;', 'image/jpeg')])->assertSessionHasErrors('image');
        $this->actingAs($admin)->post('/admin/products', $base + ['image' => $this->fakeFile('vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>', 'image/svg+xml')])->assertSessionHasErrors('image');
        $huge = $this->fakeImage('huge.jpg');
        $huge->size = 11000 * 1024;
        $this->actingAs($admin)->post('/admin/products', $base + ['image' => $huge])->assertSessionHasErrors('image');
        $this->assertDatabaseCount('innes_products', 0);

        $this->actingAs($admin)->post('/admin/products', $base + ['image' => $this->fakeImage('ok.png', 400, 300, 'png')])->assertSessionHasNoErrors();
        $path = Product::query()->firstOrFail()->image_path;
        $this->assertTrue(str_starts_with((string) $path, 'media/products/'));
        $this->assertDatabaseHas('media', ['path' => $path, 'folder' => 'products']);
        $this->assertStringNotContainsString('ok.png', $path); // random file name
    }

    public function test_branch_crud_with_opening_hours_and_services(): void
    {
        $admin = $this->staff('administrator');
        $service = Factory::service();
        $hours = [];
        foreach (range(1, 7) as $d) {
            $hours[$d] = $d === 7 ? ['is_closed' => '1'] : ['opens_at' => '09:00', 'closes_at' => '17:00'];
        }

        $this->actingAs($admin)->post('/admin/branches', [
            'name' => 'Tema Branch', 'city' => 'Tema', 'phone' => '+233 30 222 2222', 'is_active' => '1',
            'services' => [$service->id], 'hours' => $hours,
        ])->assertSessionHasNoErrors();

        $branch = Branch::query()->where('slug', 'tema-branch')->firstOrFail();
        $this->assertCount(7, $branch->openingHours);
        $this->assertTrue($branch->hoursFor(7)->is_closed);
        $this->assertSame('09:00', substr((string) $branch->hoursFor(1)->opens_at, 0, 5));
        $this->get('/branches/tema-branch')->assertOk()->assertSee($service->name)->assertSee('09:00 – 17:00');
        $this->actingAs($admin)->get('/admin/branches')->assertOk()->assertSee('Tema Branch');
        $this->actingAs($admin)->get("/admin/branches/{$branch->id}/edit")->assertOk()->assertSee('Opening hours');

        $hours[1] = ['opens_at' => '17:00', 'closes_at' => '09:00'];
        $this->actingAs($admin)->put("/admin/branches/{$branch->id}", ['name' => 'Tema Branch', 'is_active' => '1', 'hours' => $hours])->assertSessionHasErrors('hours.1.closes_at');

        $this->actingAs($admin)->delete("/admin/branches/{$branch->id}");
        $this->assertTrue($branch->refresh()->trashed());
        $this->get('/branches/tema-branch')->assertNotFound();
    }

    public function test_article_draft_preview_and_publish(): void
    {
        $admin = $this->staff('content-manager');

        $this->actingAs($admin)->post('/admin/articles', ['title' => 'Caring for contact lenses', 'body' => 'Wash your hands **first**.', 'status' => 'draft'])->assertSessionHasNoErrors();
        $article = HealthArticle::query()->firstOrFail();
        $this->assertSame(ArticleStatus::Draft, $article->status);
        $this->assertNull($article->published_at);

        // Draft: hidden publicly, visible to staff via preview.
        $this->get('/health-resources/'.$article->slug)->assertNotFound();
        $this->actingAs($admin)->get("/admin/articles/{$article->id}")->assertOk()->assertSee('<strong>first</strong>', false);
        $this->actingAs(Factory::user())->get("/admin/articles/{$article->id}")->assertForbidden();

        $this->actingAs($admin)->put("/admin/articles/{$article->id}", ['title' => 'Caring for contact lenses', 'body' => 'Wash your hands **first**.', 'status' => 'published'])->assertSessionHasNoErrors();
        $this->assertNotNull($article->refresh()->published_at);
        $this->get('/health-resources/'.$article->slug)->assertOk();

        $this->actingAs($admin)->put("/admin/articles/{$article->id}", ['title' => 'Caring for contact lenses', 'body' => 'x', 'status' => 'archived']);
        $this->get('/health-resources/'.$article->slug)->assertNotFound();

        $this->actingAs($admin)->post('/admin/article-categories', ['name' => 'Eye health'])->assertSessionHas('success');
        $this->actingAs($admin)->get('/admin/articles')->assertOk()->assertSee('Eye health');
    }

    public function test_content_changes_are_audited(): void
    {
        $admin = $this->staff('content-manager');
        $this->actingAs($admin)->post('/admin/services', ['name' => 'Audit Me', 'short_description' => 'x']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'service.created', 'user_id' => $admin->id]);
    }

    public function test_every_content_admin_page_renders(): void
    {
        $admin = $this->staff('super-admin');
        $service = Factory::service();
        $product = Factory::product();
        $branch = Factory::branch();
        $article = Factory::article();
        $member = Factory::teamMember();
        $media = app(\App\Services\ImageUploader::class)->storeMedia($this->fakeImage(), 'general');
        foreach ([
            '/admin/services', '/admin/services/create', "/admin/services/{$service->id}/edit", '/admin/services?archived=1',
            '/admin/products', '/admin/products/create', "/admin/products/{$product->id}/edit", '/admin/products?archived=1&q=x',
            '/admin/categories', '/admin/categories/create', "/admin/categories/{$product->product_category_id}/edit",
            '/admin/branches', '/admin/branches/create', "/admin/branches/{$branch->id}/edit", '/admin/branches?archived=1',
            '/admin/articles', '/admin/articles/create', "/admin/articles/{$article->id}", "/admin/articles/{$article->id}/edit", '/admin/articles?status=trashed',
            '/admin/team', '/admin/team/create', "/admin/team/{$member->id}/edit",
            '/admin/media', '/admin/media?folder=general', "/admin/media/{$media->id}/edit",
            '/admin/settings', '/admin/content-transfer',
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($admin)->get('/admin/article-categories')->assertRedirect('/admin/articles');
    }

    public function test_new_product_form_is_published_by_default(): void
    {
        Factory::category(); // the form only appears once a category exists
        $html = $this->actingAs($this->staff('content-manager'))->get('/admin/products/create')->assertOk()->content();
        $this->assertTrue((bool) preg_match('/name="is_published"[^>]*checked/s', $html), 'The "Published in the catalogue" box should start ticked.');
    }
}

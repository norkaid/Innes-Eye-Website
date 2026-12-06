<?php

namespace Tests\Feature;

use App\Console\Commands\ExportContent;
use App\Console\Commands\ImportContent;
use App\Core\DB;
use App\Core\UploadedFile;
use App\Models\Branch;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\ContentTransfer;
use App\Services\ImageUploader;
use App\Services\Settings;
use Tests\Support\Factory;
use Tests\TestCase;

class ContentTransferTest extends TestCase
{
    private function makeContent(): array
    {
        $media = app(ImageUploader::class)->storeMedia($this->fakeImage('frame.jpg', 600, 400), 'products');
        $logo = app(ImageUploader::class)->storeMedia($this->fakeImage('logo.png', 400, 100, 'png'), 'logo');
        app(Settings::class)->put(['logo_path' => $logo->path, 'contact_phone' => '+233 20 000 0000', 'slot_capacity' => 3]);

        $service = Factory::service(['name' => 'Eye Test', 'slug' => 'eye-test', 'image_path' => $media->path]);
        $branch = Factory::branch(['name' => 'Osu Branch', 'slug' => 'osu']);
        $branch->syncServices([$service->id]);
        $category = Factory::category(['name' => 'Frames', 'slug' => 'frames']);
        $product = Factory::product(['product_category_id' => $category->id, 'name' => 'Aviator', 'slug' => 'aviator', 'price' => 450, 'image_path' => $media->path]);
        $demo = Factory::product(['product_category_id' => $category->id, 'name' => 'Sample (Demo)', 'slug' => 'sample-demo']);

        return compact('media', 'logo', 'service', 'branch', 'product', 'demo');
    }

    /** Simulates moving the file to a fresh site: empties the content tables. */
    private function wipeContent(): void
    {
        foreach (['branch_service', 'branch_opening_hours', 'innes_products', 'product_categories', 'services', 'branches', 'health_articles', 'article_categories', 'media_contents', 'media', 'business_settings'] as $table) {
            DB::table($table)->delete();
        }
        app(Settings::class)->flush();
    }

    private function upload(string $contents, string $name = 'content.json.gz'): UploadedFile
    {
        return $this->fakeFile($name, $contents, 'application/gzip');
    }

    public function test_content_moves_to_an_empty_site_with_images_and_links(): void
    {
        $c = $this->makeContent();
        Factory::user(['email' => 'private@example.com']);
        Factory::enquiry();
        $transfer = app(ContentTransfer::class);

        $file = $transfer->exportFile();
        $this->assertStringNotContainsString('private@example.com', gzdecode($file));
        $this->assertStringNotContainsString('sample-demo', gzdecode($file));

        $this->wipeContent();
        $result = $transfer->import($transfer->readFile($file));

        $this->assertSame(1, $result['Products']['created']);
        $product = Product::query()->where('slug', 'aviator')->firstOrFail();
        $this->assertSame('450.00', (string) $product->getRaw('price'));
        $this->assertSame($c['media']->path, $product->image_path);
        $this->assertSame('frames', $product->category->slug);
        $this->assertNull(Product::query()->where('slug', 'sample-demo')->first());

        $branch = Branch::query()->where('slug', 'osu')->firstOrFail();
        $this->assertContains('eye-test', array_map(fn ($s) => $s->slug, $branch->services));
        $this->assertSame(7, $branch->openingHours()->count());

        $media = Media::query()->where('path', $c['media']->path)->firstOrFail();
        $this->assertSame(600, $media->width);
        $this->get('/'.$media->path)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $this->assertSame($c['logo']->path, app(Settings::class)->get('logo_path'));
        $this->assertSame(3, app(Settings::class)->int('slot_capacity'));
        $this->get('/products/aviator')->assertOk()->assertSee(url($media->path), false);
    }

    public function test_importing_twice_updates_instead_of_duplicating(): void
    {
        $this->makeContent();
        $transfer = app(ContentTransfer::class);
        $file = $transfer->exportFile();

        Product::query()->where('slug', 'aviator')->update(['name' => 'Changed here']);
        $result = $transfer->import($transfer->readFile($file));

        $this->assertSame(0, $result['Products']['created']);
        $this->assertSame(1, $result['Products']['updated']);
        $this->assertSame('Aviator', Product::query()->where('slug', 'aviator')->value('name'));
        $this->assertSame(2, Media::query()->count());
        $this->assertSame(2, DB::table('media_contents')->count());
    }

    public function test_demo_items_can_be_included_on_request(): void
    {
        $this->makeContent();
        $data = app(ContentTransfer::class)->export(includeDemo: true);
        $this->assertContains('sample-demo', array_column($data['products'], 'slug'));
    }

    public function test_super_admin_exports_and_imports_through_the_dashboard(): void
    {
        $this->makeContent();
        $admin = $this->staff('super-admin');

        $this->actingAs($admin)->get('/admin/content-transfer')->assertOk()->assertSee('Download export file');
        $response = $this->actingAs($admin)->post('/admin/content-transfer/export')->assertOk()->assertHeader('Content-Type', 'application/gzip');
        $file = $response->content();
        $this->assertTrue(str_starts_with($file, "\x1f\x8b"));

        $this->wipeContent();

        $this->actingAs($admin)->post('/admin/content-transfer/import', ['file' => $this->upload($file, 'innes-content.json.gz')])->assertSessionHasErrors('confirm');
        $this->assertSame(0, Product::query()->count());

        $this->actingAs($admin)->post('/admin/content-transfer/import', ['file' => $this->upload($file, 'innes-content.json.gz'), 'confirm' => '1'])
            ->assertRedirect('/admin/content-transfer')->assertSessionHas('import_result');
        $this->assertSame(1, Product::query()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'content.imported']);
        $this->actingAs($admin)->get('/admin/content-transfer')->assertOk()->assertSee('Last import');
    }

    public function test_only_super_admin_can_transfer_content(): void
    {
        foreach (['administrator', 'receptionist', 'content-manager'] as $role) {
            $this->actingAs($this->staff($role))->get('/admin/content-transfer')->assertForbidden();
            $this->actingAs($this->staff($role))->post('/admin/content-transfer/export')->assertForbidden();
        }
    }

    public function test_invalid_or_tampered_files_import_nothing(): void
    {
        $admin = $this->staff('super-admin');
        $send = fn (string $contents) => $this->actingAs($admin)->post('/admin/content-transfer/import', ['file' => $this->upload($contents), 'confirm' => '1']);

        $send('not an export')->assertSessionHasErrors('file');

        $category = ['name' => 'Frames', 'slug' => 'frames'];
        $base = ['format' => 'innes-content', 'version' => 1, 'product_categories' => [$category]];

        // A non-image disguised as a picture is rejected, and nothing else is saved.
        $send(gzencode(json_encode($base + ['media' => [[
            'folder' => 'products', 'path' => 'media/products/abcdefghijklmnop.jpg', 'mime_type' => 'image/jpeg',
            'data' => base64_encode('<?php echo "x";'),
        ]]])))->assertSessionHasErrors('file');
        $this->assertSame(0, ProductCategory::query()->count());

        // Paths outside the media library are refused.
        $send(gzencode(json_encode($base + ['media' => [[
            'folder' => 'products', 'path' => '../../.env', 'mime_type' => 'image/jpeg', 'data' => '',
        ]]])))->assertSessionHasErrors('file');

        // Image references to arbitrary files are dropped.
        $send(gzencode(json_encode($base + ['products' => [[
            'name' => 'X', 'slug' => 'x', 'category' => 'frames', 'image_path' => '../.env', 'availability_status' => 'bogus',
        ]]])))->assertSessionHasNoErrors();
        $product = Product::query()->where('slug', 'x')->firstOrFail();
        $this->assertNull($product->image_path);
        $this->assertSame('enquire', $product->availability_status->value);
    }

    public function test_commands_export_and_import(): void
    {
        $this->makeContent();
        $path = sys_get_temp_dir().'/innes-cmd-test-'.getmypid().'.json.gz';
        @unlink($path);

        ob_start();
        $exit = (new ExportContent())->run([$path]);
        ob_end_clean();
        $this->assertSame(0, $exit);
        $this->assertTrue(is_file($path));

        $this->wipeContent();
        ob_start();
        $exit = (new ImportContent())->run([$path, '--force']);
        $output = (string) ob_get_clean();
        $this->assertSame(0, $exit);
        $this->assertStringContainsString('Content imported.', $output);
        $this->assertSame(1, Product::query()->count());
        @unlink($path);
    }
}

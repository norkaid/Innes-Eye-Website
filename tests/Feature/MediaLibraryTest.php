<?php

namespace Tests\Feature;

use App\Core\App;
use App\Core\Auth;
use App\Core\Config;
use App\Core\UploadedFile;
use App\Core\Validator;
use App\Models\Media;
use App\Models\Product;
use App\Services\ImageUploader;
use Tests\Support\Factory;
use Tests\TestCase;

/** Media-library parts of the Laravel MediaAndDatabaseTest (the database browser is tested in DatabaseBrowserTest). */
class MediaLibraryTest extends TestCase
{
    private function failedUpload(string $name, int $error): UploadedFile
    {
        $file = $this->fakeImage($name);
        $file->error = $error;

        return $file;
    }

    public function test_content_staff_upload_several_images_into_a_folder(): void
    {
        $this->actingAs($this->staff('content-manager'))->post('/admin/media', [
            'folder' => 'products',
            'alt_text' => 'Frame photo',
            'files' => [$this->fakeImage('a.jpg', 600, 400), $this->fakeImage('b.png', 300, 300, 'png')],
        ])->assertRedirect('/admin/media?folder=products')->assertSessionHasNoErrors();

        $this->assertSame(2, Media::query()->where('folder', 'products')->count());
        $media = Media::query()->where('original_name', 'a.jpg')->firstOrFail();
        $this->assertSame(600, $media->width);
        $this->assertTrue(str_starts_with((string) $media->path, 'media/products/'));
        $this->assertNotNull($media->data());
        $this->assertSame($media->size_bytes, strlen((string) $media->data()));
        $this->assertDatabaseHas('audit_logs', ['action' => 'media.uploaded']);

        $this->get('/admin/media?folder=products')->assertOk()->assertSee('a.jpg')->assertSee('b.png');
    }

    public function test_images_are_served_from_the_database(): void
    {
        $this->actingAs($this->staff('content-manager'))->post('/admin/media', [
            'folder' => 'logo', 'files' => [$this->fakeImage('logo.png', 200, 100, 'png')],
        ]);
        $media = Media::query()->firstOrFail();
        $this->assertSame(url($media->path), $media->url());

        App::session()->forget('auth_user_id');
        Auth::reset();
        $response = $this->get('/'.$media->path)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame($media->data(), $response->content());
        $this->get('/media/logo/doesnotexist.png')->assertNotFound();
        $this->get('/media/../.env')->assertNotFound();
    }

    public function test_media_upload_rejects_non_images_and_unknown_folders(): void
    {
        $user = $this->staff('content-manager');
        $this->actingAs($user)->post('/admin/media', ['folder' => 'products', 'files' => [$this->fakeFile('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>', 'image/svg+xml')]])->assertSessionHasErrors('files.0');
        $this->actingAs($user)->post('/admin/media', ['folder' => '../etc', 'files' => [$this->fakeImage('a.jpg')]])->assertSessionHasErrors('folder');
        $this->assertDatabaseCount('media', 0);
    }

    public function test_receptionist_cannot_use_media_library(): void
    {
        $user = $this->staff('receptionist');
        $this->actingAs($user)->get('/admin/media')->assertForbidden();
        $this->actingAs($user)->post('/admin/media', ['folder' => 'general', 'files' => [$this->fakeImage()]])->assertForbidden();
    }

    public function test_product_can_use_a_library_image_and_library_image_in_use_cannot_be_deleted(): void
    {
        $user = $this->staff('administrator');
        $this->actingAs($user)->post('/admin/media', ['folder' => 'products', 'files' => [$this->fakeImage('frame.jpg')]]);
        $media = Media::query()->firstOrFail();
        $cat = Factory::category();

        $this->actingAs($user)->post('/admin/products', [
            'name' => 'Aviator', 'product_category_id' => $cat->id, 'availability_status' => 'enquire', 'image_media_id' => $media->id,
        ])->assertSessionHasNoErrors();
        $product = Product::query()->firstOrFail();
        $this->assertSame($media->path, $product->image_path);
        $this->actingAs($user)->get("/admin/products/{$product->id}/edit")->assertOk()->assertSee('Choose from media library');
        $this->actingAs($user)->get("/admin/media/{$media->id}/edit")->assertOk()->assertSee('Product: Aviator');

        $this->actingAs($user)->delete("/admin/media/{$media->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('media_contents', ['media_id' => $media->id]);

        // Removing the image from the product keeps the library file.
        $this->actingAs($user)->put("/admin/products/{$product->id}", [
            'name' => 'Aviator', 'product_category_id' => $cat->id, 'availability_status' => 'enquire', 'remove_image' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('media_contents', ['media_id' => $media->id]);

        $this->actingAs($user)->patch("/admin/media/{$media->id}", ['original_name' => 'Renamed.jpg', 'alt_text' => 'Frame', 'folder' => 'general'])
            ->assertRedirect('/admin/media?folder=general');
        $this->assertDatabaseHas('media', ['id' => $media->id, 'original_name' => 'Renamed.jpg', 'folder' => 'general', 'path' => $media->path]);

        $this->actingAs($user)->delete("/admin/media/{$media->id}")->assertRedirect();
        $this->assertDatabaseCount('media', 0);
        $this->assertDatabaseCount('media_contents', 0);
    }

    public function test_logo_upload_is_used_on_the_public_site(): void
    {
        $this->actingAs($this->staff('administrator'))->put('/admin/settings', [
            'section' => 'logo', 'logo' => $this->fakeImage('logo.png', 400, 120, 'png'),
        ])->assertRedirect('/admin/settings')->assertSessionHasNoErrors();

        $media = Media::query()->where('folder', 'logo')->firstOrFail();
        $this->get('/')->assertOk()->assertSee(url($media->path), false);

        $this->actingAs($this->staff('administrator'))->put('/admin/settings', ['section' => 'logo', 'remove_logo' => '1']);
        $this->get('/')->assertDontSee(url($media->path), false);
    }

    public function test_content_manager_cannot_change_logo(): void
    {
        $this->actingAs($this->staff('content-manager'))->put('/admin/settings', [
            'section' => 'logo', 'logo' => $this->fakeImage('logo.png'),
        ])->assertForbidden();
    }

    public function test_large_phone_photo_is_accepted_and_shrunk(): void
    {
        Config::set('innes.uploads.max_dimension', 2000);
        $this->actingAs($this->staff('content-manager'))->post('/admin/media', [
            'folder' => 'products', 'files' => [$this->fakeImage('phone.jpg', 4000, 3000)],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $media = Media::query()->firstOrFail();
        $this->assertSame(2000, $media->width);
        $this->assertSame(1500, $media->height);
        $this->assertSame('image/jpeg', $media->mime_type);
        $this->assertSame([2000, 1500], array_slice(getimagesizefromstring((string) $media->data()), 0, 2));
        $this->assertSame(strlen((string) $media->data()), $media->size_bytes);
    }

    public function test_png_logo_keeps_its_format_and_transparency_when_shrunk(): void
    {
        $img = imagecreatetruecolor(3000, 1000);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
        $path = tempnam(sys_get_temp_dir(), 'png');
        imagepng($img, $path);
        imagedestroy($img);
        $file = new UploadedFile($path, 'logo.png', 'image/png', UPLOAD_ERR_OK, (int) filesize($path), true);

        $this->actingAs($this->staff('administrator'))->post('/admin/media', ['folder' => 'logo', 'files' => [$file]])->assertSessionHasNoErrors();

        $media = Media::query()->firstOrFail();
        $this->assertSame('image/png', $media->mime_type);
        $this->assertTrue(str_ends_with((string) $media->path, '.png'));
        $this->assertSame(2000, $media->width);
        $stored = imagecreatefromstring((string) $media->data());
        $this->assertTrue(((imagecolorat($stored, 10, 10) >> 24) & 0x7F) >= 120, "Transparent background was lost.");
    }

    public function test_photos_up_to_ten_megabytes_pass_validation(): void
    {
        Config::set('innes.uploads.max_kb', 10240);
        $big = $this->fakeImage('big.jpg', 800, 600);
        $big->size = 6000 * 1024;
        $this->actingAs($this->staff('content-manager'))->post('/admin/media', ['folder' => 'products', 'files' => [$big]])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('media', 1);

        $huge = $this->fakeImage('huge.jpg', 800, 600);
        $huge->size = 11000 * 1024;
        $this->actingAs($this->staff('content-manager'))->post('/admin/media', ['folder' => 'products', 'files' => [$huge]])->assertSessionHasErrors('files.0');
    }

    public function test_failed_php_upload_shows_a_helpful_message(): void
    {
        $user = $this->staff('content-manager');
        $this->actingAs($user)->post('/admin/media', ['folder' => 'products', 'files' => [$this->failedUpload('x.jpg', UPLOAD_ERR_INI_SIZE)]])
            ->assertSessionHasErrors('files.0');
        $this->assertStringContainsString('bigger than PHP allows', (string) error('files.0'));

        $this->actingAs($user)->post('/admin/media', ['folder' => 'products', 'files' => [$this->failedUpload('y.jpg', UPLOAD_ERR_CANT_WRITE)]])
            ->assertSessionHasErrors('files.0');
        $this->assertStringContainsString('temporary folder', (string) error('files.0'));

        $cat = Factory::category();
        $this->actingAs($user)->post('/admin/products', ['name' => 'X', 'product_category_id' => $cat->id, 'availability_status' => 'enquire', 'image' => $this->failedUpload('z.jpg', UPLOAD_ERR_NO_TMP_DIR)])
            ->assertSessionHasErrors('image');
        $this->assertStringContainsString('no temporary folder', (string) error('image'));
    }

    public function test_media_library_warns_about_low_upload_limits(): void
    {
        Config::set('innes.uploads.max_kb', 2048);
        $this->actingAs($this->staff('content-manager'))->get('/admin/media')->assertSee('UPLOAD_MAX_KB=10240');
        Config::set('innes.uploads.max_kb', 10240);

        $response = $this->actingAs($this->staff('content-manager'))->get('/admin/media')->assertOk();
        if ((int) ini_get('upload_max_filesize') < 10 && str_ends_with(strtoupper((string) ini_get('upload_max_filesize')), 'M')) {
            $response->assertSee('upload_max_filesize = 20M');
        } else {
            $response->assertDontSee('upload_max_filesize = 20M');
        }
    }

    public function test_too_large_request_shows_friendly_page(): void
    {
        $this->actingAs($this->staff('content-manager'))
            ->post('/admin/media', [], ['CONTENT_LENGTH' => (string) (1024 ** 3)])
            ->assertStatus(413)->assertSee('The upload was too large');
    }

    public function test_upload_rules_read_the_file_by_its_path(): void
    {
        $file = $this->fakeImage('photo.jpg', 800, 600);
        $validator = Validator::make(['image' => $file], ['image' => ImageUploader::rules()]);
        $this->assertFalse($validator->fails(), json_encode($validator->errors()));

        $media = app(ImageUploader::class)->storeMedia($file, 'services');
        $this->assertSame(800, $media->width);
        $this->assertSame('services', $media->folder);
    }

    public function test_service_form_upload_saves_image(): void
    {
        $service = Factory::service();
        $this->actingAs($this->staff('administrator'))->put("/admin/services/{$service->id}", [
            'name' => $service->name, 'short_description' => 'x', 'is_published' => '1',
            'image' => $this->fakeImage('eye.jpg', 1200, 800),
        ])->assertRedirect('/admin/services')->assertSessionHasNoErrors();

        $this->assertTrue(str_starts_with((string) $service->refresh()->image_path, 'media/services/'));
    }
}

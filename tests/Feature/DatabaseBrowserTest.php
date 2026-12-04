<?php

namespace Tests\Feature;

use App\Core\DB;
use App\Core\Date;
use Tests\Support\Factory;
use Tests\TestCase;

/** The database-viewer parts of the Laravel MediaAndDatabaseTest. */
class DatabaseBrowserTest extends TestCase
{
    public function test_receptionist_cannot_use_database(): void
    {
        $this->actingAs($this->staff('receptionist'))->get('/admin/database')->assertForbidden();
    }

    public function test_super_admin_browses_database_read_only_without_secrets(): void
    {
        $customer = Factory::user(['email' => 'browse@example.com']);
        $admin = $this->staff('super-admin');

        $this->actingAs($admin)->get('/admin/database')->assertOk()->assertSee('users')->assertSee('appointments')
            ->assertDontSee('password_reset_tokens')->assertDontSee('rate_limits');
        $this->actingAs($admin)->get('/admin/database/users')->assertOk()
            ->assertSee('browse@example.com')
            ->assertDontSee((string) $customer->getRaw('password'))
            ->assertSee('Hidden for security: password.');

        // An image stored in the database is shown as a size, never as raw bytes.
        $mediaId = DB::table('media')->insertGetId(['folder' => 'general', 'path' => 'general/abc123.jpg', 'original_name' => 'x.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 2048, 'created_at' => Date::now(), 'updated_at' => Date::now()]);
        DB::table('media_contents')->insert(['media_id' => $mediaId, 'data' => str_repeat("\xFF\xD8binary", 300)]);
        $this->actingAs($admin)->get('/admin/database/media_contents')->assertOk()->assertSee('[image file, 2.3 KB]')->assertDontSee('binary');

        $this->actingAs($admin)->get('/admin/database/sessions')->assertNotFound();
        $this->actingAs($admin)->get('/admin/database/password_reset_tokens')->assertNotFound();
        $this->actingAs($admin)->get('/admin/database/rate_limits')->assertNotFound();
        $this->actingAs($admin)->get('/admin/database/no_such_table')->assertNotFound();
        $this->actingAs($admin)->get('/admin/database/users;drop')->assertNotFound();
        $this->assertDatabaseHas('audit_logs', ['action' => 'database.table_viewed']);
    }

    public function test_database_browser_is_read_only(): void
    {
        $this->actingAs($this->staff('super-admin'))->post('/admin/database/users', [])->assertStatus(405);
    }

    public function test_administrator_cannot_browse_database(): void
    {
        $this->actingAs($this->staff('administrator'))->get('/admin/database')->assertForbidden();
    }
}

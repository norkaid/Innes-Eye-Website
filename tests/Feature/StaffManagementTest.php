<?php

namespace Tests\Feature;

use App\Core\Auth;
use App\Core\Config;
use App\Models\Role;
use App\Models\User;
use App\Services\Settings;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    private function roleId(string $slug): int
    {
        return (int) Role::query()->where('slug', $slug)->value('id');
    }

    public function test_super_admin_can_create_staff_with_roles(): void
    {
        $super = $this->staff('super-admin');
        $this->actingAs($super)->post('/admin/staff', [
            'first_name' => 'Abena', 'last_name' => 'Owusu', 'email' => 'abena@innes.test',
            'password' => 'Strong-Pass-123', 'password_confirmation' => 'Strong-Pass-123', 'roles' => [$this->roleId('receptionist')],
        ])->assertRedirect('/admin/staff')->assertSessionHasNoErrors();

        $members = User::query()->where('email', 'abena@innes.test')->get();
        $this->assertCount(1, $members);
        $this->assertTrue($members[0]->isStaff());
        $this->assertTrue($members[0]->hasRole('receptionist'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.created', 'entity_id' => $members[0]->id]);
    }

    public function test_only_staff_managers_can_reach_staff_module(): void
    {
        $this->actingAs($this->staff('administrator'))->post('/admin/staff', [])->assertForbidden();
        $this->actingAs($this->staff('receptionist'))->get('/admin/staff')->assertForbidden();
    }

    public function test_staff_cannot_change_their_own_roles(): void
    {
        $super = $this->staff('super-admin');
        $this->actingAs($super)->put("/admin/staff/{$super->id}", [
            'first_name' => 'Me', 'last_name' => 'Self', 'email' => $super->email, 'roles' => [$this->roleId('receptionist')],
        ])->assertSessionHasErrors('roles');
        $this->assertTrue($super->refresh()->hasRole('super-admin'));
    }

    public function test_staff_cannot_grant_permissions_they_do_not_hold(): void
    {
        // Give administrators staff management for this test; they still must not grant super-admin.
        $original = config('innes.roles.administrator.permissions');
        Config::set('innes.roles.administrator.permissions', array_merge($original, ['staff.manage']));
        try {
            $admin = $this->staff('administrator');
            $target = $this->staff('receptionist');

            $this->actingAs($admin)->put("/admin/staff/{$target->id}", [
                'first_name' => 'T', 'last_name' => 'R', 'email' => $target->email, 'roles' => [$this->roleId('super-admin')],
            ])->assertSessionHasErrors('roles.0');
            $this->assertFalse($target->refresh()->hasRole('super-admin'));

            $this->actingAs($admin)->post('/admin/staff', [
                'first_name' => 'X', 'last_name' => 'Y', 'email' => 'x@innes.test', 'password' => 'Strong-Pass-123', 'password_confirmation' => 'Strong-Pass-123',
                'roles' => [$this->roleId('super-admin')],
            ])->assertSessionHasErrors('roles.0');
            $this->assertDatabaseMissing('users', ['email' => 'x@innes.test']);

            // Cannot edit a more privileged account.
            $super = $this->staff('super-admin');
            $this->actingAs($admin)->get("/admin/staff/{$super->id}/edit")->assertForbidden();
        } finally {
            Config::set('innes.roles.administrator.permissions', $original);
        }
    }

    public function test_cannot_deactivate_self_or_last_super_admin(): void
    {
        $super = $this->staff('super-admin');
        $this->actingAs($super)->patch("/admin/staff/{$super->id}/status")->assertSessionHas('error');
        $this->assertTrue($super->refresh()->is_active);
    }

    public function test_last_active_super_admin_is_protected(): void
    {
        $super = $this->staff('super-admin');
        $other = $this->staff('super-admin');
        // With two active Super Admins one may deactivate the other.
        $this->actingAs($super)->patch("/admin/staff/{$other->id}/status")->assertSessionHas('success');
        $this->assertFalse($other->refresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.deactivated', 'entity_id' => $other->id]);

        // $super is now the only active Super Admin: the Super Admin role cannot be taken away from the other account.
        $this->actingAs($super)->put("/admin/staff/{$other->id}", [
            'first_name' => 'O', 'last_name' => 'T', 'email' => $other->email, 'roles' => [$this->roleId('receptionist')],
        ])->assertSessionHasErrors('roles');
        $this->assertTrue($other->refresh()->hasRole('super-admin'));
        $this->assertSame('There must be at least one active Super Admin.', $this->session()->getFlash('errors')['roles'][0]);
    }

    public function test_deactivated_staff_cannot_sign_in(): void
    {
        $super = $this->staff('super-admin');
        $member = $this->staff('receptionist');
        $this->actingAs($super)->patch("/admin/staff/{$member->id}/status")->assertSessionHas('success');
        $this->assertFalse($member->refresh()->is_active);

        $this->session()->forget('auth_user_id');
        Auth::reset();
        $this->post('/login', ['email' => $member->email, 'password' => 'Password-123'])->assertSessionHasErrors('email');
        $this->assertNull($this->session()->get('auth_user_id'), 'Expected to stay signed out.');
    }

    public function test_settings_sections_are_permission_checked(): void
    {
        $admin = $this->staff('administrator');
        $this->actingAs($admin)->put('/admin/settings', ['section' => 'general', 'business_name' => 'Innes Eye & Visioncare Centre', 'contact_phone' => '+233 30 000 0000'])->assertSessionHasNoErrors();
        app(Settings::class)->flush();
        $this->assertSame('+233 30 000 0000', app(Settings::class)->get('contact_phone'));

        // Administrators cannot change booking rules (settings.system).
        $this->actingAs($admin)->put('/admin/settings', ['section' => 'system', 'booking_lead_time_hours' => 0, 'booking_window_days' => 10, 'slot_duration_minutes' => 30, 'slot_capacity' => 5, 'cancellation_cutoff_hours' => 0])->assertForbidden();

        $super = $this->staff('super-admin');
        $this->actingAs($super)->put('/admin/settings', ['section' => 'system', 'booking_lead_time_hours' => 2, 'booking_window_days' => 30, 'slot_duration_minutes' => 15, 'slot_capacity' => 2, 'cancellation_cutoff_hours' => 12, 'notify_customer_emails' => '0'])->assertSessionHasNoErrors();
        app(Settings::class)->flush();
        $this->assertSame(15, app(Settings::class)->int('slot_duration_minutes'));
    }
}

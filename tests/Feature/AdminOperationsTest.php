<?php

namespace Tests\Feature;

use App\Core\Auth;
use Tests\Support\Factory;
use Tests\TestCase;

/** Customers, own password and reports (no direct Laravel test; covers the ported behaviour). */
class AdminOperationsTest extends TestCase
{
    public function test_staff_change_their_own_password(): void
    {
        $staff = $this->staff('receptionist');
        $this->actingAs($staff)->put('/admin/password', ['current_password' => 'wrong', 'password' => 'New-Password-2026', 'password_confirmation' => 'New-Password-2026'])
            ->assertSessionHasErrors('current_password');
        $this->actingAs($staff)->put('/admin/password', ['current_password' => 'Password-123', 'password' => 'weak', 'password_confirmation' => 'weak'])
            ->assertSessionHasErrors('password');
        $this->actingAs($staff)->put('/admin/password', ['current_password' => 'Password-123', 'password' => 'New-Password-2026', 'password_confirmation' => 'New-Password-2026'])
            ->assertRedirect()->assertSessionHas('success', 'Your password has been changed.');
        $this->assertNotNull(Auth::validate($staff->email, 'New-Password-2026'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.password_changed', 'entity_id' => $staff->id]);
        // The form re-renders with the errors without warnings.
        $this->actingAs($staff)->put('/admin/password', ['current_password' => 'wrong']);
        $this->actingAs($staff)->get('/admin/password')->assertOk()->assertSee('The password is incorrect.');
    }

    public function test_customer_details_are_edited_and_accounts_toggled_by_permitted_staff(): void
    {
        $customer = Factory::user(['first_name' => 'Ama', 'last_name' => 'Mensah']);
        $receptionist = $this->staff('receptionist');
        $this->actingAs($receptionist)->get('/admin/customers')->assertOk()->assertSee('Ama Mensah');
        $this->actingAs($receptionist)->get("/admin/customers/{$customer->id}/edit")->assertForbidden();
        $this->actingAs($receptionist)->patch("/admin/customers/{$customer->id}/status")->assertForbidden();

        $admin = $this->staff('administrator');
        $this->actingAs($admin)->patch("/admin/customers/{$customer->id}", ['first_name' => 'Ama', 'last_name' => 'Owusu', 'email' => 'AMA@Example.com', 'phone' => 'not a phone'])
            ->assertSessionHasErrors('phone');
        $this->actingAs($admin)->patch("/admin/customers/{$customer->id}", ['first_name' => 'Ama', 'last_name' => 'Owusu', 'email' => 'AMA@Example.com', 'phone' => '024 123 4567'])
            ->assertRedirect("/admin/customers/{$customer->id}");
        $this->assertDatabaseHas('users', ['id' => $customer->id, 'last_name' => 'Owusu', 'email' => 'ama@example.com']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'customer.updated', 'entity_id' => $customer->id]);

        $this->actingAs($admin)->patch("/admin/customers/{$customer->id}/status")->assertSessionHas('success', 'Account deactivated. The customer can no longer sign in.');
        $this->assertFalse($customer->refresh()->is_active);
        // Customer accounts only: staff records are not reachable here.
        $this->actingAs($admin)->patch("/admin/customers/{$receptionist->id}/status")->assertNotFound();
        $this->assertTrue($receptionist->refresh()->is_active);
    }

    public function test_report_dates_are_validated_and_csv_is_safe(): void
    {
        $admin = $this->staff('administrator');
        $this->actingAs($admin)->get('/admin/reports?from=2026-03-10&to=2026-03-01')->assertRedirect()->assertSessionHasErrors('to');
        $this->actingAs($admin)->get('/admin/reports?from=bad')->assertSessionHasErrors('from');

        $this->freezeMonday();
        [$branch, $service] = Factory::branchWithService(['name' => '=HYPERLINK("x")']);
        Factory::appointment(['branch_id' => $branch->id, 'service_id' => $service->id]);
        $response = $this->actingAs($admin)->get('/admin/reports/export?from=2026-03-01&to=2026-03-02')->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->header('Content-Type'));
        $this->assertStringContainsString('innes-report-20260301-20260302.csv', (string) $response->header('Content-Disposition'));
        $this->assertStringContainsString("Report,Group,Item,Count\n", $response->content());
        $this->assertStringContainsString("'=HYPERLINK", $response->content());
        $this->assertDatabaseHas('audit_logs', ['action' => 'report.exported']);
        $this->actingAs($admin)->get('/admin/reports')->assertOk()->assertSee('Requests by branch')->assertSee('=HYPERLINK(&quot;x&quot;)', false);
    }

    public function test_staff_form_shows_role_errors_and_keeps_input(): void
    {
        $super = $this->staff('super-admin');
        $this->actingAs($super)->post('/admin/staff', ['first_name' => 'Kofi', 'last_name' => '', 'email' => 'kofi@innes.test', 'password' => 'x', 'password_confirmation' => 'y'])
            ->assertSessionHasErrors(['last_name', 'password', 'roles']);
        $this->actingAs($super)->get('/admin/staff/create')->assertOk()->assertSee('value="Kofi"', false)->assertSee('The roles field is required.')
            ->assertSee('Super Admin')->assertSee('Receptionist');
        // Own account: roles cannot be changed, so no role checkboxes are shown.
        $this->actingAs($super)->get("/admin/staff/{$super->id}/edit")->assertOk()->assertSee('You cannot change your own roles.')->assertDontSee('name="roles[]"', false);
        $this->actingAs($super)->get('/admin/staff')->assertOk()->assertSee('(you)')->assertSee('All permissions');
    }
}

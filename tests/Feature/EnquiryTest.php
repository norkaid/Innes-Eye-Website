<?php

namespace Tests\Feature;

use App\Core\App;
use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use Tests\Support\Factory;
use Tests\TestCase;

class EnquiryTest extends TestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kwame Asante', 'email' => 'kwame@example.com', 'phone' => '', 'subject' => 'Opening hours',
            'message' => 'Are you open on Saturdays?', 'privacy_consent' => '1',
        ], $this->spamFields(), $overrides);
    }

    private function sole(): Enquiry
    {
        $all = Enquiry::all();
        $this->assertCount(1, $all);

        return $all[0];
    }

    public function test_enquiry_is_saved_as_new(): void
    {
        $this->post('/contact', $this->payload())->assertRedirect('/contact')->assertSessionHas('enquiry_sent');
        $e = $this->sole();
        $this->assertSame(EnquiryStatus::New, $e->status);
        $this->assertNull($e->phone);
        $this->followingRedirects()->post('/contact', $this->payload())->assertSee('Message sent');
    }

    public function test_status_cannot_be_set_by_public(): void
    {
        $this->post('/contact', $this->payload(['status' => 'resolved', 'assigned_to' => 1, 'user_id' => 1]));
        $e = $this->sole();
        $this->assertSame(EnquiryStatus::New, $e->status);
        $this->assertNull($e->assigned_to);
        $this->assertNull($e->user_id);
    }

    public function test_validation_and_spam_protection(): void
    {
        $this->post('/contact', $this->spamFields())->assertSessionHasErrors(['name', 'email', 'subject', 'message', 'privacy_consent']);
        $this->post('/contact', $this->payload(['email' => 'nope', 'message' => 'short']))->assertSessionHasErrors(['email', 'message']);
        $this->post('/contact', $this->payload(['phone' => 'call me maybe']))->assertSessionHasErrors(['phone']);
        $this->post('/contact', $this->payload(['website_url' => 'spam']))->assertSessionHasErrors('form');
        $this->post('/contact', $this->payload(['form_started_at' => 'forged']))->assertSessionHasErrors('form');
        $this->post('/contact', $this->payload(['form_started_at' => \App\Core\Crypt::encrypt(time())]))->assertSessionHasErrors('form');
        $this->assertDatabaseCount('enquiries', 0);
    }

    public function test_contact_form_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact', $this->payload());
        }
        $this->post('/contact', $this->payload())->assertStatus(429);
    }

    public function test_product_enquiry_links_product(): void
    {
        $product = Factory::product();
        $this->get('/contact?product='.$product->slug)->assertSee($product->name)->assertSee('Product enquiry: '.$product->name);
        $this->post('/contact', $this->payload(['product' => $product->slug]));
        $this->assertSame($product->id, $this->sole()->product_id);
    }

    public function test_signed_in_customer_is_linked_and_staff_are_notified(): void
    {
        settings()->put(['notify_staff_email' => 'staff@example.com', 'notify_customer_emails' => '1']);
        $customer = Factory::user();
        $this->actingAs($customer)->post('/contact', $this->payload());
        $e = $this->sole();
        $this->assertSame($customer->id, $e->user_id);
        $subjects = array_column($this->sentMail(), 'subject', 'to');
        $this->assertSame('New website enquiry', $subjects['staff@example.com'] ?? null);
        $this->assertSame('We received your message', $subjects['kwame@example.com'] ?? null);
    }

    public function test_staff_can_update_assign_and_add_private_notes(): void
    {
        $staff = $this->staff('receptionist');
        $customer = Factory::user();
        $e = Factory::enquiry(['user_id' => $customer->id]);

        $this->actingAs($staff)->get('/admin/enquiries')->assertOk()->assertSee($e->subject);
        $this->actingAs($staff)->patch("/admin/enquiries/{$e->id}", ['status' => 'in_progress', 'assigned_to' => $staff->id])->assertSessionHasNoErrors();
        $this->actingAs($staff)->post("/admin/enquiries/{$e->id}/notes", ['note' => 'SECRET-INTERNAL-NOTE'])->assertSessionHasNoErrors();
        $e->refresh();
        $this->assertSame(EnquiryStatus::InProgress, $e->status);
        $this->assertSame($staff->id, $e->assigned_to);
        $this->actingAs($staff)->get("/admin/enquiries/{$e->id}")->assertOk()->assertSee('SECRET-INTERNAL-NOTE');
        $this->assertDatabaseHas('audit_logs', ['action' => 'enquiry.updated', 'entity_id' => $e->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'enquiry.note_added', 'entity_id' => $e->id]);

        // Filters.
        $this->actingAs($staff)->get('/admin/enquiries?assigned=me')->assertSee($e->subject);
        $this->actingAs($staff)->get('/admin/enquiries?assigned=none')->assertDontSee($e->subject);
        $this->actingAs($staff)->get('/admin/enquiries?status=resolved')->assertSee('No enquiries match');

        // Cannot assign to someone who can't manage enquiries.
        $content = $this->staff('content-manager');
        $this->actingAs($staff)->patch("/admin/enquiries/{$e->id}", ['status' => 'in_progress', 'assigned_to' => $content->id])->assertSessionHasErrors('assigned_to');

        // Customer never sees the note (customer area belongs to the accounts module).
        if (App::router()->has('account.enquiries')) {
            $this->actingAs($customer)->get('/account/enquiries')->assertSee($e->subject)->assertDontSee('SECRET-INTERNAL-NOTE');
        }
    }

    public function test_content_manager_cannot_see_enquiries(): void
    {
        $e = Factory::enquiry();
        $this->actingAs($this->staff('content-manager'))->get("/admin/enquiries/{$e->id}")->assertForbidden();
        $this->actingAs($this->staff('content-manager'))->get('/admin/enquiries')->assertForbidden();
    }

    public function test_customers_and_guests_cannot_reach_admin_enquiries(): void
    {
        $e = Factory::enquiry();
        $this->get("/admin/enquiries/{$e->id}")->assertRedirect();
        $this->actingAs(Factory::user())->get("/admin/enquiries/{$e->id}")->assertForbidden();
    }
}

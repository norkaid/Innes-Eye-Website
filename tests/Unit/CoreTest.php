<?php

namespace Tests\Unit;

use App\Core\Crypt;
use App\Core\RateLimiter;
use App\Core\Validator;
use App\Enums\AppointmentStatus;
use App\Models\Branch;
use App\Models\Product;
use Tests\Support\Factory;
use Tests\TestCase;

/** Checks of the framework layer (no routes needed). */
class CoreTest extends TestCase
{
    public function test_models_relations_and_soft_deletes(): void
    {
        [$b] = Factory::branchWithService();
        $this->assertCount(1, $b->services);
        $this->assertCount(7, $b->openingHours);
        $this->assertSame('Closed', $b->hoursFor(7)->display());
        $b->delete();
        $this->assertNull(Branch::find($b->id));
        $this->assertNotNull(Branch::query()->withTrashed()->find($b->id));
        $a = Factory::appointment();
        $this->assertSame(AppointmentStatus::Pending, $a->refresh()->status);
        Factory::product();
        $this->assertSame(1, Product::query()->published()->count());
    }

    public function test_permissions(): void
    {
        $staff = Factory::staff('receptionist');
        $this->assertTrue($staff->hasPermission('appointments.manage'));
        $this->assertFalse($staff->hasPermission('staff.manage'));
        $this->assertTrue(Factory::staff('super-admin')->hasPermission('database.view'));
        $this->assertFalse(Factory::user()->hasPermission('dashboard.view'));
    }

    public function test_validator(): void
    {
        $v = Validator::make(['email' => 'x', 'n' => '5', 'items' => ['1', 'a']], ['email' => 'required|email', 'n' => 'integer|min:10', 'items.*' => 'integer', 'missing' => 'required']);
        $this->assertTrue($v->fails());
        $this->assertSame(['email', 'n', 'items.1', 'missing'], array_keys($v->errors()));
        $ok = Validator::make(['name' => 'Ama', 'extra' => 'x'], ['name' => 'required|string|max:5'])->validate();
        $this->assertSame(['name' => 'Ama'], $ok);
    }

    public function test_crypt_and_rate_limiter(): void
    {
        $this->assertSame(123, Crypt::decrypt(Crypt::encrypt(123)));
        $this->assertNull(Crypt::decrypt('tampered'));
        for ($i = 0; $i < 3; $i++) {
            RateLimiter::hit('k', 60);
        }
        $this->assertTrue(RateLimiter::tooManyAttempts('k', 3));
        $this->assertFalse(RateLimiter::tooManyAttempts('other', 3));
    }
}

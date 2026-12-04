<?php

namespace Tests\Support;

use App\Core\Date;
use App\Core\Str;
use App\Enums\AppointmentStatus;
use App\Enums\ArticleStatus;
use App\Enums\EnquiryStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductAvailability;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\BranchOpeningHour;
use App\Models\Enquiry;
use App\Models\HealthArticle;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\User;

/**
 * Test data. Each method saves a row with sensible defaults; pass $attributes to override any column.
 *   Factory::user(); Factory::staff('receptionist'); Factory::branch(); Factory::appointment(['status' => AppointmentStatus::Confirmed]);
 */
class Factory
{
    private static int $n = 0;

    private static function n(): int
    {
        return ++self::$n;
    }

    public static function user(array $attributes = []): User
    {
        $n = self::n();

        return User::create(array_merge([
            'first_name' => 'Test',
            'last_name' => 'User '.$n,
            'email' => "user{$n}_".Str::random(5).'@example.com',
            'phone' => '+233 24 000 '.str_pad((string) ($n % 10000), 4, '0', STR_PAD_LEFT),
            'password' => 'Password-123',
            'account_type' => User::TYPE_CUSTOMER,
            'is_active' => true,
            'email_verified_at' => Date::now(),
        ], $attributes), true);
    }

    /** Staff member with the given role slug (the role is created from config if missing). */
    public static function staff(string $role = 'administrator', array $attributes = []): User
    {
        $user = self::user(array_merge(['account_type' => User::TYPE_STAFF], $attributes));
        $config = config("innes.roles.$role");
        $r = Role::query()->where('slug', $role)->first()
            ?? Role::create(['slug' => $role, 'name' => $config['name'], 'rank' => $config['rank'], 'description' => $config['description']]);
        $user->syncRoles([$r->id]);

        return $user->refresh();
    }

    /** Open Monday–Saturday 08:00–17:00, closed Sunday. */
    public static function branch(array $attributes = []): Branch
    {
        $branch = Branch::create(array_merge([
            'name' => 'Test Branch '.self::n(),
            'address' => 'Test address',
            'city' => 'Accra',
            'region' => 'Greater Accra',
            'phone' => '+233 30 000 0000',
            'is_active' => true,
        ], $attributes), true);
        foreach (Branch::DAYS as $day => $_) {
            BranchOpeningHour::create([
                'branch_id' => $branch->id,
                'day_of_week' => $day,
                'is_closed' => $day === 7,
                'opens_at' => $day === 7 ? null : '08:00:00',
                'closes_at' => $day === 7 ? null : '17:00:00',
            ], true);
        }

        return $branch;
    }

    public static function service(array $attributes = []): Service
    {
        return Service::create(array_merge([
            'name' => 'Service '.self::n(),
            'short_description' => 'A short description.',
            'description' => 'A longer description of the service.',
            'is_published' => true,
            'display_order' => 0,
        ], $attributes), true);
    }

    /** A branch offering a service. @return array{0: Branch, 1: Service} */
    public static function branchWithService(array $branch = [], array $service = []): array
    {
        $b = self::branch($branch);
        $s = self::service($service);
        $b->syncServices([$s->id]);

        return [$b->refresh(), $s];
    }

    public static function category(array $attributes = []): ProductCategory
    {
        return ProductCategory::create(array_merge(['name' => 'Category '.self::n(), 'is_active' => true], $attributes), true);
    }

    public static function product(array $attributes = []): Product
    {
        if (! isset($attributes['product_category_id'])) {
            $attributes['product_category_id'] = self::category()->id;
        }

        return Product::create(array_merge([
            'name' => 'Product '.self::n(),
            'brand' => 'Brand',
            'short_description' => 'A product.',
            'availability_status' => ProductAvailability::Enquire,
            'is_published' => true,
            'is_purchasable' => true,
        ], $attributes), true);
    }

    public static function appointment(array $attributes = []): Appointment
    {
        if (! isset($attributes['branch_id']) || ! isset($attributes['service_id'])) {
            [$b, $s] = self::branchWithService();
            $attributes += ['branch_id' => $b->id, 'service_id' => $s->id];
        }

        return Appointment::create(array_merge([
            'reference_code' => 'IEV-'.strtoupper(Str::random(8, 'ABCDEFGHJKMNPQRSTUVWXYZ23456789')),
            'customer_name' => 'Ama Mensah',
            'customer_email' => 'ama'.self::n().'@example.com',
            'customer_phone' => '+233 24 000 0000',
            'requested_date' => Date::now()->modify('next wednesday')->addDays(7)->toDateString(),
            'requested_time' => '10:00:00',
            'status' => AppointmentStatus::Pending,
            'payment_status' => PaymentStatus::NotRequired,
        ], $attributes), true);
    }

    public static function enquiry(array $attributes = []): Enquiry
    {
        return Enquiry::create(array_merge([
            'name' => 'Kwame Asante',
            'email' => 'kwame'.self::n().'@example.com',
            'subject' => 'A question',
            'message' => 'Are you open on Saturdays?',
            'status' => EnquiryStatus::New,
        ], $attributes), true);
    }

    public static function article(array $attributes = []): HealthArticle
    {
        $status = $attributes['status'] ?? ArticleStatus::Published;

        return HealthArticle::create(array_merge([
            'title' => 'Article '.self::n(),
            'excerpt' => 'A short summary.',
            'body' => "First paragraph.\n\nSecond paragraph.",
            'status' => $status,
            'published_at' => $status === ArticleStatus::Published ? Date::now()->subDays(1) : null,
        ], $attributes), true);
    }

    public static function teamMember(array $attributes = []): TeamMember
    {
        return TeamMember::create(array_merge([
            'name' => 'Team Member '.self::n(),
            'job_title' => 'Optometrist',
            'bio' => 'Short biography.',
            'is_published' => true,
            'display_order' => 0,
        ], $attributes), true);
    }
}

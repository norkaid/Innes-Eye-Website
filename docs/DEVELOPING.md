# Developing the plain-PHP version

This is a rebuild of the original Laravel app in plain PHP 8.2+ with MySQL, no Composer, no Node.
The look (CSS classes in `public/css/app.css`) and the Alpine.js behaviour (`public/js/app.js`) are unchanged,
so templates keep the same HTML and Tailwind classes as the Laravel Blade views.

## Layout of the project

| Path | What |
|---|---|
| `public/index.php` | Front controller. Only `public/` is reachable from the web |
| `server.php` | Router for `php -S localhost:8000 -t public server.php` (local use) |
| `app/bootstrap.php` | Autoloader (`App\` → `app/`, `Tests\` → `tests/`, `Database\Seeds\` → `database/seeds/`), `.env`, config |
| `app/helpers.php` | Global helpers: `config() env() app() request() session() e() url() asset() route() signed_route() view() component() icon() redirect() redirect_route() back() back_url() abort() abort_if() abort_unless() csrf_field() method_field() old() has_old_input() errors() error() auth_user() can() settings() validate() data_get() now() today() money() filled() blank()` |
| `app/Core/` | Framework: `App` (kernel), `Router`/`Route`, `Request`, `Response`, `Session`, `Auth`, `Middleware`, `Validator`, `ValidationException`, `HttpException`, `View`, `Paginator`, `DB`, `QueryBuilder`, `Model`, `Date`, `Str`, `Crypt`, `Url` (signed links), `RateLimiter`, `Http` (cURL client), `Log`, `Container`, `Migrator` |
| `app/Models/` | All models (already written – reuse, extend if needed) |
| `app/Enums/` | Status enums (unchanged from Laravel) |
| `app/Services/` | Business logic. Core already has `Settings`, `AuditLogger`, `Mailer`, `MailMessage`, `Notification`, `NotificationService`, `SmsService`, `SpamCheck` |
| `app/Notifications/` | Email notifications: classes extending `App\Services\Notification` with `toMail(): MailMessage` |
| `app/Controllers/{Public,Auth,Customer,Admin}/` | Controllers |
| `app/Console/Commands/` | `php bin/innes <name>` commands (extend `App\Console\Command`) |
| `routes/*.php` | Route files, all loaded (alphabetically). Each module has its own file |
| `views/` | Plain-PHP templates (`layouts/`, `components/`, `public/`, `auth/`, `customer/`, `admin/`, `emails/`, `errors/`) |
| `database/schema.sql` | Full MySQL schema. Changes after go-live: new `database/migrations/NNNN_name.sql` files |
| `database/seeds/` | `RoleSeeder`, `DemoContentSeeder` |
| `tests/` | `TestCase`, `TestResponse`, `Support/Factory`, `Feature/*Test.php`, `Unit/*Test.php` |
| `bin/innes` | CLI: `key:generate`, `migrate`, `db:seed`, `create-admin`, … |
| `bin/test` | Test runner |

## Running it locally (XAMPP on this Mac)

```bash
PHP=/Applications/XAMPP/xamppfiles/bin/php
$PHP bin/innes migrate && $PHP bin/innes db:seed
$PHP -S localhost:8000 -t public server.php
DB_TEST_DATABASE=innes_test_x $PHP bin/test            # all tests
DB_TEST_DATABASE=innes_test_x $PHP bin/test Contact    # tests whose Class::method contains "Contact"
```

`bin/test` **drops and rebuilds** the test database each run. Use your own `DB_TEST_DATABASE` name so
parallel runs do not collide. Never point it at `innes_php`.

## Porting rules

1. **Keep names from the Laravel original**: same route names and URLs, same service class and public method
   names and signatures (minus Laravel types), same view structure and wording, same validation rules and
   messages. Other modules call your code by those names.
2. **Never edit another module's files.** Core files (`app/Core`, `app/helpers.php`, `app/Models`, `views/layouts`,
   shared `views/components`, `tests/TestCase.php`, `tests/Support/Factory.php`) may only get small, backwards-compatible
   additions when truly needed; list every such change in your final report.
3. Security behaviour must match the original: permission checks, ownership checks, mass-assignment limits
   (`$fillable`), CSRF, rate limits, signed links, escaping, audit logging, no sensitive data in logs.
4. Port the Laravel feature tests for your module to `tests/Feature/`, adapted to this TestCase API. All must pass.

## Routes

```php
// routes/public.php
use App\Controllers\Public\ServiceController;

$router->get('/services', [ServiceController::class, 'index'])->name('services.index');
$router->get('/services/{slug}', [ServiceController::class, 'show'])->name('services.show');
$router->post('/contact', [ContactController::class, 'store'], ['throttle:contact'])->name('contact.store');
$router->group(['prefix' => '/admin', 'name' => 'admin.', 'middleware' => ['auth', 'staff']], function ($router) {
    $router->get('/services', [Admin\ServiceController::class, 'index'], ['can:services.manage'])->name('services.index');
    $router->patch('/services/{id}/restore', [...], ['can:services.manage'])->name('services.restore')->where('id', '\d+');
});
```

Middleware names: `auth`, `guest`, `staff`, `customer`, `customer.accounts`, `shop`, `signed`, `can:<permission>`
(also `can:settings.access`), `throttle:<appointments|contact|login|register|checkout|password-reset>` or `throttle:60,1`.
CSRF is checked globally for POST/PUT/PATCH/DELETE (except `/paystack/webhook`). Forms send PATCH/PUT/DELETE as
POST with `method_field('PATCH')`.

Laravel `Route::resource` becomes explicit routes with the same names (`admin.services.index/create/store/edit/update/destroy`).
Route parameters are plain strings; look the model up yourself (`Service::query()->withTrashed()->findOrFail($id)`).
Laravel bound appointments by `reference_code` and orders by `reference` in some public/customer URLs – keep the same URL values.

## Controllers

```php
namespace App\Controllers\Public;

use App\Core\Request;
use App\Core\Response;

class ServiceController
{
    public function __construct(private SomeService $service) {}   // filled in automatically by type

    public function show(Request $request, string $slug): string|Response
    {
        $service = Service::query()->published()->where('slug', $slug)->firstOrFail();   // 404 if missing
        return view('public/services/show', ['service' => $service]);
    }

    public function store(Request $request): Response
    {
        $data = validate($request, ['name' => 'required|string|max:150']);
        // ...
        return redirect_route('services.index')->with('success', 'Saved.');
    }
}
```

- `abort(404)`, `abort_unless(can('x'), 403)`; `throw ValidationException::withMessages(['field' => 'Message'])`
  sends the user back with that error and their input.
- Responses: `view(...)` (string), `redirect_route(...)`, `redirect($url)`, `back()`, `->with('success', ...)`,
  `->withErrors([...])`, `->withInput()`, `json_response($data, $status)`, `Response::download($content, $name, $mime)`.
- The signed-in user: `auth_user()`; permission: `can('appointments.manage')`. `App\Core\Auth::login($user)` / `logout()`.
- Services: `app(ClassName::class)` or constructor injection.

## Validation

`validate($request, $rules, $messages = [], $attributes = [])` returns only the validated fields; see the rule list at
the top of `app/Core/Validator.php`. Laravel equivalents: `Rule::enum(X::class)` → `'enum:'.X::class`;
`Rule::in([...])` → `'in:'.implode(',', [...])`; `Rule::unique('users','email')->ignore($id)` → `'unique:users,email,'.$id`;
`Password::defaults()` → `'password'`; `Rule::requiredIf(cond)` → add `'required'` conditionally in PHP;
`after_or_equal:today`, `date_format:H:i`, `required_if:field,value`, closures `fn ($value, $fail) => ...`.
Input is trimmed and empty strings become null (as in Laravel). Checkboxes: `$request->boolean('x')`.

## Models

All models extend `App\Core\Model` (see its docblock). Key points:
- `Model::query()` → `QueryBuilder` with `where`, `orWhere`, `where(fn ($q) => ...)`, `whereIn`, `whereNull`, `whereLike`,
  `whereDate`, `whereBetween`, `whereRaw`, `orderBy`, `latest`, `limit`, `get()` (array), `first()`, `firstOrFail()`,
  `find`, `findOrFail`, `count`, `exists`, `sum`, `pluck`, `value`, `paginate($perPage)`, `update([...])`, `delete()`,
  `lockForUpdate()`, `withTrashed()`, `onlyTrashed()`, `when()`, and model scopes (`->published()`).
- Results are **arrays**, not collections: use `count()`, `array_map`, `foreach`, `$list === []`.
- Relations read as properties are loaded once: `$appointment->branch->name`, `$branch->openingHours` (array).
  Calling the method gives a query: `$order->items()->count()`.
- `Model::create($data)` respects `$fillable`; `Model::create($data, true)` / `->forceFill([...])` sets anything.
  `->save()`, `->update([...])` (fillable), `->delete()` (soft delete when the model has it), `->restore()`, `->refresh()`.
- Casts give `App\Core\Date` (Carbon-like: `format`, `isPast`, `diffForHumans`, `addDays`, `toDateString`…), enums, bools, floats.
- Pivot tables: `$branch->syncServices([...])`, `$service->syncBranches([...])`, `$user->syncRoles([...])`.
- Polymorphic payments: `payments.payable_type` is `'Order'` or `'Appointment'`; `$payment->payable()`.
- Laravel's `notifications` table is replaced by `account_notifications` (`AccountNotification::send($user, $title, $body, $url)`;
  `$user->unreadNotificationCount()`).
- Transactions: `DB::transaction(fn () => ...)` (nested calls use savepoints).

## Views

Plain PHP. **Escape every value with `e()`** (`{{ }}` in Blade). `{!! !!}` → print without `e()` only for HTML you built safely.

```php
<?php $this->layout('layouts/public', ['title' => $service->name, 'description' => $service->short_description]) ?>
<?php $this->start('head') ?><link rel="preload" ...><?php $this->stop() ?>

<?= component('components/page-header', ['title' => 'Services', 'breadcrumbs' => ['Services' => null]]) ?>
<form method="POST" action="<?= e(route('contact.store')) ?>">
    <?= csrf_field() ?>
    <?= component('components/form/honeypot') ?>
    <?= component('components/form/input', ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'attrs' => 'autocomplete="email"']) ?>
    <?= component('components/form/select', ['name' => 'branch_id', 'label' => 'Branch', 'options' => $options, 'placeholder' => 'Choose…']) ?>
    <?= component('components/form/textarea', ['name' => 'message', 'label' => 'Message', 'rows' => 6]) ?>
    <?= component('components/form/checkbox', ['name' => 'privacy_consent', 'label' => '...', 'checked' => false]) ?>
</form>
<?= $paginator->links() ?>
<?= icon('calendar', 'h-4 w-4') ?>
```

Layouts: `layouts/public` (title, description, image, noindex), `layouts/auth` (title), `layouts/account` (title),
`layouts/admin` (title; sections `actions` and `breadcrumb`). Shared components: `alert` (type, title, slot), `flash`,
`page-header`, `breadcrumbs`, `section-heading`, `empty-state` (title, icon, slot), `cta-band`, `status-badge` (status),
`pagination`, `logo`, `icon`, `form/{input,select,textarea,checkbox,honeypot}`, `admin/{delete-button,filter-bar,stat-card,publish-badge}`.
A Blade component with a slot becomes `component('...', ['slot' => $html])`; build `$html` with `ob_start()` / `ob_get_clean()`
or a string. Blade `@json` → `e(json_encode($x))` inside attributes. Alpine attributes (`x-data`, `@click`) stay as they are.
`$site` in Blade = `settings()` (also available as `$site` in every template).

## Email, SMS, account messages

```php
class AppointmentStatusChanged extends \App\Services\Notification
{
    public function __construct(public Appointment $appointment) {}
    public function toMail(): MailMessage { return (new MailMessage)->subject('...')->greeting('...')->line('**bold**')->action('View', $url); }
}
app(NotificationService::class)->toCustomer($email, new AppointmentStatusChanged($a), $a);   // returns true only if really sent
app(NotificationService::class)->toStaff(new StaffNewEnquiry($e), $e);
app(NotificationService::class)->smsToCustomer($phone, 'TypeName', $text, $a);
AccountNotification::send($user, $title, $body, $url);
```

In tests mail goes to memory: `$this->sentMail()`; SMS driver is `log` unless a test changes
`Config::set('services.sms.driver', 'arkesel')` with `Http::fake([...])`.

## Tests

```php
namespace Tests\Feature;

use Tests\Support\Factory;
use Tests\TestCase;

class ContactTest extends TestCase
{
    public function test_enquiry_is_saved(): void
    {
        $this->post('/contact', ['name' => 'Ama', ...] + $this->spamFields())->assertRedirect('/contact')->assertSessionHas('enquiry_sent');
        $this->assertDatabaseHas('enquiries', ['email' => 'ama@example.com']);
        $this->actingAs($this->staff('receptionist'))->get('/admin/enquiries')->assertOk()->assertSee('Ama');
    }
}
```

Each test runs in a rolled-back transaction with roles seeded. Factories: `Factory::user/staff/branch/service/
branchWithService/category/product/appointment/enquiry/article/teamMember`. Time: `$this->freezeMonday()`,
`$this->travelTo(Date::parse(...))`. Files: `$this->fakeImage()`, `$this->fakeFile()`. HTTP fakes: `Http::fake([...])`.
Replace a service: `App\Core\Container::set(PaystackClient::class, $fake)`.

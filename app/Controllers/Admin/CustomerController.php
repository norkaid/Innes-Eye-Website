<?php

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Core\DB;
use App\Models\User;
use App\Services\AuditLogger;

/** Registered customer accounts only. No clinical records are held. */
class CustomerController
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): string
    {
        $q = mb_substr($request->string('q'), 0, 100);
        $customers = User::query()->customers()->search($q ?: null)->latest()->paginate(20);
        // Number of appointment requests per customer on this page.
        $ids = array_map(fn (User $c) => $c->id, $customers->items);
        $counts = $ids ? DB::table('appointments')->whereIn('user_id', $ids)->groupBy('user_id')->selectRaw('`user_id`, COUNT(*) AS `total`')->get() : [];
        $byUser = [];
        foreach ($counts as $row) {
            $byUser[(int) $row->user_id] = (int) $row->total;
        }
        foreach ($customers->items as $c) {
            $c->setRelation('appointments_count', $byUser[$c->id] ?? 0);
        }

        return view('admin/customers/index', ['customers' => $customers, 'q' => $q]);
    }

    public function show(Request $request, string $customer): string
    {
        $customer = $this->findCustomer($customer);
        $appointments = $customer->appointments()->latest()->limit(50)->get();
        $enquiries = can('enquiries.view') ? $customer->enquiries()->latest()->limit(20)->get() : [];

        return view('admin/customers/show', ['customer' => $customer, 'appointments' => $appointments, 'enquiries' => $enquiries]);
    }

    public function edit(Request $request, string $customer): string
    {
        return view('admin/customers/edit', ['customer' => $this->findCustomer($customer)]);
    }

    public function update(Request $request, string $customer): Response
    {
        $customer = $this->findCustomer($customer);
        $data = validate($request, [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$customer->id],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
        ]);
        $customer->fill($data);
        $changed = array_keys($customer->getDirty());
        $customer->save();
        if ($changed) {
            $changed[] = 'updated_at';
        }
        $this->audit->log('customer.updated', $customer, ['fields' => $changed]);

        return redirect_route('admin.customers.show', $customer->id)->with('success', 'Customer details updated.');
    }

    public function toggle(Request $request, string $customer): Response
    {
        $customer = $this->findCustomer($customer);
        $customer->is_active = ! $customer->is_active;
        $customer->save();
        $this->audit->log($customer->is_active ? 'customer.activated' : 'customer.deactivated', $customer);

        return back()->with('success', $customer->is_active ? 'Account reactivated.' : 'Account deactivated. The customer can no longer sign in.');
    }

    /** Laravel's route model binding: 404 when missing or not a customer account. */
    private function findCustomer(string $id): User
    {
        $user = User::find((int) $id);
        abort_unless($user !== null && $user->isCustomer(), 404);

        return $user;
    }
}

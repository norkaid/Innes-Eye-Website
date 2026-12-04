<?php

namespace App\Controllers\Admin;

use App\Core\QueryBuilder;
use App\Core\Request;
use App\Core\Response;
use App\Enums\EnquiryStatus;
use App\Models\Enquiry;
use App\Models\User;
use App\Services\EnquiryService;

class EnquiryController
{
    public function __construct(private EnquiryService $service) {}

    public function index(Request $request): string
    {
        $filters = validate($request, [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'enum:'.EnquiryStatus::class],
            'assigned' => ['nullable', 'string', 'max:20'],
        ]);
        $userId = auth_user()->id;

        $enquiries = Enquiry::query()
            ->search($filters['q'] ?? null)
            ->when($filters['status'] ?? null, fn (QueryBuilder $q, $s) => $q->where('status', $s))
            ->when(($filters['assigned'] ?? null) === 'me', fn (QueryBuilder $q) => $q->where('assigned_to', $userId))
            ->when(($filters['assigned'] ?? null) === 'none', fn (QueryBuilder $q) => $q->whereNull('assigned_to'))
            ->latest()->orderByDesc('id')->paginate(20);

        return view('admin/enquiries/index', compact('enquiries', 'filters'));
    }

    public function show(Request $request, string $enquiry): string
    {
        $enquiry = Enquiry::findOrFail($enquiry);

        return view('admin/enquiries/show', [
            'enquiry' => $enquiry,
            'staff' => $this->assignableStaff(),
        ]);
    }

    public function update(Request $request, string $enquiry): Response
    {
        $enquiry = Enquiry::findOrFail($enquiry);
        $data = validate($request, [
            'status' => ['required', 'enum:'.EnquiryStatus::class],
            'assigned_to' => ['nullable', 'integer', 'in:'.implode(',', array_keys($this->assignableStaff()))],
        ]);
        $this->service->update($enquiry, $data);

        return back()->with('success', 'Enquiry updated.');
    }

    public function note(Request $request, string $enquiry): Response
    {
        $enquiry = Enquiry::findOrFail($enquiry);
        $data = validate($request, ['note' => ['required', 'string', 'max:3000']]);
        $this->service->addNote($enquiry, $data['note'], auth_user());

        return back()->with('success', 'Internal note added.');
    }

    /** Active staff who may manage enquiries. @return array<int,string> id => name */
    private function assignableStaff(): array
    {
        $out = [];
        foreach (User::query()->staff()->where('is_active', 1)->orderBy('first_name')->get() as $u) {
            if ($u->hasPermission('enquiries.manage')) {
                $out[(int) $u->id] = $u->name;
            }
        }

        return $out;
    }
}

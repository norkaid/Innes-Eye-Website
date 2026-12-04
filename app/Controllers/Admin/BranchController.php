<?php

namespace App\Controllers\Admin;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Core\Validator;
use App\Models\Branch;
use App\Models\BranchOpeningHour;
use App\Models\Service;
use App\Services\AuditLogger;
use App\Services\ImageUploader;

class BranchController
{
    public function __construct(private AuditLogger $audit, private ImageUploader $images) {}

    public function index(Request $request): string
    {
        $archived = $request->boolean('archived');
        $branches = Branch::query()->when($archived, fn ($q) => $q->onlyTrashed())->ordered()->get();
        $serviceCounts = [];
        foreach (DB::select('SELECT branch_id, COUNT(*) AS total FROM branch_service GROUP BY branch_id') as $row) {
            $serviceCounts[(int) $row->branch_id] = (int) $row->total;
        }

        return view('admin/branches/index', ['branches' => $branches, 'archived' => $archived, 'serviceCounts' => $serviceCounts]);
    }

    public function create(): string
    {
        return view('admin/branches/form', ['branch' => new Branch(['is_active' => true]), 'services' => Service::query()->ordered()->get(), 'selected' => [], 'hours' => []]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validated($request);
        $branch = DB::transaction(function () use ($data, $request) {
            $branch = new Branch($data);
            $branch->image_path = $this->images->fromRequest($request, null, 'branches');
            $branch->save();
            $this->syncRelations($branch, $data);

            return $branch;
        });
        $this->audit->log('branch.created', $branch, ['name' => $branch->name]);

        return redirect_route('admin.branches.index')->with('success', "Branch \"{$branch->name}\" created.");
    }

    public function edit(Request $request, string $branch): string
    {
        $branch = Branch::findOrFail($branch);
        $hours = [];
        foreach ($branch->openingHours as $h) {
            $hours[$h->day_of_week] = $h;
        }

        return view('admin/branches/form', [
            'branch' => $branch,
            'services' => Service::query()->ordered()->get(),
            'selected' => $branch->serviceIds(),
            'hours' => $hours,
        ]);
    }

    public function update(Request $request, string $branch): Response
    {
        $branch = Branch::findOrFail($branch);
        $data = $this->validated($request, $branch);
        DB::transaction(function () use ($branch, $data, $request) {
            $branch->fill($data);
            $branch->image_path = $this->images->fromRequest($request, $branch->image_path, 'branches');
            $branch->save();
            $this->syncRelations($branch, $data);
        });
        $this->audit->log('branch.updated', $branch, ['name' => $branch->name]);

        return redirect_route('admin.branches.index')->with('success', "Branch \"{$branch->name}\" saved.");
    }

    public function destroy(Request $request, string $branch): Response
    {
        $branch = Branch::findOrFail($branch);
        $branch->is_active = false;
        $branch->save();
        $branch->delete();
        $this->audit->log('branch.archived', $branch, ['name' => $branch->name]);

        return redirect_route('admin.branches.index')->with('success', "Branch \"{$branch->name}\" archived. It no longer appears on the website.");
    }

    public function restore(Request $request, string $branch): Response
    {
        $branch = Branch::query()->withTrashed()->findOrFail($branch);
        $branch->restore();
        $this->audit->log('branch.restored', $branch);

        return redirect_route('admin.branches.index')->with('success', "Branch \"{$branch->name}\" restored (inactive).");
    }

    private function syncRelations(Branch $branch, array $data): void
    {
        $branch->syncServices($data['services'] ?? []);
        foreach (Branch::DAYS as $day => $name) {
            $h = is_array($data['hours'][$day] ?? null) ? $data['hours'][$day] : [];
            $closed = ! empty($h['is_closed']) || empty($h['opens_at']) || empty($h['closes_at']);
            $values = [
                'is_closed' => $closed,
                'opens_at' => $closed ? null : $h['opens_at'],
                'closes_at' => $closed ? null : $h['closes_at'],
            ];
            $existing = BranchOpeningHour::query()->where('branch_id', $branch->id)->where('day_of_week', $day)->first();
            if ($existing) {
                $existing->forceFill($values)->save();
            } else {
                BranchOpeningHour::create(['branch_id' => $branch->id, 'day_of_week' => $day] + $values, true);
            }
        }
        $branch->unsetRelations();
    }

    private function validated(Request $request, ?Branch $branch = null): array
    {
        $validator = Validator::make(array_replace_recursive($request->all(), $request->files), [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:170', 'alpha_dash', 'unique:branches,slug,'.($branch?->id ?? 'NULL')],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'region' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'map_url' => ['nullable', 'url', 'max:500', fn ($value, $fail) => str_starts_with(strtolower((string) $value), 'https://') || $fail('The :attribute must start with https://.')],
            'description' => ['nullable', 'string', 'max:5000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
            'services' => ['array'],
            'services.*' => ['integer', 'exists:services,id'],
            'hours' => ['array'],
            'hours.*.is_closed' => ['nullable', 'boolean'],
            'hours.*.opens_at' => ['nullable', 'date_format:H:i'],
            'hours.*.closes_at' => ['nullable', 'date_format:H:i'],
            ...ImageUploader::fieldRules(),
        ], ImageUploader::uploadMessages($request, 'image'), ['map_url' => 'map link']);

        $errors = $validator->fails() ? $validator->errors() : [];
        foreach ((array) $request->input('hours', []) as $day => $h) {
            if (! is_array($h) || ! empty($h['is_closed']) || empty($h['opens_at']) || empty($h['closes_at']) || isset($errors["hours.$day.closes_at"])) {
                continue;
            }
            if ((string) $h['closes_at'] <= (string) $h['opens_at']) {
                $errors["hours.$day.closes_at"][] = (Branch::DAYS[$day] ?? 'Day').': closing time must be after opening time.';
            }
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        $data = $validator->validated();
        unset($data['image'], $data['image_media_id'], $data['remove_image']);
        $data['is_active'] = $request->boolean('is_active');
        $data['display_order'] ??= 0;

        return $data;
    }
}

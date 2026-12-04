<?php

namespace App\Controllers\Admin;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Models\Branch;
use App\Models\Service;
use App\Services\AuditLogger;
use App\Services\ImageUploader;

class ServiceController
{
    public function __construct(private ImageUploader $images, private AuditLogger $audit) {}

    public function index(Request $request): string
    {
        $archived = $request->boolean('archived');
        $services = Service::query()->when($archived, fn ($q) => $q->onlyTrashed())->ordered()->paginate(25);
        $branchCounts = [];
        foreach (DB::select('SELECT service_id, COUNT(*) AS total FROM branch_service GROUP BY service_id') as $row) {
            $branchCounts[(int) $row->service_id] = (int) $row->total;
        }

        return view('admin/services/index', ['services' => $services, 'archived' => $archived, 'branchCounts' => $branchCounts]);
    }

    public function create(): string
    {
        return view('admin/services/form', ['service' => new Service(['is_published' => false]), 'branches' => Branch::query()->ordered()->get(), 'selected' => []]);
    }

    public function store(Request $request): Response
    {
        $data = $this->validated($request);
        $service = DB::transaction(function () use ($data, $request) {
            $service = new Service($data);
            $service->image_path = $this->images->fromRequest($request, null, 'services');
            $service->save();
            $service->syncBranches($data['branches'] ?? []);

            return $service;
        });
        $this->audit->log('service.created', $service, ['name' => $service->name]);

        return redirect_route('admin.services.index')->with('success', "Service \"{$service->name}\" created.");
    }

    public function edit(Request $request, string $service): string
    {
        $service = Service::findOrFail($service);

        return view('admin/services/form', ['service' => $service, 'branches' => Branch::query()->ordered()->get(), 'selected' => $service->branchIds()]);
    }

    public function update(Request $request, string $service): Response
    {
        $service = Service::findOrFail($service);
        $data = $this->validated($request, $service);
        DB::transaction(function () use ($data, $request, $service) {
            $service->fill($data);
            $service->image_path = $this->images->fromRequest($request, $service->image_path, 'services');
            $service->save();
            $service->syncBranches($data['branches'] ?? []);
        });
        $this->audit->log('service.updated', $service, ['name' => $service->name, 'published' => $service->is_published]);

        return redirect_route('admin.services.index')->with('success', "Service \"{$service->name}\" saved.");
    }

    /** Archive (soft delete). Existing appointments keep their reference to the service. */
    public function destroy(Request $request, string $service): Response
    {
        $service = Service::findOrFail($service);
        $service->is_published = false;
        $service->save();
        $service->delete();
        $this->audit->log('service.archived', $service, ['name' => $service->name]);

        return redirect_route('admin.services.index')->with('success', "Service \"{$service->name}\" archived.");
    }

    public function restore(Request $request, string $service): Response
    {
        $service = Service::query()->withTrashed()->findOrFail($service);
        $service->restore();
        $this->audit->log('service.restored', $service);

        return redirect_route('admin.services.index')->with('success', "Service \"{$service->name}\" restored as a draft.");
    }

    private function validated(Request $request, ?Service $service = null): array
    {
        $data = validate($request, [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:170', 'alpha_dash', 'unique:services,slug,'.($service?->id ?? 'NULL')],
            'short_description' => ['required', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:10000'],
            'preparation' => ['nullable', 'string', 'max:5000'],
            'booking_fee' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_published' => ['boolean'],
            'branches' => ['array'],
            'branches.*' => ['integer', 'exists:branches,id'],
            ...ImageUploader::fieldRules(),
        ], ImageUploader::uploadMessages($request, 'image'));
        unset($data['image'], $data['image_media_id'], $data['remove_image']);
        $data['display_order'] ??= 0;
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }
}

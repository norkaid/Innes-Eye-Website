<?php

namespace App\Controllers\Public;

use App\Core\QueryBuilder;
use App\Core\Request;
use App\Models\Branch;
use App\Models\Service;

class ServiceController
{
    public function index(Request $request): string
    {
        $branches = Branch::query()->active()->ordered()->get();
        $slug = $request->string('branch');
        $branch = null;
        foreach ($branches as $b) {
            if ($slug !== '' && $b->slug === $slug) {
                $branch = $b;
            }
        }
        $q = $request->string('q');

        $services = Service::query()->published()->ordered()
            ->when($q !== '', fn (QueryBuilder $query) => $query->where(fn (QueryBuilder $w) => $w->whereLike('name', "%{$q}%")->orWhereLike('short_description', "%{$q}%")))
            ->when($branch, fn (QueryBuilder $query) => $query->whereRaw(
                'EXISTS (SELECT 1 FROM branch_service bs WHERE bs.service_id = services.id AND bs.branch_id = ?)',
                [$branch->id]
            ))
            ->paginate(12);

        return view('public/services/index', compact('services', 'branches', 'branch', 'q'));
    }

    public function show(Request $request, string $slug): string
    {
        $service = Service::query()->published()->where('slug', $slug)->firstOrFail();
        $service->setRelation('branches', $service->branches()->active()->ordered()->get());
        $related = Service::query()->published()->ordered()->where('id', '!=', $service->id)->limit(3)->get();

        return view('public/services/show', compact('service', 'related'));
    }
}

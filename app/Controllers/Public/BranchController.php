<?php

namespace App\Controllers\Public;

use App\Core\Request;
use App\Models\Branch;

class BranchController
{
    public function index(Request $request): string
    {
        return view('public/branches/index', [
            'branches' => Branch::query()->active()->ordered()->get(),
        ]);
    }

    public function show(Request $request, string $slug): string
    {
        $branch = Branch::query()->active()->where('slug', $slug)->firstOrFail();
        $branch->setRelation('services', $branch->services()->published()->ordered()->get());

        return view('public/branches/show', compact('branch'));
    }
}

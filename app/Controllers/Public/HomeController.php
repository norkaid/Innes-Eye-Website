<?php

namespace App\Controllers\Public;

use App\Core\Request;
use App\Models\Branch;
use App\Models\HealthArticle;
use App\Models\Product;
use App\Models\Service;
use App\Services\ShopService;

class HomeController
{
    public function __invoke(Request $request): string
    {
        return view('public/home', [
            'services' => Service::query()->published()->ordered()->limit(6)->get(),
            'products' => Product::query()->published()->latest()->limit(4)->get(),
            'branches' => Branch::query()->active()->ordered()->limit(8)->get(),
            'branchCount' => Branch::query()->active()->count(),
            'charges' => app(ShopService::class)->appointmentCharges(null),
            'depositsOn' => app(ShopService::class)->appointmentPaymentsEnabled(),
            'articles' => HealthArticle::query()->published()->latest('published_at')->limit(3)->get(),
        ]);
    }
}

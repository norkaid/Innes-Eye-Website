<?php

namespace App\Controllers\Public;

use App\Core\Request;
use App\Core\Response;
use App\Models\Branch;
use App\Models\HealthArticle;
use App\Models\Product;
use App\Models\Service;

class SitemapController
{
    private const CACHE_SECONDS = 3600;

    public function __invoke(Request $request): Response
    {
        // Cached for an hour like the original (not while testing, so tests see fresh content).
        $cacheFile = BASE_PATH.'/storage/cache/sitemap.xml';
        $useCache = config('app.env') !== 'testing';
        if ($useCache && is_file($cacheFile) && filemtime($cacheFile) > time() - self::CACHE_SECONDS) {
            $xml = (string) file_get_contents($cacheFile);
        } else {
            $xml = $this->build();
            if ($useCache && is_dir(dirname($cacheFile)) && is_writable(dirname($cacheFile))) {
                @file_put_contents($cacheFile, $xml, LOCK_EX);
            }
        }

        return new Response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    private function build(): string
    {
        $router = \App\Core\App::router();
        $urls = [];
        foreach (['home', 'about', 'services.index', 'products.index', 'branches.index', 'articles.index', 'contact', 'appointments.create'] as $name) {
            if ($router->has($name)) {
                $urls[] = ['loc' => route($name), 'lastmod' => null];
            }
        }
        foreach (Service::query()->published()->get() as $s) {
            $urls[] = ['loc' => route('services.show', $s->slug), 'lastmod' => $s->updated_at];
        }
        foreach (Product::query()->published()->get() as $p) {
            $urls[] = ['loc' => route('products.show', $p->slug), 'lastmod' => $p->updated_at];
        }
        foreach (Branch::query()->active()->get() as $b) {
            $urls[] = ['loc' => route('branches.show', $b->slug), 'lastmod' => $b->updated_at];
        }
        foreach (HealthArticle::query()->published()->get() as $a) {
            $urls[] = ['loc' => route('articles.show', $a->slug), 'lastmod' => $a->updated_at];
        }

        return view('public/sitemap', ['urls' => $urls]);
    }

    public function robots(Request $request): Response
    {
        $lines = ['User-agent: *'];
        foreach (['/admin', '/account', '/login', '/register', '/forgot-password', '/reset-password', '/appointments/received'] as $path) {
            $lines[] = 'Disallow: '.$path;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return new Response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain']);
    }
}

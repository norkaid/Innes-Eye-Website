<?php

namespace App\Services;

use App\Core\Date;
use App\Core\DB;
use App\Core\Str;
use App\Enums\ArticleStatus;
use App\Enums\ProductAvailability;
use RuntimeException;

/**
 * Moves website content from one installation to another (e.g. from a PC to the live
 * server) as a single gzip-compressed JSON file.
 *
 * Exported: business settings and logo, media library images, branches with opening
 * hours and services, services, product categories, products, article categories,
 * health articles and team profiles.
 * Never exported: user accounts, appointments, enquiries, notes, activity logs.
 *
 * Import adds new items and updates existing ones with the same web address (slug);
 * nothing is deleted.
 */
class ContentTransfer
{
    public const FORMAT = 'innes-content';

    public const VERSION = 1;

    private const DEMO_MARKERS = ['DEMO DATA', 'DEMO ADDRESS', '(Demo)'];

    private const MEDIA_PATH = '#^media/[a-z]+/[A-Za-z0-9]{10,80}\.(jpg|png|webp)$#';

    private const MEDIA_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    private const COLUMNS = [
        'branches' => ['name', 'slug', 'address', 'city', 'region', 'phone', 'email', 'map_url', 'description', 'image_path', 'is_active', 'display_order'],
        'services' => ['name', 'slug', 'short_description', 'description', 'preparation', 'booking_fee', 'image_path', 'is_published', 'display_order'],
        'product_categories' => ['name', 'slug', 'description', 'is_active', 'display_order'],
        'products' => ['name', 'slug', 'brand', 'short_description', 'description', 'image_path', 'price', 'availability_status', 'is_published', 'is_purchasable', 'stock_quantity'],
        'article_categories' => ['name', 'slug'],
        'health_articles' => ['title', 'slug', 'excerpt', 'body', 'featured_image_path', 'author_display_name', 'status', 'published_at'],
        'team_members' => ['name', 'slug', 'job_title', 'qualifications', 'bio', 'image_path', 'is_published', 'display_order'],
    ];

    /** Settings that are copied besides the business details, booking rules and shop settings (website images). */
    private const SETTING_KEYS = ['logo_path', 'hero_image_path', 'about_image_path'];

    private const BOOLEANS = ['is_active', 'is_published', 'is_closed', 'is_purchasable'];

    private const SOFT_DELETES = ['branches', 'services', 'products', 'health_articles'];

    /** Export-file section names whose database table has a different name. */
    private const TABLES = ['products' => 'innes_products'];

    public function __construct(private Settings $settings) {}

    private static function tableFor(string $section): string
    {
        return self::TABLES[$section] ?? $section;
    }

    /**
     * Collects all website content.
     *
     * @return array<string, mixed>
     */
    public function export(bool $includeDemo = false): array
    {
        $keep = fn (object $row) => $includeDemo || ! $this->isDemo($row);

        $services = array_values(array_filter($this->liveRows('services'), $keep));
        $branches = array_values(array_filter($this->liveRows('branches'), $keep));
        $products = array_values(array_filter($this->liveRows('products'), $keep));
        $articles = array_values(array_filter($this->liveRows('health_articles'), $keep));

        // Categories are kept when used by an exported item, even if they look like demo data.
        $productCategoryIds = array_map(fn ($p) => (int) $p->product_category_id, $products);
        $productCategories = array_values(array_filter(DB::table('product_categories')->orderBy('id')->get(),
            fn ($c) => $keep($c) || in_array((int) $c->id, $productCategoryIds, true)));
        $articleCategoryIds = array_map('intval', array_filter(array_map(fn ($a) => $a->article_category_id, $articles)));
        $articleCategories = array_values(array_filter(DB::table('article_categories')->orderBy('id')->get(),
            fn ($c) => $keep($c) || in_array((int) $c->id, $articleCategoryIds, true)));

        $serviceSlugs = array_column(array_map(fn ($s) => (array) $s, $services), 'slug', 'id');
        $productCategorySlugs = array_column(array_map(fn ($c) => (array) $c, $productCategories), 'slug', 'id');
        $articleCategorySlugs = array_column(array_map(fn ($c) => (array) $c, $articleCategories), 'slug', 'id');

        $hours = [];
        foreach (DB::table('branch_opening_hours')->orderBy('day_of_week')->get() as $h) {
            $hours[$h->branch_id][] = $h;
        }
        $links = [];
        foreach (DB::table('branch_service')->get() as $l) {
            $links[$l->branch_id][] = $l;
        }

        $media = [];
        $rows = DB::select('SELECT m.folder, m.path, m.original_name, m.alt_text, m.mime_type, m.width, m.height, c.data
            FROM media m JOIN media_contents c ON c.media_id = m.id ORDER BY m.id');
        foreach ($rows as $m) {
            $media[] = [
                'folder' => $m->folder, 'path' => $m->path, 'original_name' => $m->original_name, 'alt_text' => $m->alt_text,
                'mime_type' => $m->mime_type, 'width' => $m->width === null ? null : (int) $m->width, 'height' => $m->height === null ? null : (int) $m->height,
                'data' => base64_encode((string) MediaStore::bytes($m->data)),
            ];
        }

        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'exported_at' => Date::now()->format(DATE_ATOM),
            'includes_demo' => $includeDemo,
            'settings' => DB::table('business_settings')->whereIn('key', $this->settingKeys())->pluck('value', 'key'),
            'media' => $media,
            'services' => array_map(fn ($s) => $this->row($s, 'services'), $services),
            'branches' => array_map(fn ($b) => $this->row($b, 'branches') + [
                'opening_hours' => array_map(fn ($h) => [
                    'day_of_week' => (int) $h->day_of_week,
                    'opens_at' => $this->time($h->opens_at),
                    'closes_at' => $this->time($h->closes_at),
                    'is_closed' => (bool) $h->is_closed,
                ], $hours[$b->id] ?? []),
                'services' => array_values(array_filter(array_map(fn ($l) => $serviceSlugs[$l->service_id] ?? null, $links[$b->id] ?? []))),
            ], $branches),
            'product_categories' => array_map(fn ($c) => $this->row($c, 'product_categories'), $productCategories),
            'products' => array_map(fn ($p) => $this->row($p, 'products') + [
                'category' => $productCategorySlugs[$p->product_category_id] ?? null,
            ], $products),
            'article_categories' => array_map(fn ($c) => $this->row($c, 'article_categories'), $articleCategories),
            'health_articles' => array_map(fn ($a) => $this->row($a, 'health_articles') + [
                'category' => $a->article_category_id ? ($articleCategorySlugs[$a->article_category_id] ?? null) : null,
            ], $articles),
            'team_members' => array_map(fn ($t) => $this->row($t, 'team_members'),
                DB::table('team_members')->orderBy('display_order')->orderBy('id')->get()),
        ];
    }

    /** The export as a compressed file body. */
    public function exportFile(bool $includeDemo = false): string
    {
        return (string) gzencode(json_encode($this->export($includeDemo), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), 6);
    }

    /**
     * Counts of what an export would contain.
     *
     * @return array<string, array{all: int, demo: int}>
     */
    public function summary(): array
    {
        $count = function (string $table) {
            $rows = $this->liveRows($table);

            return ['all' => count($rows), 'demo' => count(array_filter($rows, fn ($r) => $this->isDemo($r)))];
        };

        return [
            'Branches' => $count('branches'),
            'Services' => $count('services'),
            'Product categories' => $count('product_categories'),
            'Products' => $count('products'),
            'Article categories' => $count('article_categories'),
            'Health articles' => $count('health_articles'),
            'Team profiles' => $count('team_members'),
            'Media library images' => ['all' => DB::table('media')->count(), 'demo' => 0],
        ];
    }

    /** Reads an export file (gzip-compressed or plain JSON). */
    public function readFile(string $contents): array
    {
        if (str_starts_with($contents, "\x1f\x8b")) {
            $contents = @gzdecode($contents);
            if ($contents === false) {
                throw new RuntimeException('The file is damaged and could not be unpacked.');
            }
        }
        $data = json_decode($contents, true);
        if (! is_array($data) || ($data['format'] ?? null) !== self::FORMAT) {
            throw new RuntimeException('This is not a content export from this website.');
        }
        if ((int) ($data['version'] ?? 0) > self::VERSION) {
            throw new RuntimeException('This export was made by a newer version of the website. Update this site first.');
        }

        return $data;
    }

    /**
     * Adds or updates content from an export. Runs in one transaction: either
     * everything is imported or nothing is.
     *
     * @return array<string, array{created: int, updated: int}>
     */
    public function import(array $data): array
    {
        $result = [];
        $tally = function (string $label, bool $created) use (&$result) {
            $result[$label] ??= ['created' => 0, 'updated' => 0];
            $result[$label][$created ? 'created' : 'updated']++;
        };

        DB::transaction(function () use ($data, $tally) {
            foreach ($this->list($data, 'media') as $item) {
                $this->importMedia($item, $tally);
            }

            $serviceIds = [];
            foreach ($this->list($data, 'services') as $item) {
                [$id, $created] = $this->upsert('services', $item);
                $serviceIds[Str::slug((string) $item['slug'])] = $id;
                $tally('Services', $created);
            }

            foreach ($this->list($data, 'branches') as $item) {
                [$id, $created] = $this->upsert('branches', $item);
                $tally('Branches', $created);
                foreach ((array) ($item['opening_hours'] ?? []) as $h) {
                    if (! is_array($h)) {
                        continue;
                    }
                    $day = (int) ($h['day_of_week'] ?? 0);
                    if ($day < 1 || $day > 7) {
                        continue;
                    }
                    $this->updateOrInsert('branch_opening_hours', ['branch_id' => $id, 'day_of_week' => $day], [
                        'opens_at' => $this->time($h['opens_at'] ?? null),
                        'closes_at' => $this->time($h['closes_at'] ?? null),
                        'is_closed' => (bool) ($h['is_closed'] ?? false),
                    ]);
                }
                $linked = [];
                foreach ((array) ($item['services'] ?? []) as $slug) {
                    if (! is_scalar($slug)) {
                        continue;
                    }
                    $serviceId = $serviceIds[(string) $slug] ?? DB::table('services')->where('slug', (string) $slug)->value('id');
                    if ($serviceId) {
                        $linked[(int) $serviceId] = true;
                    }
                }
                foreach (array_keys($linked) as $serviceId) {
                    $this->updateOrInsert('branch_service', ['branch_id' => $id, 'service_id' => $serviceId], []);
                }
            }

            foreach ($this->list($data, 'product_categories') as $item) {
                $tally('Product categories', $this->upsert('product_categories', $item)[1]);
            }
            foreach ($this->list($data, 'products') as $item) {
                $categoryId = DB::table('product_categories')->where('slug', (string) ($item['category'] ?? ''))->value('id');
                if (! $categoryId) {
                    throw new RuntimeException('Product "'.Str::limit((string) ($item['name'] ?? ''), 60).'" has no category in the file.');
                }
                $tally('Products', $this->upsert('products', $item, ['product_category_id' => (int) $categoryId])[1]);
            }

            foreach ($this->list($data, 'article_categories') as $item) {
                $tally('Article categories', $this->upsert('article_categories', $item)[1]);
            }
            foreach ($this->list($data, 'health_articles') as $item) {
                $categoryId = isset($item['category']) && is_scalar($item['category'])
                    ? DB::table('article_categories')->where('slug', (string) $item['category'])->value('id') : null;
                $tally('Health articles', $this->upsert('health_articles', $item, ['article_category_id' => $categoryId ? (int) $categoryId : null])[1]);
            }

            foreach ($this->list($data, 'team_members') as $item) {
                $tally('Team profiles', $this->upsert('team_members', $item)[1]);
            }

            $settings = array_intersect_key(is_array($data['settings'] ?? null) ? $data['settings'] : [], array_flip($this->settingKeys()));
            $settings = array_map(fn ($v) => is_scalar($v) || $v === null ? $v : null, $settings);
            foreach (self::SETTING_KEYS as $imageKey) {
                if (array_key_exists($imageKey, $settings)) {
                    $settings[$imageKey] = $this->imagePath($settings[$imageKey]);
                }
            }
            if ($settings) {
                $this->settings->put($settings);
                $tally('Settings', false);
            }
        });

        $this->settings->flush();

        return $result;
    }

    /** @return list<string> */
    private function settingKeys(): array
    {
        return [...Settings::GENERAL_KEYS, ...Settings::SYSTEM_KEYS, ...Settings::SHOP_KEYS, ...self::SETTING_KEYS];
    }

    /** @return list<object> rows that are not archived */
    private function liveRows(string $table): array
    {
        $q = DB::table(self::tableFor($table))->orderBy('id');
        if (in_array($table, self::SOFT_DELETES, true)) {
            $q->whereNull('deleted_at');
        }

        return $q->get();
    }

    /** @return list<array<string, mixed>> */
    private function list(array $data, string $key): array
    {
        $items = $data[$key] ?? [];
        if (! is_array($items)) {
            throw new RuntimeException("The section \"{$key}\" in the file is not valid.");
        }

        return array_values(array_filter($items, 'is_array'));
    }

    private function importMedia(array $item, \Closure $tally): void
    {
        $path = is_string($item['path'] ?? null) ? $item['path'] : '';
        $mime = is_string($item['mime_type'] ?? null) ? $item['mime_type'] : '';
        $folder = is_string($item['folder'] ?? null) ? $item['folder'] : '';
        if (! preg_match(self::MEDIA_PATH, $path) || ! isset(self::MEDIA_TYPES[$mime]) || ! array_key_exists($folder, config('innes.media_folders'))) {
            throw new RuntimeException('An image in the file has an invalid name or type.');
        }
        $bytes = base64_decode(is_string($item['data'] ?? null) ? $item['data'] : '', true);
        $size = $bytes === false || $bytes === '' ? false : @getimagesizefromstring($bytes);
        if (! $size || ($size['mime'] ?? null) !== $mime) {
            $name = is_scalar($item['original_name'] ?? null) ? (string) $item['original_name'] : $path;
            throw new RuntimeException('An image in the file ('.Str::limit($name, 60).') is damaged or is not a picture.');
        }

        $now = Date::now();
        $values = [
            'folder' => $folder,
            'original_name' => mb_substr(is_scalar($item['original_name'] ?? null) ? (string) $item['original_name'] : basename($path), 0, 250),
            'alt_text' => isset($item['alt_text']) && is_scalar($item['alt_text']) ? mb_substr((string) $item['alt_text'], 0, 250) : null,
            'mime_type' => $mime,
            'size_bytes' => strlen($bytes),
            'width' => $size[0],
            'height' => $size[1],
            'updated_at' => $now,
        ];
        $existing = DB::table('media')->where('path', $path)->value('id');
        if ($existing) {
            DB::table('media')->where('id', $existing)->update($values);
            DB::table('media_contents')->where('media_id', $existing)->delete();
            $id = (int) $existing;
        } else {
            $id = DB::table('media')->insertGetId($values + ['path' => $path, 'created_at' => $now]);
        }
        MediaStore::put($id, $bytes);
        $tally('Media library images', ! $existing);
    }

    /**
     * Inserts or updates a row identified by its slug.
     *
     * @return array{0: int, 1: bool} [id, created]
     */
    private function upsert(string $table, array $item, array $extra = []): array
    {
        $slug = Str::slug(is_scalar($item['slug'] ?? null) ? (string) $item['slug'] : '');
        if ($slug === '') {
            throw new RuntimeException("An item in \"{$table}\" has no web address (slug).");
        }

        $values = $extra;
        foreach (self::COLUMNS[$table] as $column) {
            if ($column === 'slug') {
                continue;
            }
            $value = $item[$column] ?? null;
            $values[$column] = match (true) {
                in_array($column, self::BOOLEANS, true) => (bool) $value,
                $column === 'display_order' => max(0, (int) (is_numeric($value) ? $value : 0)),
                in_array($column, ['price', 'booking_fee'], true) => is_numeric($value) && (float) $value >= 0 ? round((float) $value, 2) : null,
                $column === 'stock_quantity' => is_numeric($value) && (int) $value >= 0 ? (int) $value : null,
                $column === 'availability_status' => ProductAvailability::tryFrom(is_scalar($value) ? (string) $value : '')?->value ?? ProductAvailability::Enquire->value,
                $column === 'status' => ArticleStatus::tryFrom(is_scalar($value) ? (string) $value : '')?->value ?? ArticleStatus::Draft->value,
                $column === 'published_at' => is_string($value) && ($d = Date::tryParse($value)) ? $d->format('Y-m-d H:i:s') : null,
                str_ends_with($column, 'image_path') => $this->imagePath($value),
                is_scalar($value) => (string) $value,
                default => null,
            };
        }
        foreach (['name', 'title', 'body'] as $required) {
            if (array_key_exists($required, $values) && blank($values[$required])) {
                throw new RuntimeException("The item \"{$slug}\" in \"{$table}\" is missing its {$required}.");
            }
        }
        $values['updated_at'] = Date::now();
        if (in_array($table, self::SOFT_DELETES, true)) {
            $values['deleted_at'] = null;
        }

        $existing = DB::table(self::tableFor($table))->where('slug', $slug)->value('id');
        if ($existing) {
            DB::table(self::tableFor($table))->where('id', $existing)->update($values);

            return [(int) $existing, false];
        }

        return [DB::table(self::tableFor($table))->insertGetId($values + ['slug' => $slug, 'created_at' => Date::now()]), true];
    }

    private function updateOrInsert(string $table, array $match, array $values): void
    {
        $now = Date::now();
        if (DB::table($table)->where($match)->exists()) {
            DB::table($table)->where($match)->update($values + ['updated_at' => $now]);
        } else {
            DB::table($table)->insert($match + $values + ['created_at' => $now, 'updated_at' => $now]);
        }
    }

    /** Only images from the media library or the bundled placeholders may be referenced. */
    private function imagePath(mixed $value): ?string
    {
        $value = is_string($value) ? $value : '';
        if (preg_match(self::MEDIA_PATH, $value) || preg_match('#^images/[A-Za-z0-9._-]+$#', $value)) {
            return $value;
        }

        return null;
    }

    private function row(object $row, string $table): array
    {
        $out = [];
        foreach (self::COLUMNS[$table] as $column) {
            $value = $row->{$column} ?? null;
            $out[$column] = match (true) {
                in_array($column, self::BOOLEANS, true) => (bool) $value,
                $column === 'display_order' => (int) $value,
                in_array($column, ['price', 'booking_fee'], true) => $value === null ? null : (string) $value,
                $column === 'stock_quantity' => $value === null ? null : (int) $value,
                default => $value,
            };
        }

        return $out;
    }

    private function time(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^(\d{2}):(\d{2})/', $value, $m) ? "{$m[1]}:{$m[2]}:00" : null;
    }

    private function isDemo(object $row): bool
    {
        foreach ((array) $row as $key => $value) {
            if (in_array($key, ['id', 'created_at', 'updated_at'], true) || ! is_string($value)) {
                continue;
            }
            foreach (self::DEMO_MARKERS as $marker) {
                if (str_contains($value, $marker)) {
                    return true;
                }
            }
        }

        return false;
    }
}

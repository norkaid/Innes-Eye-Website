<?php

namespace App\Models;

use App\Core\DB;
use App\Core\Model;
use App\Core\QueryBuilder;
use App\Services\ImageUploader;

/** A media library image. The bytes live in media_contents. */
class Media extends Model
{
    protected static string $table = 'media';

    protected static array $fillable = ['folder', 'path', 'original_name', 'alt_text', 'mime_type', 'size_bytes', 'width', 'height', 'uploaded_by'];

    protected static array $casts = ['size_bytes' => 'int', 'width' => 'int', 'height' => 'int', 'uploaded_by' => 'int', 'created_at' => 'datetime', 'updated_at' => 'datetime'];

    public function uploader(): ?User
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** The image bytes. */
    public function data(): ?string
    {
        $value = DB::scalar('SELECT data FROM media_contents WHERE media_id = ?', [$this->id]);

        return $value === null ? null : (string) $value;
    }

    public function url(): string
    {
        return (string) ImageUploader::url($this->path);
    }

    public function folderLabel(): string
    {
        return config("innes.media_folders.{$this->folder}", ucfirst((string) $this->folder));
    }

    public function humanSize(): string
    {
        return $this->size_bytes >= 1048576
            ? round($this->size_bytes / 1048576, 1).' MB'
            : max(1, round($this->size_bytes / 1024)).' KB';
    }

    public static function scopeSearch(QueryBuilder $query, ?string $term): QueryBuilder
    {
        return $term ? $query->where(fn (QueryBuilder $q) => $q->whereLike('original_name', "%{$term}%")->orWhereLike('alt_text', "%{$term}%")) : $query;
    }

    /**
     * Where this file is currently used on the website.
     *
     * @return list<string>
     */
    public function usages(): array
    {
        $uses = [];
        foreach (Product::query()->withTrashed()->where('image_path', $this->path)->pluck('name') as $name) {
            $uses[] = "Product: {$name}";
        }
        foreach (Service::query()->withTrashed()->where('image_path', $this->path)->pluck('name') as $name) {
            $uses[] = "Service: {$name}";
        }
        foreach (HealthArticle::query()->withTrashed()->where('featured_image_path', $this->path)->pluck('title') as $title) {
            $uses[] = "Article: {$title}";
        }
        foreach (Branch::query()->withTrashed()->where('image_path', $this->path)->pluck('name') as $name) {
            $uses[] = "Branch: {$name}";
        }
        foreach (TeamMember::query()->where('image_path', $this->path)->pluck('name') as $name) {
            $uses[] = "Team profile: {$name}";
        }
        $settingLabels = ['logo_path' => 'Website logo', 'hero_image_path' => 'Home page main picture', 'about_image_path' => 'About page picture'];
        foreach (BusinessSetting::query()->whereIn('key', array_keys($settingLabels))->where('value', $this->path)->pluck('key') as $key) {
            $uses[] = $settingLabels[$key];
        }

        return $uses;
    }
}

<?php

namespace App\Controllers\Admin;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;
use App\Models\Media;
use App\Services\AuditLogger;
use App\Services\ImageUploader;

/**
 * Media library: the logo, glasses photos and other website images, sorted into folders.
 */
class MediaController
{
    public function __construct(private ImageUploader $images, private AuditLogger $audit) {}

    public function index(Request $request): string
    {
        $folders = config('innes.media_folders');
        $folder = array_key_exists($request->string('folder'), $folders) ? $request->string('folder') : null;
        $q = mb_substr($request->string('q'), 0, 100);
        $counts = [];
        foreach (DB::select('SELECT folder, COUNT(*) AS total FROM media GROUP BY folder') as $row) {
            $counts[$row->folder] = (int) $row->total;
        }

        return view('admin/media/index', [
            'media' => Media::query()->when($folder, fn ($query) => $query->where('folder', $folder))
                ->search($q ?: null)->latest()->orderByDesc('id')->paginate(36),
            'folders' => $folders,
            'counts' => $counts,
            'folder' => $folder,
            'q' => $q,
        ]);
    }

    public function store(Request $request): Response
    {
        $data = validate($request, [
            'folder' => ['required', 'in:'.implode(',', array_keys(config('innes.media_folders')))],
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => array_values(array_filter(ImageUploader::rules(), fn ($rule) => $rule !== 'nullable')),
            'alt_text' => ['nullable', 'string', 'max:255'],
        ], ImageUploader::uploadMessages($request, 'files'), ['files.*' => 'image']);

        $files = $request->file('files');
        foreach ($files as $file) {
            $media = $this->images->storeMedia($file, $data['folder'], $data['alt_text'] ?? null);
            $this->audit->log('media.uploaded', $media, ['folder' => $media->folder, 'file' => $media->original_name]);
        }
        $count = count($files);

        return redirect_route('admin.media.index', ['folder' => $data['folder']])
            ->with('success', $count === 1 ? 'Image uploaded.' : "{$count} images uploaded.");
    }

    public function edit(Request $request, string $medium): string
    {
        $medium = Media::findOrFail($medium);

        return view('admin/media/edit', ['item' => $medium, 'usages' => $medium->usages(), 'folders' => config('innes.media_folders')]);
    }

    public function update(Request $request, string $medium): Response
    {
        $medium = Media::findOrFail($medium);
        $data = validate($request, [
            'original_name' => ['required', 'string', 'max:255'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'folder' => ['required', 'in:'.implode(',', array_keys(config('innes.media_folders')))],
        ]);
        // The folder is a label for sorting; the file itself stays where it is so links keep working.
        $medium->update($data);
        $this->audit->log('media.updated', $medium, ['folder' => $medium->folder]);

        return redirect_route('admin.media.index', ['folder' => $medium->folder])->with('success', 'Image details saved.');
    }

    public function destroy(Request $request, string $medium): Response
    {
        $medium = Media::findOrFail($medium);
        $usages = $medium->usages();
        if ($usages) {
            return back()->with('error', 'This image is still used ('.implode('; ', $usages).'). Choose another image there first.');
        }
        $this->audit->log('media.deleted', $medium, ['file' => $medium->original_name]);
        $medium->delete(); // the stored image is removed with it (cascade)

        return redirect_route('admin.media.index', ['folder' => $medium->folder])->with('success', 'Image deleted.');
    }
}

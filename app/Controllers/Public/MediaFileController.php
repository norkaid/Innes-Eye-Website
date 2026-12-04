<?php

namespace App\Controllers\Public;

use App\Core\Request;
use App\Core\Response;
use App\Models\Media;

/**
 * Serves media library images from the database. Paths are random and an image's
 * bytes never change, so browsers may cache them for a year.
 */
class MediaFileController
{
    private const SAFE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __invoke(Request $request, string $path): Response
    {
        $media = Media::query()->where('path', 'media/'.$path)->firstOrFail();
        $etag = '"'.md5($media->path.$media->size_bytes).'"';

        $headers = [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'ETag' => $etag,
        ];
        if ($request->header('If-None-Match') === $etag) {
            return new Response('', 304, $headers);
        }

        $data = $media->data();
        abort_if($data === null, 404);
        // Anything other than a known image type is sent as a download-only binary, never rendered.
        $type = in_array($media->mime_type, self::SAFE_TYPES, true) ? $media->mime_type : 'application/octet-stream';

        return new Response($data, 200, $headers + [
            'Content-Type' => $type,
            'Content-Length' => (string) strlen($data),
            'Content-Disposition' => 'inline',
        ]);
    }
}

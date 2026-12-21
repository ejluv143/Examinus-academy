<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * A stored file sent with cache validators (ETag and Last-Modified). The browser keeps its copy but must ask first
 * ("private, no-cache"), so an unchanged file costs a 304 with no body and a replaced one is fetched again.
 * Permission checks run before this, so a person who loses access never gets the 304.
 */
class FileDownload
{
    public static function send(Request $request, string $path, string $name): Response
    {
        $disk = Storage::disk('local');
        $modified = $disk->lastModified($path);
        $etag = '"'.md5($path.'|'.$modified.'|'.$disk->size($path)).'"';

        $headers = [
            'ETag' => $etag,
            'Last-Modified' => gmdate('D, d M Y H:i:s', $modified).' GMT',
            'Cache-Control' => 'private, no-cache',
        ];

        $response = $disk->download($path, $name, $headers);
        $response->setEtag(trim($etag, '"'));
        $response->setLastModified(\DateTime::createFromFormat('U', (string) $modified));
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-cache');
        $response->isNotModified($request);

        return $response;
    }
}

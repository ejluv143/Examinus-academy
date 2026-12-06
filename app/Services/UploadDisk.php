<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * The upload disk, set to throw. The app's own disk is configured not to, so that a storage hiccup does not crash a page;
 * checks that must tell "the file is missing" from "storage could not be reached" use this copy instead.
 */
class UploadDisk
{
    public static function throwing(): Filesystem
    {
        return Storage::build(array_merge(config('filesystems.disks.local'), ['throw' => true]));
    }
}

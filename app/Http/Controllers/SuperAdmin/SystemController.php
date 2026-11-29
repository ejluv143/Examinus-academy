<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\SystemHealth;

/** Database, queue, storage and environment health. Read-only. */
class SystemController extends Controller
{
    public function __invoke(SystemHealth $health)
    {
        return view('super-admin.system', ['health' => $health->report()]);
    }
}

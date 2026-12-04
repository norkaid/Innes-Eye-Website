<?php

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Models\AuditLog;

class ActivityController
{
    public function __invoke(Request $request): string
    {
        return view('admin/activity', ['logs' => AuditLog::query()->latest('id')->paginate(40)]);
    }
}

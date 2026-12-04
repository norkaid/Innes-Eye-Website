<?php

namespace App\Controllers\Public;

use App\Core\Request;
use App\Models\TeamMember;

class PageController
{
    public function about(Request $request): string
    {
        return view('public/about', ['team' => TeamMember::query()->published()->ordered()->get()]);
    }

    public function privacy(Request $request): string
    {
        return view('public/privacy');
    }
}

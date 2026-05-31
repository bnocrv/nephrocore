<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\View\View;

trait RendersModulePlaceholder
{
    protected function renderModule(string $title, string $description): View
    {
        return view('admin.modules.placeholder', compact('title', 'description'));
    }
}

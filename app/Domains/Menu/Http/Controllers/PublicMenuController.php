<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Services\PublicMenuQueryService;
use App\Domains\Restaurant\Models\Branch;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PublicMenuController extends Controller
{
    public function __construct(private PublicMenuQueryService $menu) {}

    public function show(Branch $branch): View
    {
        if (! $branch->is_active) {
            abort(404);
        }

        return view('menu.public', [
            'branch' => $branch,
            'categories' => $this->menu->forBranch($branch, app()->getLocale()),
        ]);
    }
}

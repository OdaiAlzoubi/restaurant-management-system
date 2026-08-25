<?php

namespace App\Domains\QrSession\Http\Controllers;

use App\Domains\Menu\Services\PublicMenuQueryService;
use App\Domains\QrSession\Services\QrSessionContext;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class CustomerMenuController extends Controller
{
    public function __construct(
        private PublicMenuQueryService $menu,
        private QrSessionContext $context,
    ) {}

    public function __invoke(): View
    {
        return $this->show();
    }

    public function show(): View
    {
        $branch = $this->context->branch();

        if ($branch === null || ! $branch->is_active) {
            abort(404);
        }

        return view('menu.public', [
            'branch' => $branch,
            'categories' => $this->menu->forBranch($branch, app()->getLocale()),
        ]);
    }
}

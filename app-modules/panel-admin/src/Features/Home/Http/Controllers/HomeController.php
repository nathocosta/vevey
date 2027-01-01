<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Home\Http\Controllers;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;
use Vevey\PanelAdmin\Features\Home\Http\Requests\ShowHomeRequest;
use Vevey\PanelAdmin\Features\Home\Queries\HomeQuery;

final readonly class HomeController
{
    public function __invoke(ShowHomeRequest $request, HomeQuery $home, #[CurrentUser] User $user): Response
    {
        return Inertia::render('home/index', ['cards' => $home->cards($user)]);
    }
}

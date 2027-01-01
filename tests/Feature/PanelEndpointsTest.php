<?php

declare(strict_types=1);

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;

arch('no screen is written in Livewire or Filament')
    ->expect(['Filament', 'Livewire'])
    ->not->toBeUsed();

/*
 * Access is checked by the form request of each endpoint. A controller method without one would be open to all the
 * staff, or in the store to anyone.
 */
test('every endpoint of the panel receives its own form request', function (string $panel, int $atLeast): void {
    $withoutRequest = [];
    $usedBy = [];

    foreach (Router::getRoutes()->getRoutes() as $route) {
        /** @var Route $route */
        if (! Str::startsWith((string) $route->getName(), $panel) || ! is_string($route->getAction('uses'))) {
            continue;
        }

        [$controller, $method] = Str::parseCallback($route->getAction('uses'), '__invoke');
        $requests = [];

        foreach (new ReflectionMethod($controller, $method)->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof ReflectionNamedType && is_subclass_of($type->getName(), FormRequest::class)) {
                $requests[] = $type->getName();
            }
        }

        if (count($requests) !== 1) {
            $withoutRequest[] = "{$controller}::{$method}";

            continue;
        }

        $usedBy[$requests[0]][] = "{$controller}::{$method}";
    }

    expect($withoutRequest)->toBe([])
        ->and(array_filter($usedBy, fn (array $endpoints): bool => count($endpoints) > 1))->toBe([])
        ->and(count($usedBy))->toBeGreaterThanOrEqual($atLeast)
        ->and(array_filter(array_keys($usedBy), fn (string $request): bool => ! new ReflectionClass($request)->isFinal()))->toBe([]);
})->with([
    'staff panel' => ['admin.', 41],
    'store' => ['site.', 21],
]);

<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

/*
 * The page `orders/show` is the file `features/<group>/orders/pages/show.tsx`. The build finds it only in the browser, so a
 * page that does not exist has to fail here.
 */
test('every page a controller renders exists', function (): void {
    $pages = collect(File::allFiles(base_path('app-modules/panel-admin/resources/js/features')))
        ->map(fn (SplFileInfo $file): string => $file->getRelativePathname())
        ->filter(fn (string $path): bool => str_ends_with($path, '.tsx'));
    $rendered = collect(File::allFiles(base_path('app-modules/panel-admin/src')))
        ->flatMap(function (SplFileInfo $file): array {
            preg_match_all("~render\\([^;]*?'([a-z-]+/[a-z-]+)'(?:\\s*:\\s*'([a-z-]+/[a-z-]+)')?~", $file->getContents(), $matches);

            return array_filter([...$matches[1], ...$matches[2]]);
        })
        ->unique();

    $missing = $rendered->reject(fn (string $name): bool => $pages
        ->filter(fn (string $path): bool => str_ends_with("/{$path}", '/' . str_replace('/', '/pages/', $name) . '.tsx'))
        ->count() === 1);

    expect($rendered->count())->toBeGreaterThan(15)
        ->and($missing->values()->all())->toBe([]);
});

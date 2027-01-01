<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Finder\SplFileInfo;

/**
 * @return Collection<int, string>
 */
function panelSources(string $extension): Collection
{
    return collect([base_path('resources/js'), base_path('app-modules/panel-admin/resources/js')])
        ->flatMap(fn (string $directory): array => File::allFiles($directory))
        ->filter(fn (SplFileInfo $file): bool => $file->getExtension() === $extension)
        ->map(fn (SplFileInfo $file): string => $file->getContents())
        ->values();
}

/*
 * A step whose `data-tour` is not on the screen is left out without an error, because a button may be missing for lack of
 * permission. So a target that was renamed has to fail here.
 */
test('every target of a tour is marked in some screen', function (): void {
    $targets = panelSources('ts')
        ->flatMap(fn (string $source): array => Str::matchAll("~target: '([^']+)'~", $source)->all())
        ->unique();
    $marked = panelSources('tsx')
        ->flatMap(fn (string $source): array => Str::matchAll('~data-tour=("[^"]+"|\{[^}]+\})~', $source)->all())
        ->flatMap(fn (string $value): array => Str::matchAll('~["\']([a-z-]+)["\']~', $value)->all())
        ->unique();

    expect($targets->count())->toBeGreaterThan(30)
        ->and($targets->diff($marked)->values()->all())->toBe([]);
});

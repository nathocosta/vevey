<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Relations\MorphTo;
use Symfony\Component\Finder\Finder;
use Vevey\Inventory\Models\StockReservation;

/*
 * ADR 2, decided 2026-12-20: "how much is reserved / available" is answered in one place, StockAvailability, so the
 * panel, the site, orders and the inventory's own Actions can never disagree. These tests fail when someone writes a
 * second version of that query instead of calling it.
 */

/**
 * PHP files of the application and of every module, keyed by path relative to the project root.
 *
 * @return array<string, string>
 */
function applicationSources(): array
{
    $finder = Finder::create()->files()->name('*.php')->in([base_path('app'), ...glob(base_path('app-modules/*/src')) ?: []]);
    $sources = [];

    foreach ($finder as $file) {
        $sources[str_replace(base_path() . '/', '', $file->getRealPath())] = $file->getContents();
    }

    return $sources;
}

/**
 * The files whose source matches the pattern, outside the allowed ones.
 *
 * @param  list<string>  $allowed
 * @return list<string>
 */
function filesMatching(string $pattern, array $allowed): array
{
    return array_values(array_filter(
        array_keys(applicationSources()),
        fn (string $path): bool => ! in_array($path, $allowed, true) && preg_match($pattern, applicationSources()[$path]) === 1,
    ));
}

test('only the inventory reads stock reservations; everyone else asks StockAvailability', function (): void {
    expect(StockReservation::class)->toOnlyBeUsedIn('Vevey\Inventory');
});

/*
 * Only files that touch reservations count: other tables have an expires_at of their own (a Pix charge's, in payments).
 */
test('whether a reservation is expired is compared against expires_at only in the reservation model', function (): void {
    $comparingExpiry = filesMatching("/expires_at'?\\s*,\\s*'?[<>]|expires_at\\s*[<>]/", ['app-modules/inventory/src/Models/StockReservation.php']);

    expect(array_values(array_filter(
        $comparingExpiry,
        fn (string $path): bool => preg_match('/StockReservation|stock_reservations/', applicationSources()[$path]) === 1,
    )))->toBe([]);
});

test('the reservations still holding stock are selected only by StockAvailability', function (): void {
    expect(filesMatching('/->holding\\(/', ['app-modules/inventory/src/Support/StockAvailability.php']))
        ->toBe([]);
});

test('reserved quantities are summed only by StockAvailability', function (): void {
    expect(filesMatching('/StockReservation::query\\(\\)[^;]*->sum\\(/s', ['app-modules/inventory/src/Support/StockAvailability.php']))
        ->toBe([]);
});

/*
 * ADR 8, rule 4: domain models declare relations only to their own module. A morphTo resolves to whatever the morph map
 * says (an order, for a sale), which the import check cannot see; the panel registers it instead (decided 2026-12-20).
 */
test('no inventory model declares a morphTo, which could resolve to another module', function (): void {
    $morphTos = [];

    foreach (glob(base_path('app-modules/inventory/src/Models/*.php')) ?: [] as $file) {
        $name = 'Vevey\\Inventory\\Models\\' . basename($file, '.php');
        throw_unless(class_exists($name), LogicException::class, "{$file} does not declare {$name}.");
        $class = new ReflectionClass($name);

        foreach ($class->getMethods() as $method) {
            $returnType = $method->getReturnType();
            if ($method->getDeclaringClass()->getName() === $class->getName()
                && $returnType instanceof ReflectionNamedType
                && $returnType->getName() === MorphTo::class) {
                $morphTos[] = "{$class->getShortName()}::{$method->getName()}";
            }
        }
    }

    expect($morphTos)->toBe([]);
});

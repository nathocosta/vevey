---
name: enums
description: Rules for PHP enums in this project. Use whenever creating or modifying an enum (backed or pure), adding a case, casting a string column to an enum, or when a call site compares a value against an enum case. Covers the display contracts (HasLabel, HasTone, HasDescription), the tone ramp for ordered enums, and the one is<Case>() predicate per case rule.
---

# Enums — Contracts

Two rules for enums, both applied in the change that creates the enum: a backed enum that reaches
a screen implements the display contracts, and every enum — backed or pure — declares one
`is<Case>()` predicate per case.

Context for this project: enums are never native database types. Columns are `string`
and the Eloquent model casts them to the PHP enum (see `docs/MODELAGEM_LARAVEL_ADR.md`).
The enum is therefore the only place where labels, tones and rules about a case live.

## Display contracts

| Contract | Method |
|----------|--------|
| `App\Contracts\Enums\HasLabel` | `getLabel(): string` |
| `App\Contracts\Enums\HasTone` | `getTone(): Tone` |
| `App\Contracts\Enums\HasDescription` | `getDescription(): string` |

Every getter is a `match ($this)` over **all** cases — no `default` arm, so a new case fails static
analysis until every getter answers it.

The panel sends an enum to React as `OptionData` (`value`, `label`, `tone`). React never maps an
enum value to a text or a color.

## Tone — what the state means, not a color

`App\Enums\Tone` has `Neutral`, `Info`, `Primary`, `Success`, `Warning` and `Danger`. The screen decides the
color of each one. In an **ordered scale** (severity, risk, access level) the tones ramp from `Neutral`
to `Danger`. In an **unordered** enum, pick the tone that fits each case.

## The pattern

```php
use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;

enum DeliveryMethod: string implements HasDescription, HasLabel, HasTone
{
    case Pickup = 'pickup';
    case Delivery = 'delivery';

    public function isPickup(): bool
    {
        return $this === self::Pickup;
    }

    public function isDelivery(): bool
    {
        return $this === self::Delivery;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Pickup => 'Retirada',
            self::Delivery => 'Entrega',
        };
    }

    // getTone() and getDescription() follow the same shape.
}
```

## Case predicates — one `is<Case>()` per case

Every enum — backed or pure — declares a public `is<Case>(): bool` for each of its cases,
and a case added later ships with its predicate. Callers ask the enum instead of comparing
against a case: the call site reads as a sentence, and a file that only compared against
the case no longer imports the enum.

```php
// Avoid
if ($post->status === PostStatus::Draft) {
    // ...
}

// Prefer
if ($post->status->isDraft()) {
    // ...
}
```

1. **Name** — `is` followed by the case name exactly as declared: `case SuperAdmin` →
   `isSuperAdmin()`, `case NaturalPerson` → `isNaturalPerson()`.
2. **Body** — a single identity check: `return $this === self::Draft;`.
3. **Placement** — in case order, before the display getters.
4. **A rule over several cases keeps its own name** — `canLogIn()`, `isTerminal()`,
   `isBlocked()`. Look for one on the enum before chaining predicates at the call site
   (`isActive() || isPending()`).
5. **`mixed` values keep `===`** — a value PHPStan types as `mixed`, such as the result of
   `Builder::value('status')`, is `null` when no row matches. A predicate call on it fails
   at runtime on that `null`, and PHPStan reads its result as `mixed`. Compare that value
   with `===`.

## Verification

Before marking an enum task done, confirm:

1. An enum shown on a screen `implements HasDescription, HasLabel, HasTone`.
2. Every getter `match`es **all** cases with no `default`.
3. Ordered enums ramp from `Tone::Neutral` to `Tone::Danger`.
4. Every case has its `is<Case>()` predicate, and no call site compares a non-`mixed` value
   against a case of the enum with `===`.
5. `vendor/bin/pint` and `vendor/bin/phpstan analyse` pass.

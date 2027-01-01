<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Enums\Tone;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * The message a screen shows after a write. It is sent once, with the next page.
 */
trait FlashesToast
{
    private function toast(string $title, Tone $tone = Tone::Success, ?string $description = null, ?string $href = null, ?string $linkLabel = null): void
    {
        Inertia::flash('toast', [
            'tone' => $tone->value,
            'title' => $title,
            'description' => $description,
            'href' => $href,
            'linkLabel' => $linkLabel,
        ]);
    }

    private function back(string $title, Tone $tone = Tone::Success, ?string $description = null): RedirectResponse
    {
        $this->toast($title, $tone, $description);

        return back();
    }

    private function refused(string $title, ?string $description = null): RedirectResponse
    {
        return $this->back($title, Tone::Danger, $description);
    }
}

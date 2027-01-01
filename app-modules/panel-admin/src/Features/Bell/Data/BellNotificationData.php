<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Features\Bell\Data;

use App\Enums\Tone;
use Illuminate\Notifications\DatabaseNotification;
use Spatie\LaravelData\Data;

final class BellNotificationData extends Data
{
    public function __construct(
        public string $id,
        public string $title,
        public string $body,
        public Tone $tone,
        public ?string $href,
        public ?string $linkLabel,
        public bool $isRead,
        public ?string $createdAt,
    ) {}

    public static function fromModel(DatabaseNotification $notification): self
    {
        $data = $notification->data;
        $text = static fn (string $key): string => is_string($data[$key] ?? null) ? $data[$key] : '';

        return new self(
            id: $notification->id,
            title: $text('title'),
            body: $text('body'),
            tone: Tone::tryFrom($text('tone')) ?? Tone::Neutral,
            href: $text('href') ?: null,
            linkLabel: $text('linkLabel') ?: null,
            isRead: $notification->read(),
            createdAt: $notification->created_at?->toIso8601String(),
        );
    }
}

<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Notifications;

use App\Enums\Tone;
use App\Models\User;
use Illuminate\Notifications\Notification;

/**
 * A message in the bell of the panel, with a link to the screen where the person acts on it.
 */
final class PanelNotification extends Notification
{
    public function __construct(
        public readonly string $title,
        public readonly string $body,
        public readonly Tone $tone,
        public readonly ?string $href = null,
        public readonly ?string $linkLabel = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{title: string, body: string, tone: string, href: string|null, linkLabel: string|null}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'tone' => $this->tone->value,
            'href' => $this->href,
            'linkLabel' => $this->linkLabel,
        ];
    }
}

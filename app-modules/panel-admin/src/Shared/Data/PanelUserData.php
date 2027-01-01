<?php

declare(strict_types=1);

namespace Vevey\PanelAdmin\Shared\Data;

use App\Models\User;
use Spatie\LaravelData\Data;

final class PanelUserData extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self($user->id, $user->name, $user->email);
    }
}

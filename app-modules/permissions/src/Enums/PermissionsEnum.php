<?php

declare(strict_types=1);

namespace Vevey\Permissions\Enums;

use App\Contracts\Enums\HasDescription;
use App\Contracts\Enums\HasLabel;
use App\Contracts\Enums\HasTone;
use App\Enums\Tone;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

enum PermissionsEnum: string implements HasDescription, HasLabel, HasTone
{
    case View = 'view';
    case ViewAny = 'view_any';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Restore = 'restore';
    case ForceDelete = 'force_delete';

    public function isView(): bool
    {
        return $this === self::View;
    }

    public function isViewAny(): bool
    {
        return $this === self::ViewAny;
    }

    public function isCreate(): bool
    {
        return $this === self::Create;
    }

    public function isUpdate(): bool
    {
        return $this === self::Update;
    }

    public function isDelete(): bool
    {
        return $this === self::Delete;
    }

    public function isRestore(): bool
    {
        return $this === self::Restore;
    }

    public function isForceDelete(): bool
    {
        return $this === self::ForceDelete;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::View => 'Ver',
            self::ViewAny => 'Listar',
            self::Create => 'Criar',
            self::Update => 'Editar',
            self::Delete => 'Excluir',
            self::Restore => 'Restaurar',
            self::ForceDelete => 'Excluir definitivamente',
        };
    }

    /**
     * Impact ramps light to red: reading is lightest, permanent deletion is red.
     */
    public function getTone(): Tone
    {
        return match ($this) {
            self::ViewAny, self::View => Tone::Neutral,
            self::Create => Tone::Success,
            self::Update => Tone::Info,
            self::Restore => Tone::Primary,
            self::Delete => Tone::Warning,
            self::ForceDelete => Tone::Danger,
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::View => 'Abrir um registro',
            self::ViewAny => 'Ver a listagem',
            self::Create => 'Cadastrar novos registros',
            self::Update => 'Alterar registros existentes',
            self::Delete => 'Excluir registros (reversível quando o model usa soft delete)',
            self::Restore => 'Restaurar registros excluídos',
            self::ForceDelete => 'Apagar registros de vez, sem volta',
        };
    }

    /**
     * Permission name for a model class: the action plus the model's morph alias, e.g. `view_any_users`.
     */
    public function buildPermissionFor(string $classPath): string
    {
        $morphAlias = array_search($classPath, Relation::morphMap(), strict: true);

        $resource = is_string($morphAlias) ? $morphAlias : $classPath;

        return $this->value . '_' . Str::snake($resource);
    }
}

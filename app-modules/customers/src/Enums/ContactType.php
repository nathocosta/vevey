<?php

declare(strict_types=1);

namespace Vevey\Customers\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Support\ContactNormalizer;

/**
 * The kind of a customer contact (ADR 7). A contact is a channel to reach the customer, never a login credential.
 */
enum ContactType: string implements HasColor, HasDescription, HasIcon, HasLabel
{
    case Phone = 'phone';
    case Email = 'email';
    case Whatsapp = 'whatsapp';
    case Instagram = 'instagram';

    public function isPhone(): bool
    {
        return $this === self::Phone;
    }

    public function isEmail(): bool
    {
        return $this === self::Email;
    }

    public function isWhatsapp(): bool
    {
        return $this === self::Whatsapp;
    }

    public function isInstagram(): bool
    {
        return $this === self::Instagram;
    }

    /**
     * The value as stored: phone numbers in E.164, emails and Instagram handles in lower case.
     *
     * @throws InvalidContact when the value is not a valid contact of this type
     */
    public function normalize(string $value): string
    {
        return match ($this) {
            self::Phone, self::Whatsapp => ContactNormalizer::phone($value),
            self::Email => ContactNormalizer::email($value),
            self::Instagram => ContactNormalizer::instagram($value),
        };
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::Phone => 'Telefone',
            self::Email => 'E-mail',
            self::Whatsapp => 'WhatsApp',
            self::Instagram => 'Instagram',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Phone => 'gray',
            self::Email => 'info',
            self::Whatsapp => 'success',
            self::Instagram => 'warning',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Phone => 'Número de telefone para ligação',
            self::Email => 'Endereço de e-mail para contato',
            self::Whatsapp => 'Número usado no WhatsApp',
            self::Instagram => 'Perfil do Instagram',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Phone => Heroicon::OutlinedPhone,
            self::Email => Heroicon::OutlinedEnvelope,
            self::Whatsapp => Heroicon::OutlinedChatBubbleLeftRight,
            self::Instagram => Heroicon::OutlinedCamera,
        };
    }
}

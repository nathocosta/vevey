<?php

declare(strict_types=1);

use Vevey\Customers\Enums\ContactType;
use Vevey\Customers\Exceptions\InvalidContact;
use Vevey\Customers\Exceptions\InvalidCpf;
use Vevey\Customers\Support\ContactNormalizer;

test('a Brazilian phone typed in any format is stored in E.164', function (string $typed, string $stored): void {
    expect(ContactNormalizer::phone($typed))->toBe($stored);
})->with([
    'mobile with mask' => ['(11) 98765-4321', '+5511987654321'],
    'mobile digits only' => ['11987654321', '+5511987654321'],
    'with trunk zero' => ['011 98765-4321', '+5511987654321'],
    'with country code, no plus' => ['55 11 98765-4321', '+5511987654321'],
    'with country code and plus' => ['+55 (11) 98765-4321', '+5511987654321'],
    'landline' => ['(11) 4421-1234', '+551144211234'],
    'foreign number keeps its country code' => ['+351 912 345 678', '+351912345678'],
]);

test('a phone without area code, or a mobile without the leading 9, is refused', function (string $typed): void {
    expect(fn (): string => ContactNormalizer::phone($typed))->toThrow(InvalidContact::class);
})->with([
    'no area code' => ['98765-4321'],
    'mobile with 8 digits after a 9 slot' => ['11 1876-54321'],
    'area code starting with 0' => ['+55 01 98765-4321'],
    'letters' => ['não sei'],
    'too short with plus' => ['+12'],
]);

test('emails are stored in lower case and malformed ones are refused', function (): void {
    expect(ContactNormalizer::email('  Maria.Silva@Example.COM '))->toBe('maria.silva@example.com')
        ->and(fn (): string => ContactNormalizer::email('maria@'))->toThrow(InvalidContact::class);
});

test('Instagram handles lose the @ and the case', function (): void {
    expect(ContactNormalizer::instagram('@Vevey.Doces'))->toBe('vevey.doces')
        ->and(fn (): string => ContactNormalizer::instagram('vevey doces'))->toThrow(InvalidContact::class);
});

test('a CPF is kept as its 11 digits when the check digits match', function (): void {
    expect(ContactNormalizer::cpf('529.982.247-25'))->toBe('52998224725');
});

test('a CPF with wrong check digits or all digits equal is refused', function (string $typed): void {
    expect(fn (): string => ContactNormalizer::cpf($typed))->toThrow(InvalidCpf::class);
})->with(['529.982.247-26', '111.111.111-11', '5299822472']);

test('a search term stands for every contact type it is valid for', function (): void {
    $types = fn (string $term): array => array_map(fn (array $candidate): ContactType => $candidate['type'], ContactNormalizer::candidates($term));

    expect($types('(11) 98765-4321'))->toBe([ContactType::Phone, ContactType::Whatsapp])
        ->and($types('Maria@Example.com'))->toBe([ContactType::Email])
        ->and($types('@maria.doces'))->toBe([ContactType::Instagram])
        ->and(ContactNormalizer::candidates('(11) 98765-4321', ContactType::Whatsapp))->toBe([['type' => ContactType::Whatsapp, 'value' => '+5511987654321']]);
});

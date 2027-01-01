const money = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const number = new Intl.NumberFormat('pt-BR');
const dateTime = new Intl.DateTimeFormat('pt-BR', { dateStyle: 'short', timeStyle: 'short' });

export function formatMoney(cents: number): string {
    return money.format(cents / 100);
}

export function formatNumber(value: number): string {
    return number.format(value);
}

export function formatDateTime(iso: string | null): string {
    return iso ? dateTime.format(new Date(iso)) : '—';
}

function mask(digits: string, pattern: string): string {
    let position = 0;

    return pattern.replace(/9/g, () => digits[position++] ?? '');
}

export function onlyDigits(text: string): string {
    return text.replace(/\D/g, '');
}

export function formatCpf(digits: string): string {
    return digits.length === 11 ? mask(digits, '999.999.999-99') : digits;
}

export function formatZipCode(digits: string): string {
    return digits.length === 8 ? mask(digits, '99999-999') : digits;
}

/** A contact as people write it. Phones are kept with the country code. */
export function formatContact(type: string, value: string): string {
    const digits = value.replace(/^\+?55/, '');

    if ((type === 'phone' || type === 'whatsapp') && /^\d{10,11}$/.test(digits)) {
        return mask(digits, digits.length === 11 ? '(99) 99999-9999' : '(99) 9999-9999');
    }

    return type === 'instagram' ? `@${value.replace(/^@/, '')}` : value;
}

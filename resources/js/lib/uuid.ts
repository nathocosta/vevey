/**
 * A UUID v7, ordered by time. The screens make the id of a sale, a receipt or a count when the form opens, so the same
 * submit sent twice is recorded once. Not crypto.randomUUID, which only exists over HTTPS.
 */
export function uuid7(): string {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    const now = Date.now();

    for (let index = 0; index < 6; index++) {
        bytes[index] = Math.floor(now / 2 ** (8 * (5 - index))) % 256;
    }

    bytes[6] = (bytes[6]! & 0x0f) | 0x70;
    bytes[8] = (bytes[8]! & 0x3f) | 0x80;

    const hex = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');

    return [hex.slice(0, 8), hex.slice(8, 12), hex.slice(12, 16), hex.slice(16, 20), hex.slice(20)].join('-');
}

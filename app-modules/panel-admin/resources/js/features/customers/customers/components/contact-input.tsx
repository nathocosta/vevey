const TYPING: Record<string, { type: string; placeholder: string }> = {
    whatsapp: { type: 'tel', placeholder: '(11) 98765-4321' },
    phone: { type: 'tel', placeholder: '(11) 3456-7890' },
    email: { type: 'email', placeholder: 'nome@exemplo.com' },
    instagram: { type: 'text', placeholder: '@perfil' },
};

/** The keyboard and the example that go with each kind of contact. */
export function contactTyping(type: string): { type: string; placeholder: string } {
    return TYPING[type] ?? { type: 'text', placeholder: '' };
}

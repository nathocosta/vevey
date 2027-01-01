import type { CSSProperties } from 'react';

type PartyTheme = {
    /** The band at the top of the page. */
    flood: string;
    /** The text over it. */
    onFlood: string;
    /** The balloons and drawings. */
    balloon: string;
    /** The background behind one product. */
    tint: string;
};

const INK = '#1f2937';
const WHITE = '#ffffff';

/**
 * The catalog keeps only the name of a color, so its shades are here, by slug. A new color added in the staff panel works at
 * once in gray, until it gets a line.
 */
const THEMES: Record<string, PartyTheme> = {
    azul: { flood: '#1b57c4', onFlood: WHITE, balloon: '#4c8df5', tint: '#e3edff' },
    'azul-claro': { flood: '#9bd0f7', onFlood: INK, balloon: '#5fb2ec', tint: '#e6f4fe' },
    'azul-marinho': { flood: '#1c2f5c', onFlood: WHITE, balloon: '#3f5fa8', tint: '#e5eaf5' },
    rosa: { flood: '#f7a3c0', onFlood: INK, balloon: '#ee6a9a', tint: '#ffe8f0' },
    'rosa-claro': { flood: '#fbd0de', onFlood: INK, balloon: '#f4a3bf', tint: '#fff0f5' },
    pink: { flood: '#c2185b', onFlood: WHITE, balloon: '#ec4a8b', tint: '#ffe4ef' },
    vermelho: { flood: '#b91c1c', onFlood: WHITE, balloon: '#ef4444', tint: '#fee7e7' },
    laranja: { flood: '#f79a4b', onFlood: INK, balloon: '#ea7317', tint: '#ffeddc' },
    amarelo: { flood: '#fbd63f', onFlood: INK, balloon: '#efbf0c', tint: '#fff8d6' },
    dourado: { flood: '#f5b52e', onFlood: INK, balloon: '#d99a12', tint: '#fef3c7' },
    verde: { flood: '#166b41', onFlood: WHITE, balloon: '#35a56c', tint: '#e0f5e9' },
    'verde-claro': { flood: '#a9dfa0', onFlood: INK, balloon: '#6cc060', tint: '#eaf8e7' },
    roxo: { flood: '#6531b8', onFlood: WHITE, balloon: '#9565e6', tint: '#efe7fd' },
    lilas: { flood: '#cdb4f0', onFlood: INK, balloon: '#a782de', tint: '#f4edfd' },
    prata: { flood: '#c4cad3', onFlood: INK, balloon: '#98a2b0', tint: '#eff1f4' },
    branco: { flood: '#e5e7eb', onFlood: INK, balloon: '#ffffff', tint: '#f3f4f6' },
    preto: { flood: '#26262b', onFlood: WHITE, balloon: '#55555e', tint: '#ececee' },
    marrom: { flood: '#6b3a22', onFlood: WHITE, balloon: '#a3623f', tint: '#f7ebe3' },
};

const UNKNOWN: PartyTheme = { flood: '#d5dae1', onFlood: INK, balloon: '#8b95a5', tint: '#f3f4f6' };

/** Sweets have no color: they get the pink of a brigadeiro's paper cup. */
export function themeOf(color: string | null | undefined): PartyTheme {
    if (!color) {
        return THEMES.rosa!;
    }

    return THEMES[color] ?? UNKNOWN;
}

/** Sets the colors for everything inside the element. */
export function themeStyle(color: string | null | undefined): CSSProperties {
    const theme = themeOf(color);

    return {
        '--flood': theme.flood,
        '--on-flood': theme.onFlood,
        '--balloon': theme.balloon,
        '--tint': theme.tint,
    } as CSSProperties;
}

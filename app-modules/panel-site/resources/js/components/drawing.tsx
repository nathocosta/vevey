/**
 * What stands for a product without a photo, drawn from its name. The color comes from `currentColor`.
 */
const DRAWINGS = {
    foilBalloon: (
        <>
            <path d="M60 92 C54 104 68 108 60 120" fill="none" stroke="#1F2937" strokeWidth={1.5} />
            <path
                d="M60 14 L73 39 L101 43 L81 63 L86 91 L60 78 L34 91 L39 63 L19 43 L47 39 Z"
                fill="currentColor"
                stroke="currentColor"
                strokeWidth={14}
                strokeLinejoin="round"
            />
            <path
                d="M60 14 L60 52 L101 43 M60 52 L86 91 M60 52 L34 91 M60 52 L19 43"
                fill="none"
                stroke="#000"
                strokeOpacity={0.14}
                strokeWidth={2}
            />
            <path
                d="M30 46 L48 43 L57 25"
                fill="none"
                stroke="#fff"
                strokeOpacity={0.75}
                strokeWidth={5}
                strokeLinecap="round"
                strokeLinejoin="round"
            />
        </>
    ),
    latexBalloon: (
        <>
            <path d="M60 92 C52 102 68 108 60 120" fill="none" stroke="#1F2937" strokeWidth={1.5} />
            <path
                d="M60 6 C86 6 98 26 98 46 C98 68 78 88 60 90 C42 88 22 68 22 46 C22 26 34 6 60 6 Z M54 96 L60 88 L66 96 Z"
                fill="currentColor"
                stroke="#1F2937"
                strokeOpacity={0.18}
            />
            <path
                d="M36 42 C37 29 44 20 54 17"
                fill="none"
                stroke="#fff"
                strokeOpacity={0.7}
                strokeWidth={6}
                strokeLinecap="round"
            />
        </>
    ),
    plate: (
        <>
            <ellipse cx={60} cy={112} rx={40} ry={4} fill="#000" opacity={0.12} />
            <circle cx={60} cy={60} r={50} fill="currentColor" />
            <circle cx={60} cy={60} r={35} fill="#fff" fillOpacity={0.22} />
            <circle cx={60} cy={60} r={35} fill="none" stroke="#000" strokeOpacity={0.14} strokeWidth={2} />
            <circle
                cx={60}
                cy={60}
                r={45}
                fill="none"
                stroke="#fff"
                strokeOpacity={0.5}
                strokeWidth={5}
                strokeDasharray="2 9"
                strokeLinecap="round"
            />
        </>
    ),
    cup: (
        <>
            <path d="M26 18 H94 L84 116 H36 Z" fill="currentColor" />
            <path d="M76 18 H94 L84 116 H72 Z" fill="#000" fillOpacity={0.1} />
            <path d="M38 34 L44 104" stroke="#fff" strokeOpacity={0.6} strokeWidth={5} strokeLinecap="round" />
            <rect x={21} y={12} width={78} height={9} rx={4.5} fill="currentColor" />
            <rect x={21} y={12} width={78} height={9} rx={4.5} fill="#fff" fillOpacity={0.35} />
        </>
    ),
    brigadeiro: (
        <>
            <circle cx={60} cy={58} r={42} fill="#4A2115" />
            <path d="M30 46 C34 32 44 25 54 23" fill="none" stroke="#8A4B33" strokeWidth={6} strokeLinecap="round" />
            <g stroke="#24100A" strokeWidth={5} strokeLinecap="round">
                <path d="M44 44 l8 4 M66 30 l7 5 M80 50 l-2 8 M62 52 l8 -3 M38 62 l7 -4 M54 68 l8 3 M76 70 l6 -5 M88 40 l3 6" />
            </g>
            <path
                d="M16 72 L26 116 H94 L104 72 L95 79 L86 72 L77 79 L68 72 L60 79 L52 72 L43 79 L34 72 L25 79 Z"
                fill="#E11D48"
            />
            <path d="M34 74 L40 116 M52 74 L54 116 M68 74 L66 116 M86 74 L80 116" stroke="#9F1239" strokeWidth={2} />
        </>
    ),
    pistachio: (
        <>
            <circle cx={60} cy={58} r={42} fill="#8FA84A" />
            <path d="M30 46 C34 32 44 25 54 23" fill="none" stroke="#C4D67F" strokeWidth={6} strokeLinecap="round" />
            <g fill="#5B6F26">
                <path d="M44 42 l9 3 -5 6z M68 30 l8 5 -8 3z M82 50 l3 8 -8 -1z M60 54 l9 -2 -4 8z M36 62 l8 -3 0 7z" />
            </g>
            <path
                d="M16 72 L26 116 H94 L104 72 L95 79 L86 72 L77 79 L68 72 L60 79 L52 72 L43 79 L34 72 L25 79 Z"
                fill="#F4C55C"
            />
            <path d="M34 74 L40 116 M52 74 L54 116 M68 74 L66 116 M86 74 L80 116" stroke="#B98518" strokeWidth={2} />
        </>
    ),
    brigadeiroBox: (
        <>
            <g fill="#4A2115" stroke="#24100A" strokeWidth={1.5}>
                <circle cx={60} cy={36} r={13} />
                <circle cx={46} cy={58} r={13} />
                <circle cx={74} cy={58} r={13} />
                <circle cx={32} cy={80} r={13} />
                <circle cx={60} cy={80} r={13} />
                <circle cx={88} cy={80} r={13} />
            </g>
            <g stroke="#8A4B33" strokeWidth={3} strokeLinecap="round">
                <path d="M53 32 l4 -4 M39 54 l4 -4 M67 54 l4 -4 M25 76 l4 -4 M53 76 l4 -4 M81 76 l4 -4" />
            </g>
            <path d="M6 90 H114 L102 106 H18 Z" fill="#fff" stroke="#1F2937" strokeOpacity={0.25} strokeWidth={1.5} />
            <path d="M38 106 H82 V116 H38 Z" fill="#E5E7EB" />
        </>
    ),
    cake: (
        <>
            <path d="M18 46 H102 V90 H18 Z" fill="#6B3322" />
            <path d="M18 64 H102 V71 H18 Z" fill="#D9A583" />
            <path
                d="M14 38 C14 28 106 28 106 38 V54 C106 62 94 62 94 54 C94 48 84 48 84 56 C84 68 72 68 72 56 C72 50 62 50 62 56 C62 62 50 62 50 55 C50 49 40 49 40 58 C40 70 28 68 28 57 C28 51 14 56 14 48 Z"
                fill="#3A1810"
            />
            <g fill="#E11D48">
                <circle cx={40} cy={26} r={7} />
                <circle cx={60} cy={23} r={7} />
                <circle cx={80} cy={26} r={7} />
            </g>
            <path d="M8 90 H112 V97 H8 Z" fill="#fff" stroke="#1F2937" strokeOpacity={0.25} />
            <path d="M52 97 H68 L74 116 H46 Z" fill="#E5E7EB" />
        </>
    ),
    strawberryCake: (
        <>
            <path d="M18 42 H102 V90 H18 Z" fill="#FFF3D6" />
            <path d="M18 62 H102 V70 H18 Z" fill="#E8536F" />
            <path
                d="M14 36 C14 27 106 27 106 36 V48 C106 56 92 56 92 48 C92 43 80 43 80 50 C80 58 66 58 66 50 C66 44 54 44 54 50 C54 57 40 57 40 50 C40 44 28 44 28 50 C28 56 14 55 14 47 Z"
                fill="#fff"
                stroke="#1F2937"
                strokeOpacity={0.14}
            />
            <g fill="#E11D48">
                <path d="M30 18 h16 l-8 15z M52 13 h16 l-8 17z M74 18 h16 l-8 15z" />
            </g>
            <g stroke="#4D7C2A" strokeWidth={3.5} strokeLinecap="round">
                <path d="M33 17 h10 M55 12 h10 M77 17 h10" />
            </g>
            <path d="M8 90 H112 V97 H8 Z" fill="#fff" stroke="#1F2937" strokeOpacity={0.25} />
            <path d="M52 97 H68 L74 116 H46 Z" fill="#E5E7EB" />
        </>
    ),
    gift: (
        <>
            <path d="M16 52 H104 V112 H16 Z" fill="currentColor" />
            <path d="M10 34 H110 V54 H10 Z" fill="currentColor" />
            <path d="M10 50 H110 V54 H10 Z" fill="#000" fillOpacity={0.12} />
            <path d="M52 34 H68 V112 H52 Z" fill="#fff" fillOpacity={0.55} />
            <path
                d="M60 34 C40 34 32 22 40 15 C49 8 60 20 60 34 C60 20 71 8 80 15 C88 22 80 34 60 34 Z"
                fill="none"
                stroke="#1F2937"
                strokeWidth={5}
                strokeLinejoin="round"
            />
        </>
    ),
};

/** In order: the first word found in the name decides. */
const BY_NAME: [RegExp, keyof typeof DRAWINGS][] = [
    [/metalizad/, 'foilBalloon'],
    [/balao|baloes|bexiga|latex/, 'latexBalloon'],
    [/copo/, 'cup'],
    [/prato/, 'plate'],
    [/brigadeiro.*cento|cento.*brigadeiro/, 'brigadeiroBox'],
    [/pistache/, 'pistachio'],
    [/brigadeiro|docinho/, 'brigadeiro'],
    [/bolo.*(ninho|morango)/, 'strawberryCake'],
    [/bolo|torta/, 'cake'],
];

function drawingFor(name: string): keyof typeof DRAWINGS {
    const plain = name
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();

    return BY_NAME.find(([word]) => word.test(plain))?.[1] ?? 'gift';
}

export function Drawing({ name, className }: { name: string; className?: string }) {
    return (
        <svg viewBox="0 0 120 120" aria-hidden="true" className={className}>
            {DRAWINGS[drawingFor(name)]}
        </svg>
    );
}

export function Balloon({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 120 120" aria-hidden="true" className={className}>
            {DRAWINGS.latexBalloon}
        </svg>
    );
}

/** A step of the order not reached yet. */
export function EmptyBalloon({ className }: { className?: string }) {
    return (
        <svg viewBox="0 0 120 120" aria-hidden="true" className={className}>
            <path
                d="M60 6 C86 6 98 26 98 46 C98 68 78 88 60 90 C42 88 22 68 22 46 C22 26 34 6 60 6 Z M60 92 C52 102 68 108 60 120"
                fill="none"
                stroke="currentColor"
                strokeWidth={3}
                strokeDasharray="7 6"
            />
        </svg>
    );
}

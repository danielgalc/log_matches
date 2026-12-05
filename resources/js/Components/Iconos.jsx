// Iconos dibujados a mano para esta web (sin librería de iconos).

const base = { width: 18, height: 18, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 1.8, 'aria-hidden': true };

export const IconoEstadio = (p) => (
    <svg {...base} {...p}>
        <path d="M3 9c3-2 6-3 9-3s6 1 9 3v8c-3 2-6 3-9 3s-6-1-9-3z" />
        <path d="M3 13c3 1.6 6 2.4 9 2.4s6-.8 9-2.4" />
    </svg>
);

export const IconoPantalla = (p) => (
    <svg {...base} {...p}>
        <rect x="3" y="5" width="18" height="12" rx="2" />
        <path d="M8 21h8" />
    </svg>
);

export const IconoDiferido = (p) => (
    <svg {...base} {...p}>
        <circle cx="12" cy="12" r="8" />
        <path d="M12 8v4l3 2" />
    </svg>
);

export const IconoFlecha = ({ dir = 'der', ...p }) => (
    <svg {...base} strokeWidth={2} {...p}>
        <path d={dir === 'izq' ? 'm15 6-6 6 6 6' : dir === 'abajo' ? 'm6 9 6 6 6-6' : 'm9 6 6 6-6 6'} />
    </svg>
);

export const IconoRefrescar = (p) => (
    <svg {...base} {...p}>
        <path d="M20 11a8 8 0 1 0-2.3 5.7" />
        <path d="M20 5v6h-6" />
    </svg>
);

export function IconoComo({ tipo, ...p }) {
    if (tipo === 'estadio') return <IconoEstadio {...p} />;
    if (tipo === 'diferido') return <IconoDiferido {...p} />;
    return <IconoPantalla {...p} />;
}

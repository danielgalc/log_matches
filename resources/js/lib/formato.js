// Utilidades de formato compartidas por las páginas.

const zona = 'es-ES';

// Las fechas llegan como "2026-11-29". Las convertimos a mediodía local
// para que ningún cambio de huso horario las mueva de día.
export const aFecha = (iso) => (iso ? new Date(`${iso}T12:00:00`) : null);

const anioActual = new Date().getFullYear();

export function diaCompleto(iso) {
    const f = aFecha(iso);
    if (!f) return 'Sin fecha';
    const opciones = { weekday: 'long', day: 'numeric', month: 'long' };
    if (f.getFullYear() !== anioActual) opciones.year = 'numeric';
    const texto = new Intl.DateTimeFormat(zona, opciones).format(f).replace(',', '');
    return texto.charAt(0).toUpperCase() + texto.slice(1);
}

export function fechaCorta(iso) {
    const f = aFecha(iso);
    return f ? new Intl.DateTimeFormat(zona, { day: 'numeric', month: 'short', year: 'numeric' }).format(f) : '';
}

export function diaMes(iso) {
    const f = aFecha(iso);
    if (!f) return '';
    const opciones = { day: 'numeric', month: 'short' };
    if (f.getFullYear() !== anioActual) opciones.year = 'numeric';
    return new Intl.DateTimeFormat(zona, opciones).format(f);
}

export function nombreMes(clave) {
    const [a, m] = clave.split('-').map(Number);
    const texto = new Intl.DateTimeFormat(zona, { month: 'long', year: 'numeric' }).format(new Date(a, m - 1, 15));
    return texto.charAt(0).toUpperCase() + texto.slice(1);
}

export function haceCuanto(isoCompleto) {
    const seg = Math.round((Date.now() - new Date(isoCompleto).getTime()) / 1000);
    const rtf = new Intl.RelativeTimeFormat(zona, { numeric: 'auto' });
    if (seg < 60) return 'hace un momento';
    if (seg < 3600) return rtf.format(-Math.round(seg / 60), 'minute');
    if (seg < 86400) return rtf.format(-Math.round(seg / 3600), 'hour');
    return rtf.format(-Math.round(seg / 86400), 'day');
}

export const plural = (n, uno, varios) => `${n} ${n === 1 ? uno : varios}`;

// Iniciales para el escudo provisional: "CD San Roque" -> "SR", "Xerez CD" -> "XER".
const RELLENO = new Set(['cd', 'cf', 'ud', 'fc', 'sd', 'rc', 'cp', 'ac', 'acf', 'ub', 'rb', 'ad', 'de', 'del', 'la', 'el', 'los', 'club', 'b', 'c', 'sad']);

export function iniciales(nombre) {
    const palabras = nombre
        .replace(/[^\p{L}\p{N} ]/gu, ' ')
        .split(/\s+/)
        .filter((p) => p && !RELLENO.has(p.toLowerCase()));
    if (!palabras.length) return nombre.slice(0, 3).toUpperCase();
    return (palabras.length === 1 ? palabras[0].slice(0, 3) : palabras[0][0] + palabras[1][0]).toUpperCase();
}

// Un tono fijo por nombre, para que cada escudo provisional sea siempre del mismo color.
const TONOS = [4, 18, 32, 44, 128, 150, 168, 186, 200, 212, 222, 350];

export function tono(nombre) {
    let h = 0;
    for (const c of nombre) h = (h * 31 + c.charCodeAt(0)) >>> 0;
    return TONOS[h % TONOS.length];
}

// Cómo lo vio: estadio, tele, streaming o en diferido.
export function comoLoVi(p) {
    if (p.donde === 'Estadio') return { tipo: 'estadio', texto: 'En el estadio' };
    if (p.diferido) return { tipo: 'diferido', texto: 'En diferido' };
    if (p.medio) return { tipo: 'pantalla', texto: p.medio === 'TV' ? 'Por la tele' : p.medio };
    return { tipo: 'pantalla', texto: p.donde ?? 'Sin apuntar' };
}

export function subtitulo(p) {
    return [p.grupo, p.ronda].filter(Boolean).join(', ');
}

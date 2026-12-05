import { iniciales, tono } from '../lib/formato';

/**
 * Escudo de un equipo. Si todavía no has subido el suyo, dibuja un escudo
 * provisional con sus iniciales y un color fijo calculado a partir del nombre.
 */
export default function Escudo({ nombre, url, tam = 32 }) {
    if (url) {
        return (
            <span className="escudo" style={{ width: tam, height: tam }}>
                <img src={url} alt="" loading="lazy" />
            </span>
        );
    }

    const h = tono(nombre);
    const texto = iniciales(nombre);
    const cuerpo = texto.length > 2 ? 12 : 15;

    return (
        <span className="escudo" style={{ width: tam, height: tam }} aria-hidden="true">
            <svg viewBox="0 0 40 46">
                <path d="M20 2 37 7v15c0 11-7.5 18-17 22C10.5 40 3 33 3 22V7z" fill={`hsl(${h} 42% 36%)`} />
                <path d="M20 2 37 7v15c0 11-7.5 18-17 22z" fill="rgba(0,0,0,.14)" />
                <text x="20" y="24" textAnchor="middle" dominantBaseline="middle" className="escudo-txt" fontSize={cuerpo} fill="#fff">
                    {texto}
                </text>
            </svg>
        </span>
    );
}

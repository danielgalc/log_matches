import { useState } from 'react';
import { tono } from '../lib/formato';

/**
 * Logo de la competición, o una insignia cuadrada con su abreviatura (2ªF, Copa, PL...).
 */
export default function InsigniaCompeticion({ nombre, abreviatura, url, tam = 30 }) {
    const [fallo, setFallo] = useState(null);

    if (url && fallo !== url) {
        return (
            <span className="escudo" style={{ width: tam, height: tam }}>
                <img src={url} alt="" loading="lazy" referrerPolicy="no-referrer" onError={() => setFallo(url)} />
            </span>
        );
    }

    const h = tono(nombre);

    return (
        <span className="escudo" style={{ width: tam, height: tam }} aria-hidden="true">
            <svg viewBox="0 0 40 40">
                <rect x="1" y="1" width="38" height="38" rx="9" className="insignia-fondo" style={{ '--h': h }} />
                <text x="20" y="21" textAnchor="middle" dominantBaseline="middle" className="escudo-txt insignia-txt" style={{ '--h': h }} fontSize={abreviatura.length > 3 ? 12 : 14}>
                    {abreviatura}
                </text>
            </svg>
        </span>
    );
}

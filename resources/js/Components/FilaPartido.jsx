import { Link } from '@inertiajs/react';
import { comoLoVi, diaMes, subtitulo } from '../lib/formato';
import Escudo from './Escudo';
import { IconoComo, IconoFlecha } from './Iconos';
import InsigniaCompeticion from './InsigniaCompeticion';
import Marcador from './Marcador';

/**
 * Una fila del listado. Toda la fila es un enlace a la ficha del partido.
 */
export default function FilaPartido({ partido: p }) {
    const como = comoLoVi(p);
    const sub = subtitulo(p);

    return (
        <Link href={`/partidos/${p.id}`} className="fila" prefetch="hover">
            <span className="fila-comp">
                <InsigniaCompeticion nombre={p.competicion} abreviatura={p.abreviatura} url={p.escudoCompeticion} />
                <span>
                    {p.competicion}
                    {sub && <small>{sub}</small>}
                </span>
            </span>

            <span className="enfrentamiento">
                <span className={`equipo equipo-local${p.resultado === 'local' ? ' gana' : ''}`}>
                    <span className="equipo-nombre">{p.local}</span>
                    <Escudo nombre={p.local} url={p.escudoLocal} />
                </span>
                <Marcador partido={p} />
                <span className={`equipo equipo-visitante${p.resultado === 'visitante' ? ' gana' : ''}`}>
                    <Escudo nombre={p.visitante} url={p.escudoVisitante} />
                    <span className="equipo-nombre">{p.visitante}</span>
                </span>
            </span>

            <span className={`como como-${como.tipo}`}>
                <IconoComo tipo={como.tipo} />
                <span>
                    {como.texto}
                    {/* Si lo viste otro día (diferido), indicamos cuándo se jugó. */}
                    {p.fechaVisto && p.fecha && p.fechaVisto !== p.fecha && <small className="como-fecha">Jugado el {diaMes(p.fecha)}</small>}
                </span>
            </span>

            <IconoFlecha className="fila-flecha" />
        </Link>
    );
}

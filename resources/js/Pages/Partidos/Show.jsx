import { Head, Link } from '@inertiajs/react';
import Escudo from '../../Components/Escudo';
import { IconoComo, IconoFlecha } from '../../Components/Iconos';
import InsigniaCompeticion from '../../Components/InsigniaCompeticion';
import Marcador from '../../Components/Marcador';
import { comoLoVi, fechaCorta, diaCompleto, plural, subtitulo } from '../../lib/formato';

/**
 * Ficha de un partido. Props de PartidoController@show.
 */
export default function Show({ partido: p, caraACara, ultimosLocal, ultimosVisitante, vistasEquipo }) {
    const como = comoLoVi(p);
    const sub = [p.fase !== 'Liga regular' ? p.fase : null, subtitulo(p)].filter(Boolean).join(', ');

    const datos = [
        ['Lo viste', diaCompleto(p.fechaVisto ?? p.fecha)],
        ['Se jugó', p.fechaVisto && p.fechaVisto !== p.fecha ? diaCompleto(p.fecha) : 'El mismo día'],
        ['Dónde', como.texto],
        ['Estadio', p.estadio],
        ['Categoría', p.categoria],
        ['Desenlace', p.desenlace !== 'Tiempo reglamentario' ? p.desenlace : null],
        ['Penaltis', p.penaltis],
        ['Tu valoración', p.valoracion ? `${p.valoracion} de 5` : null],
    ].filter(([, v]) => v);

    return (
        <>
            <Head title={`${p.local} ${p.golesLocal ?? ''}-${p.golesVisitante ?? ''} ${p.visitante}`} />

            <div className="envoltorio ficha">
                <Link href="/" className="volver">
                    <IconoFlecha dir="izq" />
                    Volver a la lista
                </Link>

                <section className="ficha-cabecera" aria-labelledby="titulo-partido">
                    <p className="ficha-comp">
                        <InsigniaCompeticion nombre={p.competicion} abreviatura={p.abreviatura} url={p.escudoCompeticion} tam={28} />
                        <span>
                            {p.competicion}
                            {sub && <span className="tenue">, {sub}</span>}
                        </span>
                    </p>

                    <h1 id="titulo-partido" className="ficha-marcador">
                        <span className={`ficha-equipo${p.resultado === 'local' ? ' gana' : ''}`}>
                            <Escudo nombre={p.local} url={p.escudoLocal} tam={72} />
                            <span>{p.local}</span>
                        </span>
                        <Marcador partido={p} grande />
                        <span className={`ficha-equipo${p.resultado === 'visitante' ? ' gana' : ''}`}>
                            <Escudo nombre={p.visitante} url={p.escudoVisitante} tam={72} />
                            <span>{p.visitante}</span>
                        </span>
                    </h1>

                    <p className={`como como-${como.tipo} ficha-como`}>
                        <IconoComo tipo={como.tipo} />
                        <span>
                            {como.texto}
                            {p.estadio && <span className="tenue">, {p.estadio}</span>}
                        </span>
                    </p>
                </section>

                <div className="ficha-cuerpo">
                    <section aria-labelledby="titulo-datos">
                        <h2 id="titulo-datos">El partido</h2>
                        <dl className="datos">
                            {datos.map(([k, v]) => (
                                <div key={k}>
                                    <dt>{k}</dt>
                                    <dd>{v}</dd>
                                </div>
                            ))}
                        </dl>

                        {p.observaciones && (
                            <>
                                <h3>Tus notas</h3>
                                <p className="notas">{p.observaciones}</p>
                            </>
                        )}

                        {p.informe ? (
                            <a className="boton" href={p.informe} target="_blank" rel="noreferrer">
                                Abrir el informe
                            </a>
                        ) : (
                            <p className="tenue">Sin informe enlazado. Pega el enlace en la columna Informe de la hoja y aparecerá aquí.</p>
                        )}
                    </section>

                    <section aria-labelledby="titulo-h2h">
                        <h2 id="titulo-h2h">Cara a cara</h2>
                        {caraACara.length ? (
                            <ListaCompacta partidos={caraACara} />
                        ) : (
                            <p className="tenue">Es la primera vez que ves a estos dos equipos enfrentarse.</p>
                        )}
                    </section>
                </div>

                <div className="ficha-equipos">
                    <Ultimos equipo={p.local} escudo={p.escudoLocal} partidos={ultimosLocal} total={vistasEquipo.local} />
                    <Ultimos equipo={p.visitante} escudo={p.escudoVisitante} partidos={ultimosVisitante} total={vistasEquipo.visitante} />
                </div>
            </div>
        </>
    );
}

function Ultimos({ equipo, escudo, partidos, total }) {
    return (
        <section aria-label={`Otros partidos del ${equipo}`}>
            <h2 className="ultimos-titulo">
                <Escudo nombre={equipo} url={escudo} tam={30} />
                {equipo}
            </h2>
            <p className="tenue">Lo has visto {plural(total, 'vez', 'veces')}.</p>
            {partidos.length ? (
                <ListaCompacta partidos={partidos} equipo={equipo} />
            ) : (
                <p className="tenue">No tienes más partidos suyos apuntados.</p>
            )}
            {total > 1 && (
                <Link href={`/?q=${encodeURIComponent(equipo)}`} className="enlace">
                    Ver todos sus partidos
                </Link>
            )}
        </section>
    );
}

/** Filas cortas con la letra de resultado (V, E, D) desde el punto de vista de `equipo`. */
function ListaCompacta({ partidos, equipo }) {
    return (
        <ul className={`compacta${equipo ? '' : ' compacta-sin-letra'}`}>
            {partidos.map((m) => {
                const letra = equipo ? letraResultado(m, equipo) : null;
                return (
                    <li key={m.id}>
                        <Link href={`/partidos/${m.id}`} className="compacta-fila">
                            {equipo &&
                                (letra ? (
                                    <span className={`letra letra-${letra}`} title={{ V: 'Victoria', E: 'Empate', D: 'Derrota' }[letra]}>
                                        {letra}
                                    </span>
                                ) : (
                                    <span className="letra letra-vacia" />
                                ))}
                            <span className="compacta-fecha">{fechaCorta(m.fecha)}</span>
                            <span className="compacta-partido">
                                <span className={m.resultado === 'local' ? 'gana' : undefined}>{m.local}</span>
                                <b>{m.golesLocal !== null ? `${m.golesLocal}-${m.golesVisitante}` : '–'}</b>
                                <span className={m.resultado === 'visitante' ? 'gana' : undefined}>{m.visitante}</span>
                            </span>
                            <span className="compacta-comp">{m.abreviatura}</span>
                        </Link>
                    </li>
                );
            })}
        </ul>
    );
}

function letraResultado(m, equipo) {
    if (!m.resultado) return null;
    if (m.resultado === 'empate') return 'E';
    const esLocal = m.local === equipo;
    return (m.resultado === 'local') === esLocal ? 'V' : 'D';
}

import { Head, router } from '@inertiajs/react';
import { useEffect, useMemo, useRef, useState } from 'react';
import FilaPartido from '../../Components/FilaPartido';
import InsigniaCompeticion from '../../Components/InsigniaCompeticion';
import Paginacion from '../../Components/Paginacion';
import { diaCompleto, nombreMes, plural } from '../../lib/formato';

/**
 * Página principal: resumen, filtros y la lista de partidos agrupada por día.
 *
 * Las props llegan de PartidoController@index. Cuando cambias un filtro no
 * filtramos en el navegador: pedimos a Laravel la misma página con otros
 * parámetros (router.get) y Laravel nos devuelve las props nuevas.
 */
export default function Index({ partidos, filtros, opciones, resumen, secciones }) {
    const [texto, setTexto] = useState(filtros.q ?? '');
    const [filtrosAbiertos, setFiltrosAbiertos] = useState(false);
    const primeraVez = useRef(true);

    const pedir = (cambios) => {
        const datos = { ...filtros, ...cambios };
        // Quitamos lo vacío para que la URL quede limpia.
        Object.keys(datos).forEach((k) => {
            const v = datos[k];
            if (v === '' || v === null || v === undefined || (Array.isArray(v) && !v.length)) delete datos[k];
        });
        if (datos.seccion === 'masculino') delete datos.seccion;
        if (datos.orden === 'recientes') delete datos.orden;

        router.get('/', datos, { preserveState: true, preserveScroll: true, replace: true });
    };

    // La búsqueda espera a que dejes de escribir (300 ms) antes de pedir resultados.
    useEffect(() => {
        if (primeraVez.current) {
            primeraVez.current = false;
            return;
        }
        const t = setTimeout(() => pedir({ q: texto }), 300);
        return () => clearTimeout(t);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [texto]);

    const comps = filtros.comp ?? [];
    const alternarComp = (nombre) => pedir({ comp: comps.includes(nombre) ? comps.filter((c) => c !== nombre) : [...comps, nombre] });

    const hayFiltros = Boolean(filtros.q || comps.length || filtros.donde || filtros.mes);
    const quitarFiltros = () => {
        setTexto('');
        router.get('/', filtros.seccion !== 'masculino' ? { seccion: filtros.seccion } : {}, { preserveState: true, replace: true });
    };

    // Agrupamos los partidos de esta página por día, como en las webs de resultados.
    const dias = useMemo(() => {
        const grupos = [];
        for (const p of partidos.data) {
            const ultimo = grupos.at(-1);
            // Agrupamos por el día en que viste el partido.
            const dia = p.fechaVisto ?? p.fecha;
            if (ultimo && ultimo.fecha === dia) ultimo.partidos.push(p);
            else grupos.push({ fecha: dia, partidos: [p] });
        }
        return grupos;
    }, [partidos.data]);

    return (
        <>
            <Head title="Partidos" />

            <section className="envoltorio resumen" aria-label="Resumen de la temporada">
                <Cifra n={resumen.partidos} texto={resumen.partidos === 1 ? 'partido visto' : 'partidos vistos'} />
                <Cifra n={resumen.estadio} texto="en el estadio" />
                <Cifra n={resumen.goles} texto="goles" />
                <Cifra n={resumen.competiciones} texto={resumen.competiciones === 1 ? 'competición' : 'competiciones'} />
                {resumen.equipoMasVisto && (
                    <p className="resumen-frase">
                        El equipo que más has visto es el <strong>{resumen.equipoMasVisto}</strong>, {plural(resumen.vecesEquipoMasVisto, 'vez', 'veces')}.
                    </p>
                )}
            </section>

            <div className="envoltorio portada">
                <aside className={`filtros${filtrosAbiertos ? ' abiertos' : ''}`} aria-label="Filtros">
                    <div className="filtros-cabecera">
                        <h2>Filtros</h2>
                        <button type="button" className="boton boton-borde filtros-boton" aria-expanded={filtrosAbiertos} aria-controls="filtros-cuerpo" onClick={() => setFiltrosAbiertos((v) => !v)}>
                            {filtrosAbiertos ? 'Ocultar filtros' : hayFiltros ? 'Filtros activos' : 'Mostrar filtros'}
                        </button>
                    </div>

                    <div className="filtros-cuerpo" id="filtros-cuerpo">
                        <div className="segmentos" role="group" aria-label="Sección">
                            {['masculino', 'femenino'].map((s) => (
                                <button key={s} type="button" aria-pressed={filtros.seccion === s} onClick={() => pedir({ seccion: s, comp: [], page: undefined })}>
                                    {s === 'masculino' ? 'Masculino' : 'Femenino'}
                                    <span className="cuenta">{secciones[s]}</span>
                                </button>
                            ))}
                        </div>

                        <label className="campo">
                            Buscar equipo
                            <input type="search" value={texto} onChange={(e) => setTexto(e.target.value)} placeholder="Por ejemplo, Sanluqueño" autoComplete="off" />
                        </label>

                        <fieldset className="campo">
                            <legend>Competición</legend>
                            {opciones.competiciones.length ? (
                                <div className="lista-comp">
                                    {opciones.competiciones.map((c) => (
                                        <button key={c.nombre} type="button" className="opcion-comp" aria-pressed={comps.includes(c.nombre)} onClick={() => alternarComp(c.nombre)}>
                                            <InsigniaCompeticion nombre={c.nombre} abreviatura={c.abreviatura} url={c.escudo} tam={26} />
                                            <span className="opcion-nombre">{c.nombre}</span>
                                            <span className="cuenta">{c.total}</span>
                                        </button>
                                    ))}
                                </div>
                            ) : (
                                <p className="tenue">Todavía no hay partidos en esta sección.</p>
                            )}
                        </fieldset>

                        <label className="campo">
                            Dónde lo viste
                            <select value={filtros.donde ?? ''} onChange={(e) => pedir({ donde: e.target.value })}>
                                <option value="">En cualquier sitio</option>
                                {opciones.donde.map((d) => (
                                    <option key={d.nombre} value={d.nombre}>
                                        {d.nombre === 'Estadio' ? 'En el estadio' : d.nombre === 'Casa' ? 'En casa' : d.nombre} ({d.total})
                                    </option>
                                ))}
                            </select>
                        </label>

                        <label className="campo">
                            Mes
                            <select value={filtros.mes ?? ''} onChange={(e) => pedir({ mes: e.target.value })}>
                                <option value="">Toda la temporada</option>
                                {opciones.meses.map((m) => (
                                    <option key={m} value={m}>
                                        {nombreMes(m)}
                                    </option>
                                ))}
                            </select>
                        </label>

                        <label className="campo">
                            Orden
                            <select value={filtros.orden} onChange={(e) => pedir({ orden: e.target.value })}>
                                <option value="recientes">Más recientes primero</option>
                                <option value="antiguos">Más antiguos primero</option>
                            </select>
                        </label>

                        {hayFiltros && (
                            <button type="button" className="enlace" onClick={quitarFiltros}>
                                Quitar todos los filtros
                            </button>
                        )}
                    </div>
                </aside>

                <main aria-labelledby="titulo-lista">
                    <div className="lista-cabecera">
                        <h1 id="titulo-lista">Partidos</h1>
                        {partidos.total > 0 && (
                            <span className="tenue cifras">
                                {partidos.from}–{partidos.to} de {partidos.total}
                            </span>
                        )}
                    </div>

                    {dias.length === 0 ? (
                        <div className="vacio">
                            <p>Ningún partido coincide con estos filtros.</p>
                            {hayFiltros && (
                                <button type="button" className="boton" onClick={quitarFiltros}>
                                    Quitar filtros
                                </button>
                            )}
                        </div>
                    ) : (
                        dias.map((d) => (
                            <section key={d.fecha} className="dia" aria-label={diaCompleto(d.fecha)}>
                                <h2 className="dia-titulo">
                                    {diaCompleto(d.fecha)}
                                    {d.partidos.length > 1 && <span>{d.partidos.length} partidos</span>}
                                </h2>
                                <ul className="dia-lista">
                                    {d.partidos.map((p) => (
                                        <li key={p.id}>
                                            <FilaPartido partido={p} />
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        ))
                    )}

                    <Paginacion pagina={partidos} />
                </main>
            </div>
        </>
    );
}

function Cifra({ n, texto }) {
    return (
        <p className="cifra">
            <b>{n}</b> {texto}
        </p>
    );
}

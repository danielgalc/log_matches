import { Head, router, usePage, useRemember } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Escudo from '../../Components/Escudo';
import InsigniaCompeticion from '../../Components/InsigniaCompeticion';
import { plural } from '../../lib/formato';

const HOJA_ESCUDOS = 'https://docs.google.com/spreadsheets/d/1syc91MUW1sihhmO2XpK5tYOBxXSjqN3xpq54SFkZtLg/edit#gid=777000001';

/**
 * Escudos de equipos y competiciones. Props de EscudoController@index.
 *
 * A la izquierda, un menú de países y ligas (como el de Flashscore); a la
 * derecha, los equipos de lo que hayas elegido. Todo se filtra aquí, en el
 * navegador: la lista completa ya ha llegado en las props, así que cambiar de
 * liga no hace ninguna petición al servidor.
 *
 * Cada fila permite subir un archivo o pegar un enlace. Las dos cosas van al
 * mismo POST /escudos: con un File, Inertia lo envía como multipart/form-data;
 * con un enlace, Laravel descarga la imagen y la guarda igual que un archivo.
 */
export default function Index({ equipos, competiciones, paises = [], europa = [] }) {
    const { errors } = usePage().props;
    // useRemember guarda el estado en el historial del navegador: si vas a un
    // partido y vuelves con «Atrás», sigues en la misma liga.
    const [vista, setVista] = useRemember({ tipo: 'log' }, 'Escudos/vista');
    const [filtro, setFiltro] = useState('');
    const [soloSinEscudo, setSoloSinEscudo] = useState(false);
    const [ocupado, setOcupado] = useState(null);
    // Fila en la que se ha pulsado «Pegar enlace» (solo una abierta a la vez).
    const [conEnlace, setConEnlace] = useState(null);

    const guardar = (tipo, nombre, datos) => {
        router.post('/escudos', { tipo, nombre, ...datos }, {
            preserveScroll: true,
            onStart: () => setOcupado(`${tipo}:${nombre}`),
            onSuccess: () => setConEnlace(null),
            onFinish: () => setOcupado(null),
        });
    };

    const seleccionar = (v) => {
        setVista(v);
        setFiltro('');
        setConEnlace(null);
    };

    const pasa = (e) => !soloSinEscudo || !e.escudo;
    const contar = (v) => (v.tipo === 'competiciones' ? competiciones.filter(pasa).length : equiposDe(equipos, v).filter(pasa).length);

    const texto = filtro.trim().toLowerCase();

    const fila = (tipo, elemento, vista, extra = {}) => {
        const clave = `${tipo}:${elemento.nombre}`;
        return (
            <FilaEscudo
                key={clave}
                tipo={tipo}
                elemento={elemento}
                vista={vista}
                ocupado={ocupado === clave}
                abierta={conEnlace === clave}
                error={conEnlace === clave ? errors?.url : null}
                onAbrir={() => setConEnlace(conEnlace === clave ? null : clave)}
                onGuardar={guardar}
                {...extra}
            />
        );
    };

    const filaEquipo = (e, mostrarPais, ocultar) => fila('equipo', e, <Escudo nombre={e.nombre} url={e.escudo} tam={40} />, { mostrarPais, ocultar });
    // ocultar: la liga que ya dice el título, para no repetirla en cada fila.
    const lista = (items, mostrarPais = false, ocultar = null) =>
        items.length > 0 ? (
            <ul className="tabla-escudos">{items.map((e) => filaEquipo(e, mostrarPais, ocultar))}</ul>
        ) : (
            <p className="tenue">{soloSinEscudo ? 'Aquí ya tienen escudo todos.' : 'No hay equipos aquí.'}</p>
        );

    // Lo que se ve a la derecha.
    let contenido;
    if (texto) {
        const encontrados = equipos.filter((e) => e.nombre.toLowerCase().includes(texto) && pasa(e));
        contenido = (
            <>
                <Cabecera titulo={`Resultados para «${filtro.trim()}»`} detalle={resumen(encontrados)} />
                {lista(encontrados, true)}
            </>
        );
    } else if (vista.tipo === 'competiciones') {
        const visibles = competiciones.filter(pasa);
        contenido = (
            <>
                <Cabecera titulo="Competiciones" detalle={resumen(visibles, 'competición', 'competiciones')} />
                {visibles.length > 0 ? (
                    <ul className="tabla-escudos">
                        {visibles.map((c) => fila('competicion', c, <InsigniaCompeticion nombre={c.nombre} abreviatura={c.abreviatura} url={c.escudo} tam={40} />))}
                    </ul>
                ) : (
                    <p className="tenue">Todas las competiciones tienen escudo.</p>
                )}
            </>
        );
    } else if (vista.tipo === 'pais' && !vista.liga) {
        // País entero: un bloque por liga, en el orden de la hoja.
        const pais = paises.find((p) => p.nombre === vista.pais);
        const bloques = [
            ...(pais?.ligas ?? []).map((l) => ({ liga: l, items: equiposDe(equipos, { ...vista, liga: l.nombre }).filter(pasa) })),
            { liga: null, items: equiposDe(equipos, { ...vista, liga: OTROS }).filter(pasa) },
        ].filter((b) => b.items.length > 0);
        const todos = equiposDe(equipos, vista).filter(pasa);
        contenido = (
            <>
                <Cabecera titulo={vista.pais ?? 'Sin país'} detalle={resumen(todos)} />
                {bloques.length === 0 && lista([])}
                {bloques.map(({ liga, items }) => (
                    <section key={liga?.nombre ?? OTROS} className="bloque-liga" aria-label={liga?.nombre ?? 'Otros equipos'}>
                        {(liga || bloques.length > 1) && (
                            <h3>
                                {liga && <InsigniaCompeticion nombre={liga.competicion} abreviatura={liga.abreviatura} url={liga.escudo} tam={24} />}
                                {liga?.nombre ?? 'Otros equipos'}
                                <span className="tenue">{items.length}</span>
                            </h3>
                        )}
                        {lista(items, false, liga?.nombre)}
                    </section>
                ))}
            </>
        );
    } else {
        // En tu log, una liga de un país o una competición europea.
        const items = equiposDe(equipos, vista).filter(pasa);
        const liga = vista.liga && vista.liga !== OTROS ? [...europa, ...paises.flatMap((p) => p.ligas)].find((l) => l.nombre === vista.liga) : null;
        const titulo = vista.tipo === 'log' ? 'En tu log' : vista.liga === OTROS ? 'Otros equipos' : vista.liga;
        const delante = vista.tipo === 'pais' ? `${vista.pais ?? 'Sin país'}${vista.liga === OTROS ? ', sin liga en la hoja' : ''}` : null;
        contenido = (
            <>
                <Cabecera
                    titulo={titulo}
                    detalle={[delante, resumen(items)].filter(Boolean).join(', ')}
                    insignia={liga && <InsigniaCompeticion nombre={liga.competicion} abreviatura={liga.abreviatura} url={liga.escudo} tam={44} />}
                />
                {lista(items, vista.tipo !== 'pais', vista.liga)}
            </>
        );
    }

    return (
        <>
            <Head title="Escudos" />
            <div className="envoltorio escudos">
                <h1>Escudos</h1>
                <p className="escudos-intro">
                    Para cada equipo puedes subir el archivo o pegar el enlace de la imagen; con un enlace, la web descarga la imagen y la guarda en tu ordenador. También puedes apuntar los enlaces, las ligas y el país en la pestaña{' '}
                    <a href={HOJA_ESCUDOS} target="_blank" rel="noreferrer">
                        Escudos
                    </a>{' '}
                    de tu hoja. Si un equipo tiene las dos cosas, manda lo guardado aquí. Sin ninguna, se muestra un escudo provisional con sus iniciales.
                </p>
                {errors?.archivo && (
                    <p className="error" role="alert">
                        {errors.archivo}
                    </p>
                )}

                <div className="escudos-filtros">
                    <label className="campo">
                        Buscar en todos los equipos
                        <input type="search" value={filtro} onChange={(e) => setFiltro(e.target.value)} autoComplete="off" />
                    </label>
                    <label className="casilla">
                        <input type="checkbox" checked={soloSinEscudo} onChange={(e) => setSoloSinEscudo(e.target.checked)} />
                        Solo los que no tienen escudo
                    </label>
                </div>

                <div className="escudos-cuerpo">
                    <MenuEscudos vista={texto ? null : vista} paises={paises} europa={europa} contar={contar} atenuar={soloSinEscudo} onElegir={seleccionar} />
                    <div className="escudos-contenido">{contenido}</div>
                </div>
            </div>
        </>
    );
}

// Valor de «liga» para los equipos de un país que no tienen liga en la hoja.
const OTROS = '__otros';

/**
 * Equipos de una vista del menú:
 * { tipo: 'log' } | { tipo: 'europa', liga } | { tipo: 'pais', pais, liga? }
 */
function equiposDe(equipos, v) {
    switch (v.tipo) {
        case 'log':
            return equipos.filter((e) => e.veces > 0);
        case 'europa':
            return equipos.filter((e) => e.europeas.includes(v.liga));
        case 'pais':
            return equipos.filter(
                (e) => (e.pais ?? null) === (v.pais ?? null) && (!v.liga || (v.liga === OTROS ? e.ligas.length === 0 : e.ligas.includes(v.liga))),
            );
        default:
            return [];
    }
}

// «Segunda Federación (Grupo II)»: el grupo no se parte en dos líneas.
const sinCortar = (texto) => texto.replace(/\(([^)]*)\)$/, (_, g) => `(${g.replace(/ /g, '\u00a0')})`);

const mismaVista = (a, b) => !!a && a.tipo === b.tipo && (a.pais ?? null) === (b.pais ?? null) && (a.liga ?? null) === (b.liga ?? null);

function resumen(items, uno = 'equipo', varios = 'equipos') {
    const sin = items.filter((e) => !e.escudo).length;
    if (items.length === 0) return `Ningún ${uno}`;
    return plural(items.length, uno, varios) + (sin ? `, ${sin} sin escudo` : ', todos con escudo');
}

function Cabecera({ titulo, detalle, insignia = null }) {
    return (
        <div className="vista-cabecera">
            {insignia}
            <div>
                <h2>{titulo}</h2>
                <p>{detalle}</p>
            </div>
        </div>
    );
}

/**
 * Menú de países y ligas. En pantallas estrechas se convierte en un desplegable
 * (los dos están en el HTML y el CSS enseña uno u otro).
 */
function MenuEscudos({ vista, paises, europa, contar, atenuar, onElegir }) {
    const opcion = (v, texto, insignia = null) => {
        const n = contar(v);
        return (
            <button
                type="button"
                className={`menu-item${atenuar && n === 0 ? ' vacio' : ''}`}
                aria-current={mismaVista(vista, v) ? 'true' : undefined}
                onClick={() => onElegir(v)}
            >
                {insignia}
                <span className="menu-item-nombre">{sinCortar(texto)}</span>
                <span className="cuenta">{n}</span>
            </button>
        );
    };
    const insignia = (l) => <InsigniaCompeticion nombre={l.competicion} abreviatura={l.abreviatura} url={l.escudo} tam={20} />;

    // Desplegable para móvil: cada opción lleva su vista en JSON.
    const opciones = [
        { grupo: null, items: [[{ tipo: 'log' }, 'En tu log'], [{ tipo: 'competiciones' }, 'Competiciones']] },
        europa.length > 0 && { grupo: 'Competiciones europeas', items: europa.map((l) => [{ tipo: 'europa', liga: l.nombre }, l.nombre]) },
        ...paises.map((p) => ({
            grupo: p.nombre ?? 'Sin país',
            items: [
                [{ tipo: 'pais', pais: p.nombre }, `Todo ${p.nombre ?? 'sin país'}`],
                ...p.ligas.map((l) => [{ tipo: 'pais', pais: p.nombre, liga: l.nombre }, l.nombre]),
                ...(p.hayOtros && p.ligas.length > 0 ? [[{ tipo: 'pais', pais: p.nombre, liga: OTROS }, 'Otros equipos']] : []),
            ],
        })),
    ].filter(Boolean);
    const valor = (v) => JSON.stringify({ tipo: v.tipo, pais: v.pais ?? null, liga: v.liga ?? null });
    const elegida = vista ? valor(vista) : '';

    return (
        <>
            <label className="campo selector-vista">
                Ver
                <select value={elegida} onChange={(e) => e.target.value && onElegir(JSON.parse(e.target.value))}>
                    {!vista && <option value="">Resultados de la búsqueda</option>}
                    {opciones.map(({ grupo, items }) => {
                        const os = items.map(([v, t]) => (
                            <option key={valor(v)} value={valor(v)}>
                                {t} ({contar(v)})
                            </option>
                        ));
                        return grupo ? (
                            <optgroup key={grupo} label={grupo}>
                                {os}
                            </optgroup>
                        ) : (
                            os
                        );
                    })}
                </select>
            </label>

            <nav className="menu-escudos" aria-label="Países y ligas">
                <ul>
                    <li>{opcion({ tipo: 'log' }, 'En tu log')}</li>
                    <li>{opcion({ tipo: 'competiciones' }, 'Competiciones')}</li>
                </ul>

                {europa.length > 0 && (
                    <>
                        <h3>Competiciones europeas</h3>
                        <ul>
                            {europa.map((l) => (
                                <li key={l.nombre}>{opcion({ tipo: 'europa', liga: l.nombre }, l.nombre, insignia(l))}</li>
                            ))}
                        </ul>
                    </>
                )}

                <h3>Países</h3>
                <ul>
                    {paises.map((p) => {
                        // Las ligas solo se despliegan en el país elegido.
                        const abierto = vista?.tipo === 'pais' && (vista.pais ?? null) === p.nombre;
                        return (
                            <li key={p.nombre ?? '__sin'}>
                                {opcion({ tipo: 'pais', pais: p.nombre }, p.nombre ?? 'Sin país')}
                                {abierto && p.ligas.length > 0 && (
                                    <ul className="menu-ligas">
                                        {p.ligas.map((l) => (
                                            <li key={l.nombre}>{opcion({ tipo: 'pais', pais: p.nombre, liga: l.nombre }, l.nombre, insignia(l))}</li>
                                        ))}
                                        {p.hayOtros && <li>{opcion({ tipo: 'pais', pais: p.nombre, liga: OTROS }, 'Otros equipos')}</li>}
                                    </ul>
                                )}
                            </li>
                        );
                    })}
                </ul>
            </nav>
        </>
    );
}

function FilaEscudo({ tipo, elemento, vista, ocupado, abierta, error, onAbrir, onGuardar, mostrarPais = false, ocultar = null }) {
    const id = `escudo-${tipo}-${elemento.nombre.replace(/\W+/g, '-')}`;
    // País (si hace falta) y competiciones, sin la que ya se ve en el título.
    const otras = [mostrarPais && elemento.pais, ...(elemento.competiciones ?? []).filter((c) => c !== ocultar)].filter(Boolean);
    // Si ya tiene un enlace (pegado aquí o de la hoja), aparece en el campo.
    const [enlace, setEnlace] = useState(elemento.enlace ?? '');
    // Cuando el servidor devuelve un enlace nuevo (al guardar o sincronizar), lo reflejamos.
    useEffect(() => setEnlace(elemento.enlace ?? ''), [elemento.enlace]);

    const enviarEnlace = (e) => {
        e.preventDefault();
        if (enlace.trim()) onGuardar(tipo, elemento.nombre, { url: enlace.trim() });
    };

    return (
        <li className="fila-escudo">
            <div className="fila-escudo-principal">
                {vista}
                <span className="fila-escudo-nombre">
                    {elemento.nombre}
                    <small>
                        {elemento.veces > 0 ? plural(elemento.veces, 'partido', 'partidos') : 'Sin partidos en tu log'}
                        {elemento.origen === 'hoja' && ', enlace de la hoja'}
                        {elemento.origen === 'subido' && ', guardado en local'}
                        {otras.length > 0 && (
                            <span className="fila-escudo-comps">{otras.join(', ')}</span>
                        )}
                    </small>
                </span>
                <span className="fila-escudo-acciones">
                    {ocupado ? (
                        <span className="tenue">Guardando…</span>
                    ) : (
                        <>
                            <input
                                id={`${id}-archivo`}
                                type="file"
                                accept=".png,.jpg,.jpeg,.webp,.svg"
                                className="oculto"
                                onChange={(ev) => {
                                    const archivo = ev.target.files?.[0];
                                    if (archivo) onGuardar(tipo, elemento.nombre, { archivo });
                                    ev.target.value = '';
                                }}
                            />
                            <label htmlFor={`${id}-archivo`} className="boton boton-borde boton-peque">
                                Subir archivo
                            </label>
                            <button type="button" className="boton boton-borde boton-peque" aria-expanded={abierta} aria-controls={`${id}-enlace`} onClick={onAbrir}>
                                Pegar enlace
                            </button>
                        </>
                    )}
                </span>
            </div>

            {abierta && (
                <form id={`${id}-enlace`} className="form-enlace" onSubmit={enviarEnlace}>
                    <label className="campo">
                        Enlace de la imagen
                        <input type="url" value={enlace} onChange={(e) => setEnlace(e.target.value)} placeholder="https://…/escudo.png" autoFocus required />
                    </label>
                    <button type="submit" className="boton boton-peque" disabled={ocupado}>
                        Guardar escudo
                    </button>
                    {error && (
                        <p className="error" role="alert">
                            {error}
                        </p>
                    )}
                </form>
            )}
        </li>
    );
}

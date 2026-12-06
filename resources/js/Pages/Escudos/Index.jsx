import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Escudo from '../../Components/Escudo';
import InsigniaCompeticion from '../../Components/InsigniaCompeticion';
import { plural } from '../../lib/formato';

const HOJA_ESCUDOS = 'https://docs.google.com/spreadsheets/d/1syc91MUW1sihhmO2XpK5tYOBxXSjqN3xpq54SFkZtLg/edit#gid=777000001';

/**
 * Escudos de equipos y competiciones. Props de EscudoController@index.
 *
 * Cada fila permite subir un archivo o pegar un enlace. Las dos cosas van al
 * mismo POST /escudos: con un File, Inertia lo envía como multipart/form-data;
 * con un enlace, Laravel descarga la imagen y la guarda igual que un archivo.
 */
export default function Index({ equipos, competiciones }) {
    const { errors } = usePage().props;
    const [filtro, setFiltro] = useState('');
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

    const quitar = (id) => router.delete(`/escudos/${id}`, { preserveScroll: true });

    const visibles = equipos.filter((e) => e.nombre.toLowerCase().includes(filtro.trim().toLowerCase()));
    const sinEscudo = equipos.filter((e) => !e.escudo).length;

    const fila = (tipo, elemento, vista) => {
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
                onQuitar={quitar}
            />
        );
    };

    return (
        <>
            <Head title="Escudos" />
            <div className="envoltorio escudos">
                <h1>Escudos</h1>
                <p className="escudos-intro">
                    Para cada equipo puedes subir el archivo o pegar el enlace de la imagen; con un enlace, la web descarga la imagen y la guarda en tu ordenador. También puedes apuntar los enlaces en la pestaña{' '}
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

                <section aria-labelledby="titulo-competiciones">
                    <h2 id="titulo-competiciones">Competiciones</h2>
                    <ul className="tabla-escudos">
                        {competiciones.map((c) => fila('competicion', c, <InsigniaCompeticion nombre={c.nombre} abreviatura={c.abreviatura} url={c.escudo} tam={40} />))}
                    </ul>
                </section>

                <section aria-labelledby="titulo-equipos">
                    <div className="escudos-cabecera">
                        <h2 id="titulo-equipos">Equipos</h2>
                        <span className="tenue">{sinEscudo ? `${plural(sinEscudo, 'equipo', 'equipos')} sin escudo` : 'Todos tienen escudo'}</span>
                    </div>
                    <label className="campo escudos-buscar">
                        Buscar equipo
                        <input type="search" value={filtro} onChange={(e) => setFiltro(e.target.value)} autoComplete="off" />
                    </label>
                    <ul className="tabla-escudos">{visibles.map((e) => fila('equipo', e, <Escudo nombre={e.nombre} url={e.escudo} tam={40} />))}</ul>
                    {visibles.length === 0 && <p className="tenue">Ningún equipo se llama así.</p>}
                </section>
            </div>
        </>
    );
}

function FilaEscudo({ tipo, elemento, vista, ocupado, abierta, error, onAbrir, onGuardar, onQuitar }) {
    const id = `escudo-${tipo}-${elemento.nombre.replace(/\W+/g, '-')}`;
    const [enlace, setEnlace] = useState('');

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
                        {plural(elemento.veces, 'partido', 'partidos')}
                        {elemento.origen === 'hoja' && ', enlace de la hoja'}
                        {elemento.origen === 'subido' && ', guardado en local'}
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
                            {elemento.origen === 'subido' && (
                                <button type="button" className="enlace enlace-peligro" onClick={() => onQuitar(elemento.escudoId)}>
                                    Quitar
                                </button>
                            )}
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

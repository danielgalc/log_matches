import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Escudo from '../../Components/Escudo';
import InsigniaCompeticion from '../../Components/InsigniaCompeticion';
import { plural } from '../../lib/formato';

const HOJA_ESCUDOS = 'https://docs.google.com/spreadsheets/d/1syc91MUW1sihhmO2XpK5tYOBxXSjqN3xpq54SFkZtLg/edit#gid=777000001';

/**
 * Subida de escudos. Props de EscudoController@index.
 *
 * Al elegir un archivo lo mandamos con router.post: como lleva un File,
 * Inertia lo envía como multipart/form-data sin que tengamos que hacer nada.
 */
export default function Index({ equipos, competiciones }) {
    const { errors } = usePage().props;
    const [filtro, setFiltro] = useState('');
    const [subiendo, setSubiendo] = useState(null);

    const subir = (tipo, nombre, archivo) => {
        if (!archivo) return;
        router.post('/escudos', { tipo, nombre, archivo }, {
            preserveScroll: true,
            onStart: () => setSubiendo(`${tipo}:${nombre}`),
            onFinish: () => setSubiendo(null),
        });
    };

    const quitar = (id) => router.delete(`/escudos/${id}`, { preserveScroll: true });

    const visibles = equipos.filter((e) => e.nombre.toLowerCase().includes(filtro.trim().toLowerCase()));
    const sinEscudo = equipos.filter((e) => !e.escudo).length;

    return (
        <>
            <Head title="Escudos" />
            <div className="envoltorio escudos">
                <h1>Escudos</h1>
                <p className="escudos-intro">
                    Hay dos formas de poner un escudo. La más cómoda es pegar el enlace de la imagen en la pestaña{' '}
                    <a href={HOJA_ESCUDOS} target="_blank" rel="noreferrer">
                        Escudos
                    </a>{' '}
                    de tu hoja y pulsar «Actualizar desde la hoja». La otra es subir aquí el archivo (PNG, SVG, JPG o WebP, hasta 2 MB); si un equipo tiene las dos, manda el archivo. Sin ninguna, se muestra un escudo provisional con sus iniciales.
                </p>
                {errors?.archivo && (
                    <p className="error" role="alert">
                        {errors.archivo}
                    </p>
                )}

                <section aria-labelledby="titulo-competiciones">
                    <h2 id="titulo-competiciones">Competiciones</h2>
                    <ul className="tabla-escudos">
                        {competiciones.map((c) => (
                            <FilaEscudo
                                key={c.nombre}
                                tipo="competicion"
                                elemento={c}
                                vista={<InsigniaCompeticion nombre={c.nombre} abreviatura={c.abreviatura} url={c.escudo} tam={40} />}
                                ocupado={subiendo === `competicion:${c.nombre}`}
                                onSubir={subir}
                                onQuitar={quitar}
                            />
                        ))}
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
                    <ul className="tabla-escudos">
                        {visibles.map((e) => (
                            <FilaEscudo
                                key={e.nombre}
                                tipo="equipo"
                                elemento={e}
                                vista={<Escudo nombre={e.nombre} url={e.escudo} tam={40} />}
                                ocupado={subiendo === `equipo:${e.nombre}`}
                                onSubir={subir}
                                onQuitar={quitar}
                            />
                        ))}
                    </ul>
                    {visibles.length === 0 && <p className="tenue">Ningún equipo se llama así.</p>}
                </section>
            </div>
        </>
    );
}

function FilaEscudo({ tipo, elemento, vista, ocupado, onSubir, onQuitar }) {
    const id = `archivo-${tipo}-${elemento.nombre.replace(/\W+/g, '-')}`;

    return (
        <li className="fila-escudo">
            {vista}
            <span className="fila-escudo-nombre">
                {elemento.nombre}
                <small>
                    {plural(elemento.veces, 'partido', 'partidos')}
                    {elemento.origen === 'hoja' && ', escudo enlazado desde la hoja'}
                    {elemento.origen === 'subido' && ', archivo subido'}
                </small>
            </span>
            <input
                id={id}
                type="file"
                accept=".png,.jpg,.jpeg,.webp,.svg"
                className="oculto"
                onChange={(ev) => {
                    onSubir(tipo, elemento.nombre, ev.target.files?.[0]);
                    ev.target.value = '';
                }}
            />
            <label htmlFor={id} className="boton boton-borde boton-peque">
                {ocupado ? 'Subiendo…' : elemento.origen === 'subido' ? 'Cambiar archivo' : 'Subir archivo'}
            </label>
            {elemento.origen === 'subido' && (
                <button type="button" className="enlace enlace-peligro" onClick={() => onQuitar(elemento.escudoId)}>
                    Quitar archivo
                </button>
            )}
        </li>
    );
}

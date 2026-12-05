import { Link, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { IconoRefrescar } from '../Components/Iconos';
import { haceCuanto } from '../lib/formato';

/**
 * Marco común: cabecera, avisos y pie.
 * `usePage().props` trae lo que comparte HandleInertiaRequests::share() en el servidor.
 */
export default function AppLayout({ children }) {
    const { props, url } = usePage();
    const { flash, ultimaSincronizacion: sinc } = props;
    const [actualizando, setActualizando] = useState(false);
    const [aviso, setAviso] = useState(null);

    // Cada vez que llega un mensaje nuevo del servidor lo mostramos.
    useEffect(() => {
        setAviso(flash?.error ? { tipo: 'error', texto: flash.error } : flash?.ok ? { tipo: 'ok', texto: flash.ok } : null);
    }, [flash?.ok, flash?.error]);

    const actualizar = () => {
        router.post('/sincronizar', {}, {
            preserveScroll: true,
            onStart: () => setActualizando(true),
            onFinish: () => setActualizando(false),
        });
    };

    const enEscudos = url.startsWith('/escudos');

    return (
        <>
            <a href="#contenido" className="saltar">
                Saltar al contenido
            </a>
            <header className="cabecera">
                <div className="envoltorio cabecera-fila">
                    <Link href="/" className="marca">
                        Log de partidos
                    </Link>

                    <nav className="menu" aria-label="Secciones">
                        <Link href="/" aria-current={!enEscudos ? 'page' : undefined}>
                            Partidos
                        </Link>
                        <Link href="/escudos" aria-current={enEscudos ? 'page' : undefined}>
                            Escudos
                        </Link>
                    </nav>

                    <div className="sinc">
                        <EstadoSinc sinc={sinc} />
                        <button type="button" className="boton boton-borde" onClick={actualizar} disabled={actualizando}>
                            <IconoRefrescar className={actualizando ? 'girando' : undefined} />
                            {actualizando ? 'Leyendo la hoja…' : 'Actualizar desde la hoja'}
                        </button>
                    </div>
                </div>
            </header>

            {aviso && (
                <div className={`aviso aviso-${aviso.tipo}`} role={aviso.tipo === 'error' ? 'alert' : 'status'}>
                    <div className="envoltorio aviso-fila">
                        <p>{aviso.texto}</p>
                        <button type="button" className="aviso-cerrar" onClick={() => setAviso(null)}>
                            Cerrar
                        </button>
                    </div>
                </div>
            )}

            <div id="contenido">{children}</div>

            <footer className="envoltorio pie">
                <p>
                    Los datos salen de tu hoja{' '}
                    <a href="https://docs.google.com/spreadsheets/d/1syc91MUW1sihhmO2XpK5tYOBxXSjqN3xpq54SFkZtLg/edit" target="_blank" rel="noreferrer">
                        Log_Partidos
                    </a>
                    . La fila de ejemplo de la plantilla no se cuenta.
                </p>
            </footer>
        </>
    );
}

function EstadoSinc({ sinc }) {
    if (!sinc) return <span className="sinc-texto">Aún no hay datos cargados</span>;
    if (!sinc.correcta) return <span className="sinc-texto sinc-fallo">La última actualización falló</span>;
    if (sinc.origen === 'copia') return <span className="sinc-texto">Datos de la copia incluida</span>;
    return <span className="sinc-texto">Actualizado {haceCuanto(sinc.cuando)}</span>;
}

import { Link } from '@inertiajs/react';
import { IconoFlecha } from './Iconos';

/**
 * Paginación numerada a partir del paginador de Laravel.
 *
 * `paginate()->withQueryString()` ya nos da en `links` la URL de cada página
 * con los filtros incluidos. El primer y el último elemento de `links` son
 * «anterior» y «siguiente»; los quitamos y ponemos los nuestros.
 */
export default function Paginacion({ pagina }) {
    if (pagina.last_page < 2) return null;

    const numeros = pagina.links.slice(1, -1);
    const opciones = { preserveScroll: false, preserveState: true };

    return (
        <nav className="paginacion" aria-label="Paginación">
            <Boton url={pagina.prev_page_url} etiqueta="Página anterior" opciones={opciones}>
                <IconoFlecha dir="izq" />
                <span className="pag-texto">Anterior</span>
            </Boton>

            <div className="paginas">
                {numeros.map((l, i) =>
                    l.url === null ? (
                        <span key={`hueco-${i}`} className="pag-hueco">
                            …
                        </span>
                    ) : (
                        <Link key={l.url} href={l.url} className="pag" aria-current={l.active ? 'page' : undefined} aria-label={`Página ${l.label}`} {...opciones}>
                            {l.label}
                        </Link>
                    ),
                )}
            </div>

            <Boton url={pagina.next_page_url} etiqueta="Página siguiente" opciones={opciones}>
                <span className="pag-texto">Siguiente</span>
                <IconoFlecha />
            </Boton>
        </nav>
    );
}

function Boton({ url, etiqueta, opciones, children }) {
    if (!url) {
        return (
            <span className="pag pag-nav" aria-disabled="true" aria-label={etiqueta}>
                {children}
            </span>
        );
    }
    return (
        <Link href={url} className="pag pag-nav" aria-label={etiqueta} {...opciones}>
            {children}
        </Link>
    );
}

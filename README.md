# Log de partidos

Web local para ver el log de partidos que llevas en la hoja de Google **Log_Partidos**: listado con filtros y paginación, ficha de cada partido con cara a cara y últimos partidos de cada equipo, y una página para subir escudos de equipos y competiciones.

Hecha con **Laravel 13 + Inertia 3 + React 19** (Vite 8, SQLite, CSS propio sin Tailwind).

## Puesta en marcha con Laragon

Necesitas PHP 8.3 o superior (Laragon: menú PHP → versión) y Node 20 o superior.

```bash
git clone https://github.com/danielgalc/log_matches.git log-partidos
cd log-partidos
composer run setup
```

`composer run setup` hace todo de una vez: instala dependencias de PHP y de Node, crea el `.env`, la clave, la base de datos SQLite, ejecuta las migraciones, **carga una copia del log con los 38 partidos de hoy** (así ves datos sin conectar nada), enlaza `storage` y compila el frontend.

Abre `http://log-partidos.test` (Laragon crea el dominio solo si la carpeta está en `www`). Si no, `php artisan serve` y entra en `http://127.0.0.1:8000`.

Para trabajar en el frontend con recarga en caliente: `npm run dev` en otra terminal.

## Conectar con Google Sheets

Mientras no lo conectes, la web usa la copia incluida. Para que lea tu hoja de verdad:

1. Entra en [console.cloud.google.com](https://console.cloud.google.com), crea un proyecto (por ejemplo «log-partidos») y activa la **Google Sheets API** (APIs y servicios → Biblioteca).
2. APIs y servicios → Credenciales → Crear credenciales → **Cuenta de servicio**. Ponle un nombre y termina sin darle roles.
3. Entra en la cuenta de servicio → pestaña Claves → Agregar clave → JSON. Se descarga un archivo.
4. Guárdalo en el proyecto como `storage/app/private/google/cuenta-servicio.json` (esa carpeta está en el `.gitignore`, no se sube a GitHub).
5. Abre la hoja Log_Partidos → Compartir → pega el correo de la cuenta de servicio (`algo@tu-proyecto.iam.gserviceaccount.com`, está dentro del JSON como `client_email`) con permiso de **Lector**.
6. Pulsa **Actualizar desde la hoja** en la web, o ejecuta `php artisan partidos:sincronizar`. Lee Masculino, Femenino y la pestaña Escudos.

Para que se actualice sola cada 15 minutos, deja abierta una terminal con `php artisan schedule:work`.

Comandos útiles:

| Comando | Qué hace |
|---|---|
| `php artisan partidos:sincronizar` | Lee Masculino y Femenino de la hoja y reemplaza los partidos locales |
| `php artisan partidos:importar-copia` | Vuelve a cargar la copia de `database/data/copia-log.json` |
| `php artisan migrate:fresh --seed` | Borra la base de datos y la crea de nuevo con la copia |

## Escudos

Hay dos formas de ponerlos, y se pueden mezclar:

1. **Enlaces en la hoja (recomendado).** En Log_Partidos hay una pestaña **Escudos** con estas columnas: Tipo (Equipo o Competición), Nombre, URL del escudo, Vista, Notas, Competiciones y País. La columna Vista enseña el escudo en la propia hoja, así ves al momento si el enlace funciona. Al sincronizar, la web lee esa pestaña.

   La página Escudos agrupa los equipos por país y liga a partir de esa pestaña:
   - **Competiciones** (columna F) son las del equipo, separadas por `;`. Los grupos van entre paréntesis, «Segunda Federación (Grupo IV)», y cada grupo sale como una liga aparte.
   - **País** (columna G) se rellena en cada competición. Las europeas llevan `Europa` y salen en su propio apartado del menú. En un equipo solo hace falta si no tiene liga en la hoja (un danés que solo juega la Conference, por ejemplo); si no, toma el país de su liga.
   - El orden de las ligas en el menú es el de las filas de competición en la hoja: cambia las filas de sitio para cambiarlo.
2. **Archivo subido** desde la página Escudos de la web (PNG, SVG, JPG o WebP, hasta 2 MB). Se guarda en `storage/app/public/escudos`. Si un equipo tiene archivo y enlace, manda el archivo.

El nombre tiene que coincidir con el del log (no importan mayúsculas ni tildes: «Xerez CD» y «xerez cd» son el mismo). Si un enlace deja de funcionar, la web muestra el escudo provisional con las iniciales en vez de una imagen rota.

Para sacar el enlace: abre la imagen del escudo en el navegador (clic derecho → «Abrir imagen en una pestaña nueva») y copia la dirección. Suelen ir bien Wikipedia y Wikimedia Commons (muchos en SVG) para clubes y competiciones conocidos, y las webs de resultados para los equipos regionales. Es mejor un enlace que termine en `.png`, `.svg` o `.webp` que el de una página.

## Cómo funciona (Inertia, paso a paso)

Inertia es el pegamento entre Laravel y React: no hay API REST ni rutas de React. Laravel sigue decidiendo qué página se muestra; React solo la pinta.

1. Entras en `/?comp[]=Copa del Rey&page=2`. La ruta de `routes/web.php` llama a `PartidoController@index`.
2. El controlador filtra (`Partido::filtrar()`, un *scope* del modelo), pagina (`paginate(15)->withQueryString()`) y termina con `Inertia::render('Partidos/Index', [...props])`.
3. En la primera visita Laravel devuelve el HTML de `resources/views/app.blade.php`, con las props en JSON dentro. `resources/js/app.jsx` busca `resources/js/Pages/Partidos/Index.jsx` y lo monta con esas props.
4. Cuando cambias un filtro, React llama a `router.get('/', filtros)`. Inertia hace la petición por XHR, Laravel responde **solo con el JSON** de las props nuevas y React vuelve a pintar sin recargar la página. La URL se actualiza, así que puedes guardar un filtro en favoritos y el botón «atrás» funciona.
5. Lo que necesitan todas las páginas (avisos, fecha de la última sincronización) lo comparte `app/Http/Middleware/HandleInertiaRequests.php` en `share()`.

Dónde está cada cosa:

```
app/
  Http/Controllers/        PartidoController (listado y ficha), EscudoController, SincronizacionController
  Http/Middleware/         HandleInertiaRequests (datos compartidos)
  Models/                  Partido, Escudo, Sincronizacion
  Services/GoogleSheets/   ClienteGoogleSheets: JWT firmado con la cuenta de servicio, sin librerías
  Services/Partidos/       FilaHoja (columna de la hoja → campo) y Sincronizador
  Support/PartidoVista.php Qué campos de cada partido viajan a React
database/data/             Copia del log para el primer arranque
resources/js/
  Pages/                   Una página de React por cada Inertia::render()
  Layouts/AppLayout.jsx    Cabecera, avisos y pie comunes
  Components/              Escudo, Marcador, FilaPartido, Paginacion, iconos...
resources/css/app.css      Todos los estilos y la paleta
```

La hoja es la fuente de verdad: la base de datos local es una caché que se rehace entera en cada sincronización. Los apuntes los sigues haciendo en la hoja.

## Diseño

Las decisiones de diseño, las referencias (webs de resultados) y la lista de cosas que se han evitado para que no parezca hecha por IA están en [DESIGN.md](DESIGN.md).

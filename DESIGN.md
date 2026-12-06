# Diseño

## Idea

La jornada en el panel del estadio. Cada partido es una fila con sus dos escudos y un **marcador oscuro** en el centro. Ese marcador es lo único llamativo; todo lo demás se queda tranquilo para que se lea rápido.

## Referencias

Webs de resultados: FotMob, Sofascore y Flashscore. De ellas viene:

- Partidos agrupados por día, con el día como cabecera y las filas debajo.
- Escudo junto al nombre de cada equipo, el ganador en negrita.
- Marcador en caja de tamaño fijo con números tabulares, para que las filas se alineen.
- Competición a la izquierda de la fila con su logo o abreviatura.
- Ficha con cara a cara y la racha de cada equipo en letras (V, E, D).
- En móvil: equipos apilados y marcador en vertical a la derecha.

## Paleta y letra

| Nombre | Claro | Uso |
|---|---|---|
| Blanco crema | `#F7F3EA` | Fondo |
| Tinta | `#15241B` | Texto, panel del marcador, estados activos |
| Cobalto | `#2346D6` | «En el estadio» y acciones |
| Rojo | `#C2412D` | Solo derrotas y errores |

Big Shoulders Display (estrecha, de rótulo deportivo) para títulos y marcadores, Funnel Sans para el texto. Las dos van dentro del proyecto con @fontsource. La web va siempre en claro, sobre fondo blanco crema.

## Lo que se ha evitado (señales de web hecha por IA)

- Inter como fuente única, y el kit por defecto de shadcn + Lucide + Tailwind (indigo-500).
- Degradados morados o azules, brillos y fondos «aurora».
- Tarjetas dentro de tarjetas y tarjetas idénticas con la misma sombra gris.
- Iconos emoji. Los iconos (estadio, pantalla, diferido) están dibujados para esta web.
- Puntitos de estado de colores sin significado. La sincronización se dice con texto: «Actualizado hace 7 minutos».
- Rótulos en MAYÚSCULAS espaciadas encima de cada título, textos con «·» entre datos, etiquetas en monoespaciada y flechas «→» en los botones.
- Animaciones de entrada en cada sección. Solo gira el icono de actualizar mientras lee la hoja.
- Pastillas de filtro multicolor: las competiciones son una lista con su insignia y el total.
- Textos de relleno: cada texto dice qué es o qué pasa al pulsar.

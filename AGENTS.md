# AGENTS.md · Remake visual de ExitStudio

## 1. Objetivo
Rediseñar **solo la capa visual** de la web pública de ExitStudio (https://exitstudio.es/), estudio de artes plásticas en Linares (Jaén) para personas adultas e infancias.
Estilo: **minimalista moderno**. Idioma de la web: español.

## 2. Stack
- Laravel 12 (PHP ^8.2) + Filament 3.3 (panel de administración)
- Blade + SCSS (`resources/sass`) + JS sin dependencias (`resources/js/studio.js`)
- Vite 7. Tailwind 4 está instalado, pero los estilos de la web se escriben en SCSS

```bash
composer setup   # primera instalación
composer dev     # servidor, cola, logs y Vite (pail requiere la extensión pcntl)
npm run build    # compilar assets
composer test    # tests
```

## 3. Alcance
**Se puede tocar**
- `resources/views/app.blade.php`, `resources/views/layouts/`, `resources/views/ezraStudio/`
- `resources/views/components/picture.blade.php` (solo marcado visual)
- `resources/sass/`, `resources/js/studio.js`

**No tocar sin pedir permiso**
- `app/`, `routes/`, `config/`, `database/`, `tests/`, panel Filament
- `storage/` (las carpetas `*-backup` y `maqueta.html` son copias antiguas: no usarlas como fuente)
- Dependencias de `composer.json` y `package.json`

## 4. Skills

| Skill | Repo | Para qué se usa aquí |
|---|---|---|
| taste-skill (`design-taste-frontend`) | https://github.com/Leonxlnx/taste-skill | Dirección de arte y auditoría de la web actual antes de rediseñar |
| `minimalist-ui` (opcional) | https://github.com/Leonxlnx/taste-skill-classics | Refuerzo del estilo minimalista |
| ui-ux-pro-max | https://github.com/nextlevelbuilder/ui-ux-pro-max-skill | Consulta de UX, jerarquía, tipografía y checklist de entrega |
| impeccable | https://github.com/pbakaus/impeccable | Crítica, auditoría y acabado |

Instalación (cambiar `--ai claude` según el agente):

```bash
npx skills add https://github.com/Leonxlnx/taste-skill --skill "design-taste-frontend"
npx skills add https://github.com/Leonxlnx/taste-skill-classics --skill "minimalist-ui"
npx ui-ux-pro-max-cli init --ai claude
npx impeccable install   # después, dentro del agente: /impeccable init
```

**Si hay conflicto, manda este orden:** petición del usuario > este archivo > `DESIGN.md` > skills.
Ninguna skill puede cambiar la paleta, el stack ni el contenido.

## 5. Color

| Token SCSS | Hex | Uso |
|---|---|---|
| `$color-bg` | `#EAEAE2` | Fondo principal (el "blanco" de la marca) |
| `$color-pink` | `#F4BEE0` | Fondo alterno de secciones completas |
| `$color-red` | `#CA0001` | Titulares, palabra destacada, CTA y bloques compositivos |
| `$color-blue` | `#0211E5` | Titulares, enlaces, foco, líneas, números y pie |
| `$color-ink` | `#141414` | Texto corrido (neutro añadido a la paleta) |

**Ritmo de fondos:** hero crema · aprender rosa · taller crema · visita rosa · talleres crema · galería crema · manifiesto rosa · contacto y pie azul.

**Titulares:** azul por defecto, con la palabra destacada en rojo y cursiva. Sobre rosa, el rojo solo en texto grande (24px o más).

Contraste (WCAG):

| Combinación | Ratio | Permitido |
|---|---|---|
| tinta / crema | 15.2 | Todo |
| tinta / rosa | 11.7 | Todo |
| azul / crema | 7.8 | Todo |
| azul / rosa | 6.0 | Todo |
| blanco / azul | 9.5 | Todo |
| blanco / rojo | 6.0 | Todo (botones) |
| rojo / crema | 4.9 | Todo |
| rojo / rosa | 3.8 | Solo texto grande |
| rojo / azul | 1.6 | **Prohibido** |
| rosa / crema | 1.3 | **Prohibido** como texto o borde informativo |

- Fondos solo crema o rosa (excepción: pie azul). Rojo y azul como acentos, nunca juntos como texto y fondo.
- Sin degradados ni colores nuevos. Se permiten transparencias de la tinta para líneas.
- Definir los tokens en `resources/sass/global/_var.scss` (`_tokens.scss` está vacío de valores). Nada de hex sueltos en los parciales.
- Eliminar terracota, cobalto, ocre y lavanda, y actualizar `theme-color` en `app.blade.php`.

## 6. Estilo
- Mucho aire, rejilla clara, separadores de 1px en lugar de tarjetas con sombra.
- Titulares en serif (Fraunces) en azul, con **una** palabra o frase en cursiva y rojo. Texto en Plus Jakarta Sans.
- Etiquetas pequeñas en mayúsculas para introducir secciones.
- Radios discretos; botones en píldora (primario relleno, secundario con borde).
- Animación mínima y respetando `prefers-reduced-motion`.
- Las fotos y las obras ponen el protagonismo.

## 7. Referencia: https://elsombrerodegoya.com/
Se toma la **estructura y el ritmo**. No se copian textos, imágenes, logo, colores, reseñas ni cifras.

**Tomar**
- Cabecera fija con menú simple, teléfono (si está en el panel) y CTA destacado
- Hero: titular grande, texto breve, dos botones (reservar y horarios)
- Bloque a dos columnas: titular y texto a la izquierda, lista numerada con líneas a la derecha (qué vas a aprender)
- Bloque del taller: foto grande del espacio, texto y rejilla de datos 2×2

**No hacer**
- Caballete con la pintura en el hero
- Tira de pasos 01–04 bajo el caballete
- Enlaces subrayados incrustados en párrafos largos

**Datos 2×2 (confirmar antes de publicar)**
- 2 h por clase
- 1 día por semana
- Grupos reducidos (máximo 8 personas)
- 0 experiencia necesaria

## 8. Contenido
- Conservar los textos actuales de ExitStudio, incluido el titular "El color no entiende de normas, *solo de expresión.*"
- Orden de la portada: hero, aprender, taller, visita, talleres, galería, manifiesto, contacto.
- "Aprender" y "taller" son secciones nuevas (parciales Blade y SCSS), con textos de ejemplo en la propia vista.
- No inventar reseñas, cifras, precios ni testimonios.
- Fotos: las definitivas las aporta el estudio. Mientras tanto, mantener las de ejemplo.

## 9. No romper
- El contenido del panel sustituye a los textos de ejemplo: mantener esa lógica en cada vista.
- Formulario: `POST /contactos`, `@csrf`, campos `_ts`, `website` (trampa) y `privacy`, mensajes de error y atributos `aria`.
- SEO, Open Graph, Google Analytics/Ads y scripts del panel en `app.blade.php`.
- Imágenes con `<x-picture>`, `lazy` salvo el hero; vídeos con `preload="none"`.
- JS: menú móvil (`navToggle`, `navMenu`) y pestañas (`data-tab`, `data-panel`).
- Anclas `#inicio`, `#visita`, `#talleres`, `#galeria`, `#manifiesto`, `#contacto`.
- Enlace para saltar al contenido y foco visible.

## 10. Móvil (diseñar primero a 360px)
- Una columna, márgenes laterales de 20px y separación vertical de 64px entre bloques.
- Hero: titular `clamp(2.5rem, 11vw, 3.5rem)`, texto, botones a todo el ancho y después la foto en 4:5.
- Menú: panel a pantalla completa en crema, enlaces grandes en serif, líneas de 1px y botón de reserva abajo.
- Cabecera baja: solo nombre y botón de menú.
- Lista 01-05: número pequeño a la izquierda, título y texto a la derecha.
- Rejilla de datos: se mantiene en 2×2.
- Texto de 16px como mínimo y zonas táctiles de 48px.
- Sin efectos que dependan de pasar el ratón.

## 11. Forma de trabajar
1. Antes de programar, explicar el plan y preguntar lo ambiguo.
2. Hacer el cambio más simple posible y tocar solo lo necesario.
3. Orden: tokens → base y botones → cabecera → hero → resto de secciones → pie y formulario.
4. Una sección por vez, enseñando el resultado antes de seguir.

## 12. Hecho cuando
- [ ] `npm run build` y `composer test` pasan
- [ ] Revisado en 360, 390, 768 y 1440 px sin scroll horizontal
- [ ] Contraste AA y navegación completa con teclado
- [ ] La web funciona con el panel vacío y con contenido
- [ ] `/impeccable audit` sin problemas graves
- [ ] Revisar enlaces y formularios funcionan correctamente
- [ ] Comprobar responsive en móvil y tablet
- [ ] Revisar textos y fotos en cada sección
- [ ] Probar enlaces internos
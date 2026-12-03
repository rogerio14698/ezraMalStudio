{{-- Editor de tarjetas promocionales (App\Filament\Pages\TarjetaPromocional). La lógica está en resources/js/admin/tarjetas.js --}}
<x-filament-panels::page>
    {{-- Tipografías de la marca para el lienzo --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;1,9..144,400&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap"
        rel="stylesheet">
    @vite('resources/js/admin/tarjetas.js')

    <style>
        /* El ancho disponible depende del menú lateral de Filament: se decide por el ancho del
           contenedor y no por el de la ventana, para que la vista previa nunca quede estrecha. */
        .tarjeta-contenedor {
            container-type: inline-size;
            min-width: 0;
        }

        .tarjeta {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(20rem, 25rem);
            gap: 1.5rem;
            align-items: start;
        }

        @container (max-width: 56rem) {
            .tarjeta {
                grid-template-columns: minmax(0, 1fr);
            }

            .tarjeta-escenario {
                position: static;
            }
        }

        .tarjeta-escenario {
            display: grid;
            gap: .75rem;
            min-width: 0;
            position: sticky;
            top: 5rem;
        }

        /* ---------- Barras de herramientas ---------- */
        .tarjeta-barra,
        .tarjeta-seleccion {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .5rem;
            padding: .5rem .75rem;
            border-radius: .75rem;
            background: #fff;
            box-shadow: 0 0 0 1px rgba(var(--gray-950), .08);
        }

        .dark .tarjeta-barra,
        .dark .tarjeta-seleccion {
            background: rgba(255, 255, 255, .05);
            box-shadow: 0 0 0 1px rgba(255, 255, 255, .1);
        }

        .tarjeta-seleccion[hidden] {
            display: none;
        }

        .tarjeta-barra-titulo {
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: rgb(var(--gray-500));
            margin-right: .25rem;
        }

        .tarjeta-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            min-height: 2.75rem;
            padding: 0 .85rem;
            border-radius: .5rem;
            border: 1px solid rgba(var(--gray-500), .35);
            background: transparent;
            font-size: .8125rem;
            font-weight: 500;
            color: inherit;
            cursor: pointer;
            transition: background-color .15s ease, border-color .15s ease;
        }

        .tarjeta-btn:hover:not(:disabled) {
            background: rgba(var(--primary-500), .1);
            border-color: rgb(var(--primary-500));
        }

        .tarjeta-btn:focus-visible,
        .tarjeta-sec>summary:focus-visible,
        .tarjeta-nota>summary:focus-visible,
        .tarjeta-plantilla:focus-visible,
        .tarjeta-paleta:focus-visible {
            outline: 2px solid rgb(var(--primary-500));
            outline-offset: 2px;
        }

        .tarjeta-btn:disabled {
            opacity: .45;
            cursor: not-allowed;
        }

        .tarjeta-btn svg {
            width: 1.125rem;
            height: 1.125rem;
            flex: none;
        }

        .tarjeta-btn--peligro:hover:not(:disabled) {
            background: rgba(var(--danger-500), .12);
            border-color: rgb(var(--danger-500));
            color: rgb(var(--danger-600));
        }

        .tarjeta-seleccion-nombre {
            font-size: .8125rem;
            font-weight: 600;
            margin-right: auto;
        }

        .tarjeta-mini {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            font-size: .75rem;
            font-weight: 500;
        }

        .tarjeta-mini input[type=color] {
            width: 2.75rem;
            height: 2.75rem;
            padding: 0;
            border: 1px solid rgba(var(--gray-500), .45);
            border-radius: .5rem;
            background: none;
        }

        .tarjeta-mini input[type=range] {
            width: 7rem;
        }

        .tarjeta-mini[hidden] {
            display: none;
        }

        /* ---------- Vista previa ---------- */
        .tarjeta-marco {
            display: grid;
            justify-items: center;
            align-content: start;
            padding: 1rem;
            border-radius: .75rem;
            background: rgba(var(--gray-500), .12);
            box-shadow: 0 0 0 1px rgba(var(--gray-950), .06);
            position: relative;
            overflow: hidden;
            min-width: 0;
        }

        .tarjeta-marco .canvas-container {
            box-shadow: 0 8px 28px rgba(0, 0, 0, .22);
            max-width: 100%;
        }

        .tarjeta-medida,
        .tarjeta-ayuda,
        .tarjeta-estado {
            font-size: .8125rem;
            color: rgb(var(--gray-500));
        }

        .tarjeta-medida {
            margin: 0;
        }

        .tarjeta-cargando {
            position: absolute;
            inset: 0;
            display: grid;
            place-items: center;
            background: rgba(var(--gray-500), .12);
            font-size: .875rem;
        }

        .tarjeta-cargando[hidden] {
            display: none;
        }

        /* ---------- Panel lateral ---------- */
        .tarjeta-panel {
            display: grid;
            gap: .75rem;
            min-width: 0;
        }

        .tarjeta-acciones {
            display: grid;
            gap: .5rem;
            padding: .75rem;
            border-radius: .75rem;
            background: #fff;
            box-shadow: 0 0 0 1px rgba(var(--gray-950), .08);
        }

        .dark .tarjeta-acciones {
            background: rgba(255, 255, 255, .05);
            box-shadow: 0 0 0 1px rgba(255, 255, 255, .1);
        }

        .tarjeta-acciones-fila {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
        }

        /* ---------- Desplegables ---------- */
        .tarjeta-sec {
            border-radius: .75rem;
            background: #fff;
            box-shadow: 0 0 0 1px rgba(var(--gray-950), .08);
            overflow: hidden;
        }

        .dark .tarjeta-sec {
            background: rgba(255, 255, 255, .05);
            box-shadow: 0 0 0 1px rgba(255, 255, 255, .1);
        }

        .tarjeta-sec>summary,
        .tarjeta-nota>summary {
            display: flex;
            align-items: center;
            gap: .6rem;
            min-height: 3rem;
            padding: .5rem 1rem;
            font-size: .9375rem;
            font-weight: 600;
            cursor: pointer;
            list-style: none;
            user-select: none;
        }

        .tarjeta-sec>summary::-webkit-details-marker,
        .tarjeta-nota>summary::-webkit-details-marker {
            display: none;
        }

        .tarjeta-sec>summary::after,
        .tarjeta-nota>summary::after {
            content: '';
            margin-left: auto;
            width: .5rem;
            height: .5rem;
            border-right: 2px solid currentColor;
            border-bottom: 2px solid currentColor;
            transform: rotate(45deg);
            transition: transform .2s ease;
            opacity: .6;
            flex: none;
        }

        .tarjeta-sec[open]>summary::after,
        .tarjeta-nota[open]>summary::after {
            transform: rotate(-135deg);
        }

        .tarjeta-sec>summary:hover,
        .tarjeta-nota>summary:hover {
            background: rgba(var(--gray-500), .08);
        }

        .tarjeta-sec[open]>summary {
            border-bottom: 1px solid rgba(var(--gray-500), .2);
        }

        .tarjeta-sec-contenido {
            display: grid;
            gap: .85rem;
            padding: 1rem;
        }

        .tarjeta-insignia {
            display: inline-grid;
            place-items: center;
            min-width: 1.4rem;
            height: 1.4rem;
            padding: 0 .35rem;
            border-radius: 999px;
            font-size: .75rem;
            font-weight: 600;
            background: rgb(var(--warning-500));
            color: #fff;
        }

        .tarjeta-insignia--alto {
            background: rgb(var(--danger-600));
        }

        .tarjeta-insignia[hidden] {
            display: none;
        }

        .tarjeta-notas {
            display: grid;
            gap: .5rem;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .tarjeta-nota {
            border-radius: .5rem;
            border: 1px solid rgba(var(--gray-500), .25);
            font-size: .8125rem;
        }

        .tarjeta-nota>summary {
            min-height: 2.75rem;
            font-size: .8125rem;
            padding: .4rem .75rem;
        }

        .tarjeta-nota>p {
            margin: 0;
            padding: 0 .75rem .75rem;
            line-height: 1.5;
        }

        .tarjeta-nota--alto {
            border-color: rgba(var(--danger-500), .55);
            background: rgba(var(--danger-500), .08);
        }

        .tarjeta-nota--medio {
            border-color: rgba(var(--warning-500), .55);
            background: rgba(var(--warning-500), .1);
        }

        .tarjeta-subtitulo {
            margin: 0;
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: rgb(var(--gray-500));
        }

        .tarjeta-subtitulo[hidden],
        .tarjeta-notas[hidden] {
            display: none;
        }

        /* ---------- Campos ---------- */
        .tarjeta-campo {
            display: grid;
            gap: .25rem;
            font-size: .8125rem;
            font-weight: 500;
        }

        .tarjeta-campo input[type=text],
        .tarjeta-campo select,
        .tarjeta-campo textarea {
            width: 100%;
            min-height: 2.5rem;
            border-radius: .5rem;
            border: 1px solid rgba(var(--gray-500), .4);
            padding: .45rem .6rem;
            background: transparent;
            font-weight: 400;
        }

        .tarjeta-campo input:focus-visible,
        .tarjeta-campo select:focus-visible {
            outline: 2px solid rgb(var(--primary-500));
            outline-offset: 1px;
        }

        .tarjeta-campo small {
            color: rgb(var(--gray-500));
            font-weight: 400;
        }

        .tarjeta-campo--check {
            grid-auto-flow: column;
            justify-content: start;
            align-items: center;
            gap: .5rem;
        }

        .tarjeta-checklist {
            display: grid;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .tarjeta-checklist li {
            border-top: 1px solid rgba(var(--gray-500), .2);
        }

        .tarjeta-checklist li[hidden] {
            display: none;
        }

        .tarjeta-checklist .tarjeta-campo--check {
            min-height: 2.75rem;
            cursor: pointer;
        }

        .tarjeta-checklist input[type=checkbox] {
            width: 1.125rem;
            height: 1.125rem;
        }

        .tarjeta-plantillas {
            display: grid;
            gap: .5rem;
        }

        .tarjeta-plantilla {
            text-align: left;
            padding: .55rem .7rem;
            min-height: 2.75rem;
            border-radius: .5rem;
            border: 1px solid rgba(var(--gray-500), .4);
            display: grid;
            gap: .1rem;
            font-size: .75rem;
        }

        .tarjeta-plantilla strong {
            font-size: .8125rem;
        }

        .tarjeta-plantilla[aria-pressed=true] {
            border-color: rgb(var(--primary-500));
            box-shadow: 0 0 0 2px rgba(var(--primary-500), .35);
        }

        .tarjeta-plantilla:disabled {
            opacity: .5;
        }

        .tarjeta-paletas {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
        }

        .tarjeta-paleta {
            display: flex;
            width: 3.25rem;
            height: 2.75rem;
            border-radius: .5rem;
            overflow: hidden;
            border: 1px solid rgba(var(--gray-500), .45);
        }

        .tarjeta-paleta i {
            flex: 1;
        }

        .tarjeta-paleta i:nth-child(1) {
            background: var(--bg);
        }

        .tarjeta-paleta i:nth-child(2) {
            background: var(--tx);
        }

        .tarjeta-paleta i:nth-child(3) {
            background: var(--ac);
        }

        .tarjeta-colores {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(4.5rem, 1fr));
            gap: .5rem;
            font-size: .75rem;
        }

        .tarjeta-colores label {
            display: grid;
            gap: .25rem;
        }

        .tarjeta-colores input[type=color] {
            width: 100%;
            height: 2.5rem;
            padding: 0;
            border: 1px solid rgba(var(--gray-500), .45);
            border-radius: .4rem;
            background: none;
        }

        @media (prefers-reduced-motion: reduce) {

            .tarjeta-btn,
            .tarjeta-sec>summary::after,
            .tarjeta-nota>summary::after {
                transition: none;
            }
        }
    </style>

    @php($configuracion = $this->configuracion())

    <div class="tarjeta-contenedor" wire:ignore x-data="{ config: @js($configuracion) }"
        x-init="$nextTick(() => { const iniciar = () => window.iniciarTarjetas ? window.iniciarTarjetas($el, config, (estado) => $wire.guardar(estado)) : setTimeout(iniciar, 60);
        iniciar(); })">
        <div class="tarjeta">

            {{-- Vista previa (es el propio editor: arrastra las piezas) --}}
            <div class="tarjeta-escenario">
                <div class="tarjeta-barra" role="toolbar" aria-label="Añadir elementos a la tarjeta">
                    <span class="tarjeta-barra-titulo">Añadir</span>
                    <button type="button" class="tarjeta-btn" data-anadir="texto">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 6V4h14v2M12 4v16M9 20h6" />
                        </svg>
                        Texto
                    </button>
                    <button type="button" class="tarjeta-btn" data-anadir="imagen">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="2" />
                            <circle cx="9" cy="10" r="1.6" />
                            <path d="m21 16-5-5-9 9" />
                        </svg>
                        Imagen
                    </button>
                    <button type="button" class="tarjeta-btn" data-anadir="rect">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="4" y="6" width="16" height="12" rx="1.5" />
                        </svg>
                        Rectángulo
                    </button>
                    <button type="button" class="tarjeta-btn" data-anadir="circulo">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="8" />
                        </svg>
                        Círculo
                    </button>
                    <button type="button" class="tarjeta-btn" data-anadir="linea">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 12h16" />
                        </svg>
                        Línea
                    </button>
                    <input type="file" accept="image/*" data-f="archivoExtra" hidden>
                </div>

                <div class="tarjeta-marco" data-marco>
                    <canvas data-lienzo></canvas>
                    <div class="tarjeta-cargando" data-cargando>Cargando editor…</div>
                </div>

                <div class="tarjeta-seleccion" data-seleccion role="toolbar" aria-label="Elemento seleccionado" hidden>
                    <span class="tarjeta-seleccion-nombre" data-sel-nombre></span>
                    <label class="tarjeta-mini" data-sel-grupo="color">Color
                        <input type="color" data-sel="color">
                    </label>
                    <label class="tarjeta-mini" data-sel-grupo="tam">Tamaño
                        <input type="range" min="12" max="400" step="1" data-sel="tam">
                    </label>
                    <button type="button" class="tarjeta-btn" data-sel-accion="duplicar">Duplicar</button>
                    <button type="button" class="tarjeta-btn" data-sel-accion="frente">Al frente</button>
                    <button type="button" class="tarjeta-btn" data-sel-accion="fondo">Al fondo</button>
                    <button type="button" class="tarjeta-btn tarjeta-btn--peligro" data-sel-accion="eliminar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 7h16M10 11v6M14 11v6M6 7l1 12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-12M9 7V4h6v3" />
                        </svg>
                        Eliminar
                    </button>
                </div>

                <p class="tarjeta-medida">Se descargará a <strong data-medida></strong>. Arrastra las piezas para
                    moverlas y tira de las esquinas para cambiar su tamaño. Haz doble clic en un texto añadido para
                    editarlo.</p>
            </div>

            {{-- Panel de control --}}
            <div class="tarjeta-panel">

                <div class="tarjeta-acciones">
                    <div class="tarjeta-acciones-fila">
                        <x-filament::button type="button" icon="heroicon-o-arrow-down-tray"
                            data-accion="descargar">Descargar PNG</x-filament::button>
                        <x-filament::button type="button" color="gray" icon="heroicon-o-check"
                            data-accion="guardar">Guardar composición</x-filament::button>
                        <x-filament::button color="gray" outlined size="sm" type="button"
                            data-accion="reorganizar">Reorganizar piezas</x-filament::button>
                    </div>
                    <span class="tarjeta-estado" data-estado-guardado role="status">{{ $configuracion['estado'] ? 'Composición guardada cargada' : 'Sin guardar' }}</span>
                </div>

                {{-- Cosas a tener en cuenta y avisos de esta tarjeta, plegados --}}
                <details class="tarjeta-sec" data-grupo-avisos>
                    <summary>
                        Ten en cuenta
                        <span class="tarjeta-insignia" data-avisos-n hidden></span>
                    </summary>
                    <div class="tarjeta-sec-contenido">
                        <p class="tarjeta-subtitulo" data-avisos-titulo hidden>Avisos de esta tarjeta</p>
                        <ul class="tarjeta-notas" data-avisos hidden></ul>

                        <p class="tarjeta-subtitulo">Recomendaciones</p>
                        <ul class="tarjeta-notas">
                            <li>
                                <details class="tarjeta-nota">
                                    <summary>Calidad de la foto</summary>
                                    <p>Para 1080 × 1350 px hace falta una foto de al menos 1600 px de ancho. Con una
                                        más pequeña se verá borrosa; el editor te avisará.</p>
                                </details>
                            </li>
                            <li>
                                <details class="tarjeta-nota">
                                    <summary>Logo</summary>
                                    <p>Necesita un PNG con fondo transparente, que se sube en Ajustes de la web →
                                        Marca (hay versión oscura y clara; el editor elige según el color de fondo).
                                    </p>
                                </details>
                            </li>
                            <li>
                                <details class="tarjeta-nota">
                                    <summary>Móvil</summary>
                                    <p>Se puede arrastrar con el dedo, pero las exportaciones muy grandes (A4 a 300
                                        ppp) pueden ir justas en móviles antiguos. Mejor desde un ordenador.</p>
                                </details>
                            </li>
                            <li>
                                <details class="tarjeta-nota">
                                    <summary>QR</summary>
                                    <p>Lleva a la ficha pública con parámetros de seguimiento. Si el contenido está en
                                        borrador, la página dará 404.</p>
                                </details>
                            </li>
                        </ul>
                    </div>
                </details>

                <details class="tarjeta-sec" name="tarjeta-ajustes" open>
                    <summary>Elementos</summary>
                    <div class="tarjeta-sec-contenido">
                        <p class="tarjeta-ayuda" style="margin: 0;">Deja el lienzo en blanco y ve marcando las piezas
                            que quieres en la tarjeta. Cada una aparece en su sitio y luego puedes moverla.</p>
                        <div class="tarjeta-acciones-fila">
                            <x-filament::button color="gray" size="sm" type="button" data-accion="blanco">Empezar en
                                blanco</x-filament::button>
                            <x-filament::button color="gray" outlined size="sm" type="button"
                                data-accion="todo">Mostrar todo</x-filament::button>
                        </div>
                        <ul class="tarjeta-checklist" data-checklist></ul>
                        <span class="tarjeta-estado" data-checklist-estado role="status"></span>
                    </div>
                </details>

                <details class="tarjeta-sec" name="tarjeta-ajustes">
                    <summary>Formato y plantilla</summary>
                    <div class="tarjeta-sec-contenido">
                        <label class="tarjeta-campo">
                            <span>Tamaño de la tarjeta</span>
                            <select data-f="formato"></select>
                        </label>
                        <div>
                            <span class="tarjeta-campo">Plantilla</span>
                            <div class="tarjeta-plantillas" data-plantillas></div>
                            <p class="tarjeta-ayuda" data-plantilla-nota hidden>En horizontal solo hay una composición
                                (foto a la izquierda).</p>
                        </div>
                        <label class="tarjeta-campo tarjeta-campo--check">
                            <input type="checkbox" data-f="guias">
                            <span>Mostrar márgenes y zonas seguras (no salen en la imagen)</span>
                        </label>
                    </div>
                </details>

                <details class="tarjeta-sec" name="tarjeta-ajustes">
                    <summary>Textos</summary>
                    <div class="tarjeta-sec-contenido">
                        <label class="tarjeta-campo"><span>Etiqueta</span><input type="text" data-f="etiqueta"
                                maxlength="40"></label>
                        <label class="tarjeta-campo"><span>Título</span><input type="text" data-f="titulo"
                                maxlength="120"><small>Pon *asteriscos* alrededor de lo que quieras en
                                cursiva y color de acento.</small></label>
                        <label class="tarjeta-campo"><span>Fecha u horario</span><input type="text" data-f="linea1"
                                maxlength="80"></label>
                        <label class="tarjeta-campo"><span>Precio / plazas</span><input type="text" data-f="linea2"
                                maxlength="80"></label>
                        <label class="tarjeta-campo"><span>Dirección web que se ve en la tarjeta</span><input
                                type="text" data-f="url" maxlength="120"></label>
                        <label class="tarjeta-campo"><span>Enlace que abre el QR</span><input type="text"
                                data-f="qr" maxlength="400"><small>Incluye parámetros de seguimiento (utm) para
                                saber cuántos mensajes llegan desde esta tarjeta.</small></label>
                    </div>
                </details>

                <details class="tarjeta-sec" name="tarjeta-ajustes">
                    <summary>Foto y logo</summary>
                    <div class="tarjeta-sec-contenido">
                        <label class="tarjeta-campo"><span>Foto</span><select data-f="foto"></select></label>
                        <input type="file" accept="image/*" data-f="archivo" hidden>
                        <label class="tarjeta-campo"><span>Zoom de la foto</span><input type="range" min="1"
                                max="3" step="0.01" value="1" data-f="fotoZoom"><small>También puedes
                                arrastrar la foto para encuadrarla.</small></label>
                        <label class="tarjeta-campo">
                            <span>Logo</span>
                            <select data-f="logo">
                                <option value="auto">Automático (según el fondo)</option>
                                <option value="oscuro">Versión oscura</option>
                                <option value="claro">Versión clara</option>
                                <option value="ninguno">Sin logo</option>
                            </select>
                        </label>
                    </div>
                </details>

                <details class="tarjeta-sec" name="tarjeta-ajustes">
                    <summary>Colores</summary>
                    <div class="tarjeta-sec-contenido">
                        <p class="tarjeta-ayuda" style="margin: 0;">Por defecto, los de la web. Elige una combinación
                            o personaliza cada color.</p>
                        <div class="tarjeta-paletas" data-paletas></div>
                        <div class="tarjeta-colores">
                            <label>Fondo<input type="color" data-f="color-bg"></label>
                            <label>Texto<input type="color" data-f="color-text"></label>
                            <label>Acento<input type="color" data-f="color-accent"></label>
                            <label>QR oscuro<input type="color" data-f="color-qrDark"></label>
                            <label>QR claro<input type="color" data-f="color-qrLight"></label>
                        </div>
                        <div><x-filament::button color="gray" size="xs" type="button" data-accion="marca">Volver a
                                los colores de la web</x-filament::button></div>
                    </div>
                </details>
            </div>
        </div>
    </div>
</x-filament-panels::page>

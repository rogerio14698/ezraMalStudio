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
        .tarjeta {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 24rem;
            gap: 1.5rem;
            align-items: start;
        }

        @media (max-width: 1100px) {
            .tarjeta {
                grid-template-columns: 1fr;
            }
        }

        .tarjeta-marco {
            display: grid;
            justify-items: center;
            padding: 1rem;
            border-radius: .75rem;
            background: rgba(var(--gray-500), .12);
            box-shadow: 0 0 0 1px rgba(var(--gray-950), .06);
            position: relative;
        }

        .tarjeta-marco .canvas-container {
            box-shadow: 0 8px 28px rgba(0, 0, 0, .22);
            max-width: 100%;
        }

        .tarjeta-medida {
            margin-top: .75rem;
            font-size: .8125rem;
            color: rgb(var(--gray-500));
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

        .tarjeta-panel {
            display: grid;
            gap: 1rem;
        }

        .tarjeta-bloque {
            padding: 1rem;
            border-radius: .75rem;
            background: #fff;
            box-shadow: 0 0 0 1px rgba(var(--gray-950), .06);
            display: grid;
            gap: .75rem;
        }

        .dark .tarjeta-bloque {
            background: rgba(255, 255, 255, .05);
            box-shadow: 0 0 0 1px rgba(255, 255, 255, .1);
        }

        .tarjeta-bloque h3 {
            font-weight: 600;
            font-size: .9375rem;
        }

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
            border-radius: .5rem;
            border: 1px solid rgba(var(--gray-500), .4);
            padding: .45rem .6rem;
            background: transparent;
            font-weight: 400;
        }

        .tarjeta-campo small {
            color: rgb(var(--gray-500));
            font-weight: 400;
        }

        .tarjeta-cuidado {
            background: rgba(var(--warning-500), .1);
            box-shadow: 0 0 0 1px rgba(var(--warning-500), .45);
        }

        .tarjeta-cuidado ul {
            display: grid;
            gap: .45rem;
            padding-left: 1.1rem;
            list-style: disc;
            font-size: .8125rem;
        }

        .tarjeta-avisos {
            display: grid;
            gap: .4rem;
            list-style: none;
            padding: 0;
            margin: 0;
            font-size: .8125rem;
        }

        .tarjeta-avisos[hidden] {
            display: none;
        }

        .tarjeta-aviso {
            padding: .5rem .65rem;
            border-radius: .5rem;
            background: rgba(var(--gray-500), .1);
        }

        .tarjeta-aviso--alto {
            background: rgba(var(--danger-500), .14);
            box-shadow: 0 0 0 1px rgba(var(--danger-500), .4);
        }

        .tarjeta-aviso--medio {
            background: rgba(var(--warning-500), .16);
        }

        .tarjeta-plantillas {
            display: grid;
            gap: .5rem;
        }

        .tarjeta-plantilla {
            text-align: left;
            padding: .55rem .7rem;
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
            height: 2rem;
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
            grid-template-columns: repeat(5, 1fr);
            gap: .5rem;
            text-align: center;
            font-size: .6875rem;
        }

        .tarjeta-colores input[type=color] {
            width: 100%;
            height: 2rem;
            padding: 0;
            border: 1px solid rgba(var(--gray-500), .45);
            border-radius: .4rem;
            background: none;
        }

        .tarjeta-acciones {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            align-items: center;
        }

        .tarjeta-estado {
            font-size: .8125rem;
            color: rgb(var(--gray-500));
        }

        .tarjeta-ayuda {
            font-size: .8125rem;
            color: rgb(var(--gray-500));
        }
    </style>

    @php($configuracion = $this->configuracion())

    <div class="tarjeta" wire:ignore x-data="{ config: @js($configuracion) }" x-init="$nextTick(() => { const iniciar = () => window.iniciarTarjetas ? window.iniciarTarjetas($el, config, (estado) => $wire.guardar(estado)) : setTimeout(iniciar, 60);
        iniciar(); })">

        {{-- Vista previa (es el propio editor: arrastra las piezas) --}}
        <div>
            <div class="tarjeta-marco" data-marco>
                <canvas data-lienzo></canvas>
                <div class="tarjeta-cargando" data-cargando>Cargando editor…</div>
            </div>
            <p class="tarjeta-medida">Se descargará a <strong data-medida></strong>. Arrastra las piezas para moverlas y
                tira de las esquinas para cambiar su tamaño.</p>
            <p class="tarjeta-ayuda">Los títulos y textos se editan en el panel de la derecha. En el título, lo que
                pongas entre *asteriscos* sale en cursiva y color de acento.</p>
        </div>

        {{-- Panel de control --}}
        <div class="tarjeta-panel">

            {{-- Cosas a tener en cuenta (siempre visibles junto a los controles) --}}
            <section class="tarjeta-bloque tarjeta-cuidado" aria-labelledby="tarjeta-cuidado-titulo">
                <h3 id="tarjeta-cuidado-titulo">Ten en cuenta</h3>
                <ul>
                    <li><strong>Calidad de la foto:</strong> para 1080 × 1350 px hace falta una foto de al menos 1600 px
                        de ancho. Con una más pequeña se verá borrosa; el editor te avisará.</li>
                    <li><strong>Logo:</strong> necesita un PNG con fondo transparente, que se sube en Ajustes de la web
                        → Marca (hay versión oscura y clara; el editor elige según el color de fondo).</li>
                    <li><strong>Móvil:</strong> se puede arrastrar con el dedo, pero las exportaciones muy grandes (A4 a
                        300 ppp) pueden ir justas en móviles antiguos. Mejor desde un ordenador.</li>
                    <li><strong>QR:</strong> lleva a la ficha pública con parámetros de seguimiento. Si el contenido
                        está en borrador, la página dará 404.</li>
                </ul>
            </section>

            <ul class="tarjeta-avisos" data-avisos hidden></ul>

            <section class="tarjeta-bloque">
                <h3>Formato</h3>
                <label class="tarjeta-campo">
                    <span>Tamaño de la tarjeta</span>
                    <select data-f="formato"></select>
                </label>
                <div>
                    <span class="tarjeta-campo">Plantilla</span>
                    <div class="tarjeta-plantillas" data-plantillas></div>
                    <p class="tarjeta-ayuda" data-plantilla-nota hidden>En horizontal solo hay una composición (foto a
                        la izquierda).</p>
                </div>
                <label class="tarjeta-campo"
                    style="grid-auto-flow: column; justify-content: start; align-items: center; gap: .5rem;">
                    <input type="checkbox" data-f="guias">
                    <span>Mostrar márgenes y zonas seguras (no salen en la imagen)</span>
                </label>
            </section>

            <section class="tarjeta-bloque">
                <h3>Textos</h3>
                <label class="tarjeta-campo"><span>Etiqueta</span><input type="text" data-f="etiqueta"
                        maxlength="40"></label>
                <label class="tarjeta-campo"><span>Título</span><input type="text" data-f="titulo"
                        maxlength="120"><small>Pon *asteriscos* alrededor de lo que quieras en cursiva.</small></label>
                <label class="tarjeta-campo"><span>Fecha u horario</span><input type="text" data-f="linea1"
                        maxlength="80"></label>
                <label class="tarjeta-campo"><span>Precio / plazas</span><input type="text" data-f="linea2"
                        maxlength="80"></label>
                <label class="tarjeta-campo"><span>Dirección web que se ve en la tarjeta</span><input type="text"
                        data-f="url" maxlength="120"></label>
                <label class="tarjeta-campo"><span>Enlace que abre el QR</span><input type="text" data-f="qr"
                        maxlength="400"><small>Incluye parámetros de seguimiento (utm) para saber cuántos mensajes
                        llegan desde esta tarjeta.</small></label>
            </section>

            <section class="tarjeta-bloque">
                <h3>Foto y logo</h3>
                <label class="tarjeta-campo"><span>Foto</span><select data-f="foto"></select></label>
                <input type="file" accept="image/*" data-f="archivo" hidden>
                <label class="tarjeta-campo"><span>Zoom de la foto</span><input type="range" min="1"
                        max="3" step="0.01" value="1" data-f="fotoZoom"><small>También puedes arrastrar
                        la foto para encuadrarla.</small></label>
                <label class="tarjeta-campo">
                    <span>Logo</span>
                    <select data-f="logo">
                        <option value="auto">Automático (según el fondo)</option>
                        <option value="oscuro">Versión oscura</option>
                        <option value="claro">Versión clara</option>
                        <option value="ninguno">Sin logo</option>
                    </select>
                </label>
            </section>

            <section class="tarjeta-bloque">
                <h3>Colores</h3>
                <p class="tarjeta-ayuda">Por defecto, los de la web. Elige una combinación o personaliza cada color.</p>
                <div class="tarjeta-paletas" data-paletas></div>
                <div class="tarjeta-colores">
                    <label>Fondo<input type="color" data-f="color-bg"></label>
                    <label>Texto<input type="color" data-f="color-text"></label>
                    <label>Acento<input type="color" data-f="color-accent"></label>
                    <label>QR oscuro<input type="color" data-f="color-qrDark"></label>
                    <label>QR claro<input type="color" data-f="color-qrLight"></label>
                </div>
                <div><x-filament::button color="gray" size="xs" type="button" data-accion="marca">Volver a los
                        colores de la web</x-filament::button></div>
            </section>

            <section class="tarjeta-bloque">
                <div class="tarjeta-acciones">
                    <x-filament::button type="button" icon="heroicon-o-arrow-down-tray"
                        data-accion="descargar">Descargar PNG</x-filament::button>
                    <x-filament::button type="button" color="gray" icon="heroicon-o-check"
                        data-accion="guardar">Guardar composición</x-filament::button>
                    <x-filament::button type="button" color="gray" size="xs"
                        data-accion="reorganizar">Reorganizar piezas</x-filament::button>
                </div>
                <span class="tarjeta-estado"
                    data-estado-guardado>{{ $configuracion['estado'] ? 'Composición guardada cargada' : 'Sin guardar' }}</span>
            </section>
        </div>
    </div>
</x-filament-panels::page>

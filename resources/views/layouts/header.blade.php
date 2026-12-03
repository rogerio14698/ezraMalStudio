{{--
|--------------------------------------------------------------------------
| CABECERA / NAVEGACIÓN
|--------------------------------------------------------------------------
| - $estudio, $menu y $secciones llegan de SiteComposer (panel → Ajustes de la web).
| - Sin enlaces guardados el menú solo muestra el teléfono y el botón.
| - El botón del menú usa la etiqueta de la sección "Contacto" y lleva a #contacto.
| - El botón hamburguesa se controla en resources/js/studio.js
--}}
<header class="navbar" id="navbar">
    <div class="container navbar__inner">

        {{-- Logo / nombre --}}
        <a href="{{ route('home') }}#inicio" class="navbar__brand" aria-label="{{ $estudio['nombre'] }}, ir al inicio">
            @if ($estudio['logo'])
                <img class="navbar__logo" src="{{ $estudio['logo'] }}" alt="" height="36">
            @else
                <span class="navbar__brand-dot" aria-hidden="true"></span>
            @endif
            <span>{{ $estudio['nombre'] }}</span>
        </a>

        {{-- Botón menú móvil --}}
        <button class="navbar__toggle" id="navToggle" type="button" aria-label="Abrir menú" aria-expanded="false"
            aria-controls="navMenu">
            <span></span>
            <span></span>
        </button>

        {{-- Menú --}}
        <nav class="navbar__menu" id="navMenu" aria-label="Principal">
            @foreach ($menu as $item)
                <a href="{{ str_starts_with($item['href'], '#') ? route('home') . $item['href'] : $item['href'] }}" class="navbar__link"
                    @if ($item['nueva']) target="_blank" rel="noopener" @endif>{{ $item['texto'] }}</a>
            @endforeach
            @if ($estudio['whatsapp'])
                <a href="{{ $estudio['whatsapp'] }}" class="navbar__link navbar__phone" target="_blank" rel="noopener"
                    aria-label="Escribir por WhatsApp al {{ $estudio['telefono'] }}">{{ $estudio['telefono'] }}</a>
            @endif

            @if ($secciones['contacto']?->etiqueta ?? null)
                <a href="#contacto" class="btn btn--primary navbar__cta">{{ $secciones['contacto']->etiqueta }}</a>
            @endif
        </nav>

    </div>
</header>

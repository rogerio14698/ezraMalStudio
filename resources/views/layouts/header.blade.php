{{--
|--------------------------------------------------------------------------
| CABECERA / NAVEGACIÓN
|--------------------------------------------------------------------------
| - $estudio y $menu llegan de SiteComposer (panel → Pie de página y Menús).
| - Si no hay menús en el panel se usan los enlaces de ejemplo (#visita, #talleres…).
| - El botón hamburguesa se controla en resources/js/studio.js
--}}
<header class="navbar" id="navbar">
    <div class="container navbar__inner">

        {{-- Logo / nombre --}}
        <a href="{{ route('home') }}#inicio" class="navbar__brand" aria-label="{{ $estudio['nombre'] }}, ir al inicio">
            <span class="navbar__brand-dot" aria-hidden="true"></span>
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
                <a href="{{ $item['href'] }}" class="navbar__link"
                    @if ($item['nueva']) target="_blank" rel="noopener" @endif>{{ $item['texto'] }}</a>
            @endforeach
            @if ($estudio['whatsapp'])
                <a href="{{ $estudio['whatsapp'] }}" class="navbar__link navbar__phone" target="_blank" rel="noopener"
                    aria-label="Escribir por WhatsApp al {{ $estudio['telefono'] }}">
                    <svg class="navbar__phone-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false">
                        <path fill="currentColor" d="M12.04 2a9.9 9.9 0 0 0-8.5 14.9L2 22l5.25-1.38A9.9 9.9 0 1 0 12.04 2Zm0 1.8a8.1 8.1 0 1 1-4.14 15.05l-.3-.18-3.1.82.83-3.02-.2-.31A8.1 8.1 0 0 1 12.04 3.8Zm-3.2 3.9c-.18 0-.47.07-.72.34-.24.27-.93.9-.93 2.2s.95 2.55 1.08 2.72c.13.18 1.84 2.95 4.5 4.02 2.2.88 2.66.7 3.14.66.48-.04 1.55-.63 1.77-1.24.22-.6.22-1.13.15-1.24-.06-.11-.24-.18-.5-.31-.28-.14-1.55-.77-1.79-.85-.24-.09-.4-.13-.6.13-.18.27-.68.85-.83 1.03-.15.18-.3.2-.57.07-.26-.13-1.1-.4-2.1-1.29-.77-.69-1.3-1.54-1.45-1.8-.15-.26-.02-.4.12-.53.12-.12.26-.31.4-.46.13-.16.17-.27.26-.45.09-.18.04-.34-.02-.47-.07-.13-.6-1.45-.83-1.98-.2-.47-.4-.5-.6-.5h-.5Z" />
                    </svg>
                    <span>{{ $estudio['telefono'] }}</span>
                </a>
            @endif

            <a href="#contacto" class="btn btn--primary navbar__cta">Reservar clase de prueba</a>
        </nav>

    </div>
</header>

{{--
|--------------------------------------------------------------------------
| SECCIÓN 1 · HERO (portada)
|--------------------------------------------------------------------------
| Datos: panel → Web → Cabecera y portada ($header). Mientras no exista,
| se usa el array $hero de ejemplo.
| La entrada animada al cargar la da el atributo data-enter (ver _hero.scss).
--}}
@php
    $hero = [
        'etiqueta' => 'Estudio de artes plásticas',
        'titulo' => 'El color no entiende de normas,',
        'titulo_destacado' => 'solo de expresión.',
        'texto' => 'Clases de óleo, acuarela, acrílico y técnica mixta para personas adultas e infancias. Grupos de 8 personas como máximo y materiales incluidos.',
        'boton_principal' => ['texto' => 'Reserva tu plaza', 'href' => '#contacto'],
        'boton_secundario' => ['texto' => 'Horarios y talleres', 'href' => '#talleres'],
    ];

    // Contenido del panel (sustituye solo lo que esté relleno).
    if ($header ?? null) {
        $hero['etiqueta'] = $header->subtitle ?: $hero['etiqueta'];
        $hero['titulo'] = $header->title;
        $hero['titulo_destacado'] = '';
        $hero['texto'] = $header->description ?: $hero['texto'];

        if ($header->cta_label && $header->cta_url) {
            $hero['boton_principal'] = ['texto' => $header->cta_label, 'href' => $header->cta_url];
        }
    }
@endphp

<section class="hero" id="inicio" aria-labelledby="hero-titulo">
    <div class="container">

        <div class="hero__content" data-enter>
            <span class="eyebrow">{{ $hero['etiqueta'] }}</span>
            <h1 class="hero__title" id="hero-titulo">
                {{-- *texto* entre asteriscos = cursiva roja (se escribe así en el panel) --}}
                {!! preg_replace('/\*(.+?)\*/u', '<em>$1</em>', e($hero['titulo'])) !!}
                @if ($hero['titulo_destacado'])
                    <em>{{ $hero['titulo_destacado'] }}</em>
                @endif
            </h1>
            <p class="hero__subtitle">{{ $hero['texto'] }}</p>

            <div class="hero__actions">
                <a href="{{ $hero['boton_principal']['href'] }}" class="btn btn--primary">
                    {{ $hero['boton_principal']['texto'] }}
                </a>
                <a href="{{ $hero['boton_secundario']['href'] }}" class="btn btn--outline">
                    {{ $hero['boton_secundario']['texto'] }}
                </a>
            </div>
        </div>

    </div>
</section>

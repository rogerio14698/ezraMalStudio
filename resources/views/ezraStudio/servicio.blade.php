{{--
|--------------------------------------------------------------------------
| FICHA PÚBLICA DE UN TALLER O ACTIVIDAD
|--------------------------------------------------------------------------
| Ruta: /talleres/{slug} y /actividades/{slug} (ServicioController). Es el destino
| del QR de las tarjetas promocionales (Contenido → Talleres/Actividades → Crear tarjeta).
| El botón lleva al formulario del pie, que se abre con el asunto ya rellenado.
--}}
@extends('app')

@section('title', $tituloSeo)
@section('meta-description', $descripcionSeo ?? '')
@if ($ogImage)
    @section('og-image', $ogImage)
@endif

@section('content')
    @php
        $precio = filled($servicio->price) ? rtrim(rtrim(number_format((float) $servicio->price, 2, ',', '.'), '0'), ',') . ' €' : null;
        $datos = array_filter([
            'Fecha' => $servicio->starts_at?->locale('es')->translatedFormat('j \d\e F · H:i'),
            'Horario' => $servicio->horario,
            'Duración' => $servicio->duration,
            'Nivel' => $servicio->level,
            'Plazas' => $servicio->plazas ? 'Máximo ' . $servicio->plazas . ' personas' : null,
            'Precio' => $precio,
        ]);
    @endphp

    <article class="section servicio" aria-labelledby="servicio-titulo">
        <div class="container servicio__grid">

            <div class="servicio__content">
                <a class="servicio__back" href="{{ route('home') }}#talleres">← Volver a la web</a>
                <span class="eyebrow">{{ $servicio->category ?: $tipo }}@if ($servicio->publico) · {{ $servicio->publico->getLabel() }}@endif</span>
                <h1 class="servicio__title" id="servicio-titulo">{{ $servicio->title }}</h1>
                @if ($servicio->summary)
                    <p class="servicio__summary">{{ $servicio->summary }}</p>
                @endif

                @if ($datos)
                    <dl class="visit__facts">
                        @foreach ($datos as $etiqueta => $valor)
                            <div class="visit__fact">
                                <dt>{{ $valor }}</dt>
                                <dd>{{ $etiqueta }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if ($servicio->description)
                    <div class="servicio__text">{!! str($servicio->description)->sanitizeHtml() !!}</div>
                @endif

                @if ($servicio->tags)
                    <ul class="manifesto__tags servicio__tags">
                        @foreach ($servicio->tags as $etiqueta)
                            <li>{{ $etiqueta }}</li>
                        @endforeach
                    </ul>
                @endif

                <a class="btn btn--primary servicio__cta" href="#contacto">Reservar plaza</a>
            </div>

            @if ($servicio->image)
                <div class="servicio__visual photo">
                    <a class="visit__zoom" href="{{ \App\Support\Media::url($servicio->image) }}" data-lightbox
                        data-preview="{{ \App\Support\Media::largeUrl($servicio->image, $servicio->image_variants) }}"
                        data-caption="{{ $servicio->image_alt ?: $servicio->title }}"
                        aria-label="Ampliar imagen: {{ $servicio->image_alt ?: $servicio->title }}">
                        <x-picture :src="$servicio->image" :variants="$servicio->image_variants"
                            :alt="$servicio->image_alt ?: $servicio->title" loading="eager" fetchpriority="high"
                            sizes="(min-width: 960px) 45vw, 100vw" />
                    </a>
                </div>
            @endif

        </div>
    </article>
@endsection

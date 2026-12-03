{{--
|--------------------------------------------------------------------------
| SECCIÓN 2 · VISITA (horarios y ubicación)
|--------------------------------------------------------------------------
| Datos: panel → Web → Pie de página ($footer): horario, dirección y
| enlace de Google Maps. Mientras no exista, se usa el array de ejemplo.
--}}
@php
    $visita = [
        'titulo' => 'Horarios y cómo llegar',
        'intro' => 'Las clases son con reserva previa. Si quieres conocer el taller antes, ven en horario de mañana.',
        'horarios' => [
            ['dia' => 'Martes a viernes', 'hora' => '10:30 – 20:30'],
            ['dia' => 'Sábados', 'hora' => '10:00 – 14:00 (monográficos)'],
            ['dia' => 'Domingo y lunes', 'hora' => 'Cerrado'],
        ],
        'datos' => [
            ['valor' => '2 h', 'texto' => 'por clase'],
            ['valor' => '1 día', 'texto' => 'por semana'],
            ['valor' => 'Reducidos', 'texto' => 'grupos de 8 personas como máximo'],
            ['valor' => '0', 'texto' => 'experiencia necesaria para empezar'],
        ],
        'barrio' => 'Linares, Jaén',
        'mapa' => null,
        'imagen' => 'https://images.unsplash.com/photo-1460661419201-fd4cecdf8a8b?auto=format&fit=crop&w=1000&q=80',
        'imagen_alt' => 'Pinceles con pintura seca apoyados en la mesa de trabajo',
    ];

    if ($footer ?? null) {
        if (filled($footer->horario)) {
            $visita['horarios'] = collect($footer->horario)
                ->map(fn ($fila) => ['dia' => $fila['dias'] ?? '', 'hora' => $fila['horas'] ?? ''])
                ->all();
        }
        $visita['barrio'] = $footer->address ?: $visita['barrio'];
        $visita['mapa'] = $footer->google_maps_url;
    }

    $visita['mapa'] ??= 'https://www.google.com/maps/search/?api=1&query=' . urlencode($visita['barrio']);
@endphp

<section class="section visit" id="visita" aria-labelledby="visita-titulo">
    <div class="container visit__grid">

        {{-- Foto grande del espacio --}}
        <div class="visit__visual photo">
            <a class="visit__zoom" href="{{ $visita['imagen'] }}" data-lightbox data-preview="{{ $visita['imagen'] }}"
                data-caption="{{ $visita['imagen_alt'] }}" aria-label="Ampliar imagen: {{ $visita['imagen_alt'] }}">
                <img src="{{ $visita['imagen'] }}" alt="{{ $visita['imagen_alt'] }}" width="1000" height="1000"
                    loading="lazy" decoding="async">
            </a>
        </div>

        {{-- Texto, datos 2×2 y horarios --}}
        <div class="visit__content">
            <span class="eyebrow">El taller</span>
            <h2 class="section__title" id="visita-titulo">Horarios y <em>cómo llegar</em></h2>
            <p class="section__desc">{{ $visita['intro'] }}</p>

            <dl class="visit__facts">
                @foreach ($visita['datos'] as $dato)
                    <div class="visit__fact">
                        <dt>{{ $dato['valor'] }}</dt>
                        <dd>{{ $dato['texto'] }}</dd>
                    </div>
                @endforeach
            </dl>

            <dl class="visit__hours">
                @foreach ($visita['horarios'] as $fila)
                    <div class="visit__row">
                        <dt>{{ $fila['dia'] }}</dt>
                        <dd>{{ $fila['hora'] }}</dd>
                    </div>
                @endforeach
            </dl>

            <div class="visit__place">
                <p><strong>Dónde:</strong> {{ $visita['barrio'] }}</p>
                <a class="btn btn--outline" href="{{ $visita['mapa'] }}" target="_blank" rel="noopener">Ver la zona</a>
            </div>
        </div>

    </div>
</section>

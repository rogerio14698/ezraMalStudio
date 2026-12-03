{{--
|--------------------------------------------------------------------------
| SECCIÓN 3 · TALLERES
|--------------------------------------------------------------------------
| Datos:
|   - Textos de la sección: panel → Web → Ajustes de la web → Secciones → Talleres.
|   - Talleres: panel → Contenido → Talleres publicados ($talleresPublicados).
| Se reparten en dos pestañas según "Público"; los de "Todos los públicos"
| aparecen en ambas. Sin talleres publicados no se muestra la sección.
| El cambio de pestaña está en resources/js/studio.js (data-tab / data-panel).
--}}
@php
    $seccion = $secciones['talleres'] ?? null;

    $grupos = collect(['adultos' => \App\Enums\Publico::Adultos->getLabel(), 'infancias' => \App\Enums\Publico::Infancias->getLabel()])
        ->map(fn ($pestana, $id) => [
            'id' => $id,
            'pestana' => $pestana,
            'items' => ($talleresPublicados ?? collect())
                ->filter(fn ($taller) => in_array($taller->publico?->value, [$id, 'todos'], true))
                ->map(fn ($taller) => [
                    'etiqueta' => $taller->category,
                    'titulo' => $taller->title,
                    'texto' => $taller->summary,
                    'puntos' => $taller->tags ?? [],
                    'url' => route('talleres.show', $taller->slug),
                ])
                ->values()
                ->all(),
        ])
        ->filter(fn ($grupo) => $grupo['items'])
        ->values()
        ->all();
@endphp

@if ($grupos)
    <section class="section services" id="talleres" aria-labelledby="talleres-titulo">
        <div class="container services__layout">

            {{-- Columna izquierda: titular, texto y pestañas --}}
            <div class="services__intro">
                @if ($seccion?->etiqueta)
                    <span class="eyebrow">{{ $seccion->etiqueta }}</span>
                @endif
                <h2 class="section__title" id="talleres-titulo">{{ \App\Support\Texto::enfasis($seccion?->titulo ?? 'Talleres') }}</h2>
                @if ($seccion?->texto)
                    <p class="section__desc">{{ $seccion->texto }}</p>
                @endif

                @if (count($grupos) > 1)
                    <div class="services__tabs" role="tablist" aria-label="Público">
                        @foreach ($grupos as $i => $grupo)
                            <button class="services__tab" type="button" role="tab" id="tab-{{ $grupo['id'] }}"
                                data-tab="{{ $grupo['id'] }}" aria-controls="panel-{{ $grupo['id'] }}"
                                aria-selected="{{ $i === 0 ? 'true' : 'false' }}">
                                {{ $grupo['pestana'] }}
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Columna derecha: lista numerada con líneas --}}
            <div class="services__panels">
                @foreach ($grupos as $i => $grupo)
                    <ol class="services__list" role="tabpanel" id="panel-{{ $grupo['id'] }}" data-panel="{{ $grupo['id'] }}"
                        @if (count($grupos) > 1) aria-labelledby="tab-{{ $grupo['id'] }}" @endif
                        @if ($i !== 0) hidden @endif>
                        @foreach ($grupo['items'] as $taller)
                            <li class="service-item">
                                <span class="service-item__num" aria-hidden="true">{{ sprintf('%02d', $loop->iteration) }}</span>
                                <div class="service-item__body">
                                    <h3 class="service-item__title"><a href="{{ $taller['url'] }}">{{ $taller['titulo'] }}</a></h3>
                                    @if ($taller['texto'])
                                        <p class="service-item__text">{{ $taller['texto'] }}</p>
                                    @endif
                                    @if ($taller['etiqueta'] || $taller['puntos'])
                                        <p class="service-item__meta">
                                            {{ collect([$taller['etiqueta'], ...$taller['puntos']])->filter()->implode(' · ') }}
                                        </p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endforeach
            </div>

        </div>
    </section>
@endif

{{--
|--------------------------------------------------------------------------
| SECCIÓN 5 · MANIFIESTO
|--------------------------------------------------------------------------
| Datos: panel → Web → Ajustes de la web → Secciones → Manifiesto.
|   - 'titulo' es la frase grande; lo que vaya entre *asteriscos* sale en cursiva roja.
|   - 'etiquetas' son palabras clave cortas debajo de la frase.
| Sin contenido guardado no se muestra.
--}}
@php($manifiesto = $secciones['manifiesto'] ?? null)

@if ($manifiesto?->titulo)
    <section class="section manifesto" id="manifiesto" aria-labelledby="manifiesto-titulo">
        <div class="container manifesto__inner">

            @if ($manifiesto->etiqueta)
                <h2 class="eyebrow" id="manifiesto-titulo">{{ $manifiesto->etiqueta }}</h2>
            @endif

            <p class="manifesto__quote">{{ \App\Support\Texto::enfasis($manifiesto->titulo) }}</p>

            @if (filled($manifiesto->etiquetas))
                <ul class="manifesto__tags">
                    @foreach ($manifiesto->etiquetas as $etiqueta)
                        <li>{{ is_array($etiqueta) ? ($etiqueta['texto'] ?? '') : $etiqueta }}</li>
                    @endforeach
                </ul>
            @endif

        </div>
    </section>
@endif

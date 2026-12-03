{{-- Vista de la página "Mediateca" (App\Filament\Pages\Mediateca): rejilla de todas las imágenes subidas. --}}
<x-filament-panels::page>
    @php($imagenes = $this->imagenes())

    <style>
        .mediateca-filtros { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
        .mediateca-filtros select { min-width: 14rem; }
        .mediateca-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1rem; }
        .mediateca-card { overflow: hidden; border-radius: .75rem; background: rgb(var(--gray-50)); box-shadow: 0 0 0 1px rgba(var(--gray-950), .08); }
        .dark .mediateca-card { background: rgba(255, 255, 255, .05); box-shadow: 0 0 0 1px rgba(255, 255, 255, .1); }
        .mediateca-thumb { display: block; aspect-ratio: 4 / 3; background: rgba(var(--gray-500), .15); }
        .mediateca-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .mediateca-info { display: grid; gap: .25rem; padding: .75rem; font-size: .8125rem; }
        .mediateca-info strong { font-size: .875rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .mediateca-meta { color: rgb(var(--gray-500)); }
        .mediateca-links { display: flex; gap: .75rem; padding-top: .25rem; }
        .mediateca-links a { color: rgb(var(--primary-600)); font-weight: 600; }
        .dark .mediateca-links a { color: rgb(var(--primary-400)); }
    </style>

    <div class="mediateca-filtros">
        <label for="mediateca-origen" class="fi-fo-field-wrp-label text-sm font-medium">Mostrar</label>
        <x-filament::input.wrapper>
            <x-filament::input.select id="mediateca-origen" wire:model.live="origen">
                <option value="todas">Todas las secciones</option>
                @foreach ($this->origenes() as $clave => $etiqueta)
                    <option value="{{ $clave }}">{{ $etiqueta }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
        <span class="mediateca-meta">{{ $imagenes->count() }} {{ $imagenes->count() === 1 ? 'imagen' : 'imágenes' }}</span>
    </div>

    @if ($imagenes->isEmpty())
        <x-filament::section>
            <p>Todavía no hay imágenes subidas. Súbelas desde Galería, Talleres, Actividades, Artículos o Cabecera.</p>
        </x-filament::section>
    @else
        <div class="mediateca-grid">
            @foreach ($imagenes as $imagen)
                <article class="mediateca-card" wire:key="img-{{ $loop->index }}">
                    <a class="mediateca-thumb" href="{{ $imagen['original'] }}" target="_blank" rel="noopener"
                        title="Abrir original en una pestaña nueva">
                        <img src="{{ $imagen['thumb'] }}" alt="{{ $imagen['titulo'] }}" loading="lazy" decoding="async">
                    </a>
                    <div class="mediateca-info">
                        <strong title="{{ $imagen['titulo'] }}">{{ $imagen['titulo'] }}</strong>
                        <span class="mediateca-meta">{{ $imagen['origen'] }}</span>
                        <span class="mediateca-meta">{{ $imagen['medidas'] ?? 'Medidas desconocidas' }}</span>
                        <span class="mediateca-meta">{{ $imagen['formatos'] }}</span>
                        <div class="mediateca-links">
                            <a href="{{ $imagen['original'] }}" target="_blank" rel="noopener">Original</a>
                            <a href="{{ $imagen['editar'] }}">Editar</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</x-filament-panels::page>

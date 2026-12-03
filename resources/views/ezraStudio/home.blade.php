{{--
|==========================================================================
| PÁGINA DE INICIO
|==========================================================================
| Esta vista solo ORDENA las secciones. Los datos llegan desde
| App\Http\Controllers\Pages\HomeController (contenido del panel) y no hay
| textos fijos: cada sección se oculta si el panel no tiene su contenido.
| El contenido inicial lo cargan los seeders (php artisan db:seed).
|
| El título y la descripción salen de SEO y marketing → SEO → Páginas → Portada.
| Para fijarlos aquí, descomenta:
|   @section('title', 'Mi título')
|   @section('meta-description', 'Mi descripción')
--}}
@extends('app')

@section('content')

    @include('ezraStudio.sections.hero')        {{-- 1. Portada (panel: Ajustes de la web → Portada) --}}
    @include('ezraStudio.sections.visita')      {{-- 2. El taller: datos, horarios y ubicación --}}
    @include('ezraStudio.sections.talleres')    {{-- 3. Talleres (panel: Talleres) --}}
    @include('ezraStudio.sections.galeria')     {{-- 4. Galería (panel: Colecciones) --}}
    @include('ezraStudio.sections.manifiesto')  {{-- 5. Manifiesto (panel: Secciones → Manifiesto) --}}

    {{-- 6. Contacto: formulario en layouts/footer.blade.php --}}

@endsection

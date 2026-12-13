@extends('layouts.admin')
@section('title', 'Documentación API')
@push('styles')
<style>
.api-doc {max-width: 1100px; margin: 0 auto; color: #25334b}
.api-doc-header {margin-bottom: 1.5rem}
.api-doc-header h1 {font-size: 1.875rem; font-weight: 700; color: #17243b}
.api-doc-panel {background: #fff; border: 1px solid #e3eaf3; border-radius: 14px; padding: 1.5rem; margin-bottom: 1.25rem; box-shadow: 0 4px 16px rgba(25, 47, 80, .04)}
.api-doc-base {display: inline-block; background: #edf4ff; color: #2458a4; padding: .5rem .75rem; border-radius: 8px; overflow-wrap: anywhere}
.api-doc-content h1 {display: none}
.api-doc-content h2 {font-size: 1.25rem; font-weight: 700; color: #17243b; margin: 2rem 0 .7rem}
.api-doc-content h2:first-of-type {margin-top: 1rem}
.api-doc-content p, .api-doc-content ul {margin: .75rem 0; line-height: 1.65}
.api-doc-content ul {list-style: disc; padding-left: 1.5rem}
.api-doc-content li {margin: .3rem 0}
.api-doc-content code {font-size: .88em; background: #eef3f9; border-radius: 4px; padding: .12rem .3rem; overflow-wrap: anywhere}
.api-doc-content pre {background: #17243b; color: #edf5ff; padding: 1rem; overflow-x: auto; border-radius: 9px; margin: 1rem 0}
.api-doc-content pre code {background: transparent; color: inherit; padding: 0; white-space: pre; overflow-wrap: normal}
.api-doc-content a {color: #2458a4; text-decoration: underline}
.api-endpoints {width: 100%; border-collapse: collapse}
.api-endpoints th, .api-endpoints td {padding: .7rem .5rem; border-bottom: 1px solid #e8eef5; text-align: left; vertical-align: top}
.api-endpoints th {font-size: .75rem; color: #526078; text-transform: uppercase}
.api-endpoints code {overflow-wrap: anywhere; font-size: .84rem}
.api-method {display:inline-block; padding:.2rem .45rem; border-radius:5px; font-size:.7rem; font-weight:700; background:#edf4ff; color:#2458a4}
.api-method-write {background:#fff4e0; color:#8c5205}
.api-filter {width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:.65rem .8rem; margin:1rem 0}
@media (max-width: 640px) {.api-doc-panel {padding:1rem}.api-doc-header h1 {font-size:1.5rem}}
</style>
@endpush
@section('content')
<div class="api-doc">
    <header class="api-doc-header">
        <h1>Documentación API</h1>
        <p class="text-gray-600 mt-1">Referencia de integración del WMS · versión 1</p>
    </header>
    <section class="api-doc-panel" aria-labelledby="api-base-title">
        <h2 id="api-base-title" class="font-semibold mb-2">Dirección base</h2>
        <code class="api-doc-base">{{ $apiBase }}</code>
        <p class="text-sm text-gray-600 mt-3">Los ejemplos usan una dirección de referencia: reemplazala por la dirección base de tu instalación.</p>
    </section>
    <section class="api-doc-panel" aria-labelledby="api-endpoints-title">
        <h2 id="api-endpoints-title" class="text-xl font-semibold">Endpoints disponibles</h2>
        <p class="text-sm text-gray-600 mt-1">Rutas registradas en esta instalación. La autorización depende de los permisos indicados en la guía.</p>
        <label for="api-endpoint-search" class="sr-only">Buscar endpoints</label>
        <input id="api-endpoint-search" class="api-filter" type="search" placeholder="Buscar por método o ruta" autocomplete="off">
        <div class="overflow-x-auto"><table class="api-endpoints"><thead><tr><th scope="col">Método</th><th scope="col">Ruta</th></tr></thead><tbody id="api-endpoints-list">
        @foreach($endpoints as $endpoint)
            <tr data-endpoint="{{ strtolower($endpoint['method'].' '.$endpoint['path']) }}"><td><span class="api-method {{ $endpoint['method'] !== 'GET' ? 'api-method-write' : '' }}">{{ $endpoint['method'] }}</span></td><td><code>{{ $endpoint['path'] }}</code></td></tr>
        @endforeach
        </tbody></table></div>
        <p id="api-no-results" class="text-sm text-gray-500 mt-3" hidden>No se encontraron endpoints.</p>
    </section>
    <article class="api-doc-panel api-doc-content" aria-label="Guía de uso de la API">
        {!! $documentation !!}
    </article>
</div>
<script>
(() => {
    const input = document.getElementById('api-endpoint-search');
    const rows = [...document.querySelectorAll('#api-endpoints-list tr')];
    const empty = document.getElementById('api-no-results');
    input.addEventListener('input', () => {
        const query = input.value.trim().toLowerCase();
        let visible = 0;
        rows.forEach(row => { const matches = row.dataset.endpoint.includes(query); row.hidden = !matches; if (matches) visible++; });
        empty.hidden = visible !== 0;
    });
})();
</script>
@endsection

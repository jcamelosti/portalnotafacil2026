<x-area-admin-layout title="Edição de Endpoint">
@php
    $provedores = \App\Models\EndPoint::PROVEDORES;
    $corProvedor = ['issnet' => 'indigo', 'fiorilli' => 'purple', 'nacional' => 'blue', 'outros' => 'gray'];
    $cor = $corProvedor[$endpoint->provedor] ?? 'gray';
    $nomeMunicipio = $endpoint->municipio
        ? $endpoint->municipio->municipio . ' / ' . optional($endpoint->municipio->estado)->sigla
        : 'Município ' . $endpoint->codigo_municipio;
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">
    {{-- Cabeçalho --}}
    <div>
        <a href="{{ route('admin.endpoints.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para endpoints
        </a>
        <div class="flex flex-wrap items-center mt-2">
            <h1 class="text-2xl font-bold text-gray-800 mr-3">{{ $nomeMunicipio }}</h1>
            <span class="inline-flex items-center px-2 py-1 mr-2 rounded-full text-xs font-semibold bg-{{ $cor }}-100 text-{{ $cor }}-700">
                {{ $provedores[$endpoint->provedor] ?? ($endpoint->provedor ?: 'Provedor não informado') }}
            </span>
            @if ((int) $endpoint->status === 1)
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                    <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Ativo
                </span>
            @else
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                    <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Inativo
                </span>
            @endif
        </div>
        <p class="mt-1 text-sm text-gray-500">
            #{{ $endpoint->id }} · IBGE {{ $endpoint->codigo_municipio }}
            · {{ $endpoint->empresas_count }} {{ $endpoint->empresas_count == 1 ? 'empresa no município' : 'empresas no município' }}
        </p>
    </div>

    {{-- Atalhos --}}
    @if ($endpoint->empresas_count)
        <div class="bg-white rounded-lg shadow-xs px-5 py-4">
            <p class="mb-3 text-xs font-semibold uppercase text-gray-500">Relacionados ao endpoint</p>
            <div class="flex flex-wrap items-center">
                <a href="{{ route('admin.empresas.index', ['cidade_id' => $endpoint->codigo_municipio]) }}"
                   class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/></svg>
                    Empresas do município
                </a>
            </div>
        </div>

        {{-- Alterar URL/provedor afeta a emissão das empresas da cidade --}}
        <div class="flex items-start p-4 bg-yellow-50 border-l-4 border-yellow-500 rounded-lg shadow-xs" role="alert">
            <svg class="flex-shrink-0 w-5 h-5 mt-1 mr-3 text-yellow-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
            <div>
                <p class="font-semibold text-yellow-900">Endpoint em uso</p>
                <p class="mt-1 text-sm text-yellow-800">
                    {{ $endpoint->empresas_count }} {{ $endpoint->empresas_count == 1 ? 'empresa emite' : 'empresas emitem' }} por este município.
                    Uma URL incorreta interrompe a transmissão das notas dessas empresas.
                </p>
            </div>
        </div>
    @endif

    {!! Form::model($endpoint, ['route' => ['admin.endpoints.update', $endpoint], 'class' => 'w-full']) !!}
        @method('PUT')
        @include('admin.endpoints._form')
    {!! Form::close() !!}

    {{-- Sem zona de perigo: endpoints não são excluídos (o registro libera o município no cadastro de empresa) --}}
</div>
</x-area-admin-layout>

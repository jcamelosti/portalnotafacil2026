<x-area-admin-layout title="Edição de Empresa">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div>
        <a href="{{ route('admin.empresas.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para empresas
        </a>
        <div class="flex flex-wrap items-center mt-2">
            <h1 class="text-2xl font-bold text-gray-800 mr-3">{{ $empresa->razao_social ?: $empresa->nome_fantasia }}</h1>
            @if ($empresa->is_mei == '1')
                <span class="inline-flex items-center px-2 py-1 mr-2 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">MEI</span>
            @endif
            @if ($empresa->sigla_provedor)
                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-700">{{ $provedores[$empresa->sigla_provedor] ?? $empresa->sigla_provedor }}</span>
            @endif
        </div>
        <p class="mt-1 text-sm text-gray-500">
            {{ $empresa->cpf_cnpj_fmt }} · {{ optional($cidade)->municipio ?? 'Município não informado' }}
            · Responsável: {{ optional($empresa->responsavel)->name ?? 'não informado' }}
        </p>
    </div>

    {{-- Cadastros relacionados --}}
    <div class="bg-white rounded-lg shadow-xs px-5 py-4">
        <p class="mb-3 text-xs font-semibold uppercase text-gray-500">Cadastros da empresa</p>
        <div class="flex flex-wrap items-center">
            <a href="{{ route('admin.empresa-cnaes.index', ['empresa-id' => $empresa->id]) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 16h8"/><path d="M7 11h12"/><path d="M7 6h3"/></svg>
                CNAEs
            </a>
            <a href="{{ route('admin.empresa-atividades.index', ['empresa-id' => $empresa->id]) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect width="20" height="14" x="2" y="7" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                Atividades
            </a>
            <a href="{{ route('admin.codtrimun-codtribnac.index', $empresa) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/></svg>
                Correlação Cód. Trib. Municipal x Nacional
            </a>
            <a href="{{ route('admin.empresa-nbs.index', $empresa) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/></svg>
                Cadastro de NBS
            </a>
            <a href="{{ route('admin.empresas.tributacoes.index', $empresa) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 1 .7V2l-1 .7-3-2-3 2-3-2-3 2-3-2z"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/></svg>
                Tributação IBS/CBS
            </a>
            <a href="{{ route('admin.licencas.edit', $empresa->id) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/></svg>
                Licença
            </a>
            @if ($empresa->sigla_provedor == 'issnet')
                <a href="{{ route('empresas.sincDataIssNet', $empresa->id) }}"
                   class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                    Sinc. dados cadastrais
                </a>
            @endif
        </div>
    </div>

    {{-- Pendências de parametrização --}}
    @if (!empty($pendenciasParametrizacao))
        <div class="flex items-start p-4 bg-yellow-50 border-l-4 border-yellow-500 rounded-lg shadow-xs" role="alert">
            <svg class="flex-shrink-0 w-5 h-5 mt-1 mr-3 text-yellow-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
            <div>
                <p class="font-semibold text-yellow-900">Parametrização pendente para emitir notas</p>
                <ul class="mt-1 text-sm text-yellow-800 list-disc list-inside">
                    @foreach ($pendenciasParametrizacao as $pendencia)
                        <li>{{ $pendencia }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {!! Form::model($empresa, ['route' => ['admin.empresas.update', $empresa->id], 'class' => 'w-full']) !!}
        @method('PUT')
        @include('admin.empresas._form')
    {!! Form::close() !!}

    {{-- Zona de perigo --}}
    <div class="flex flex-wrap items-center justify-between p-5 bg-white border border-red-200 rounded-lg shadow-xs">
        <div class="mb-3 mr-4">
            <p class="font-semibold text-red-700">Zona de perigo</p>
            <p class="mt-1 text-sm text-gray-600">Excluir a empresa remove todos os registros ligados a ela (notas, tomadores, licenças...). Não pode ser desfeito.</p>
        </div>
        <a href="{{ route('admin.empresas.remover-dados', $empresa->id) }}"
           class="inline-flex items-center px-4 py-2 mb-3 rounded-lg border border-red-600 bg-white text-sm font-semibold text-red-600 hover:bg-red-600 hover:text-white transition">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
            Excluir todas as informações desta empresa
        </a>
    </div>
</div>
</x-area-admin-layout>

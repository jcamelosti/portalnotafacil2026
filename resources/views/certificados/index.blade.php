<x-area-cliente-layout title="Certificados Digitais">
@php
    $hoje = \Carbon\Carbon::today();
    $filtroAtivo = !empty($empresaFiltro);
    $whatsapp = 'https://wa.me/' . config('suporte.whatsapp') . '?text=';
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <h1 class="text-2xl font-bold text-gray-800">Certificados digitais</h1>
            <p class="mt-1 text-sm text-gray-500">Certificados A1 usados para assinar as notas fiscais das suas empresas.</p>
        </div>
        <div class="flex flex-wrap items-center">
            <a href="{{ route('empresas-certificados.vencimentos') }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
                Vencimentos
            </a>
            <a href="{{ route('empresas-certificados.create') }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                Adicionar certificado
            </a>
        </div>
    </div>

    @include('components.mensagens')

    {{-- Indicadores --}}
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-blue-100 text-blue-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><circle cx="12" cy="14" r="2"/><path d="M12 16v3"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Certificados</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->total }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-green-100 text-green-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Dentro da validade</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->validos }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-orange-100 text-orange-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Vencem em 30 dias</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->vencendo }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-red-100 text-red-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Vencidos</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->vencidos }}</p>
            </div>
        </div>
    </div>

    {{-- Pesquisa --}}
    <div class="bg-white rounded-lg shadow-xs">
        {!! Form::open(['route' => 'empresas-certificados.index', 'method' => 'GET', 'class' => 'p-4 grid md:grid-cols-12 gap-4 items-end']) !!}
            <div class="md:col-span-8">
                <label class="block text-sm" for="empresa_filtro">
                    <span class="font-medium text-gray-700">Empresa</span>
                </label>
                {!! Form::select('empresa_id', $empresasList, $empresaFiltro, [
                    'id' => 'empresa_filtro',
                    'class' => 'block w-full mt-1 text-sm form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue',
                ]) !!}
                @if ($errors->has('empresa_id'))
                    <span class="text-xs text-red-600">{{ $errors->first('empresa_id') }}</span>
                @endif
            </div>
            <div class="flex md:col-span-4">
                <button type="submit"
                        class="inline-flex items-center justify-center flex-1 px-4 py-2 rounded-lg bg-gray-800 text-sm font-semibold text-white hover:bg-gray-900">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    Pesquisar
                </button>
                @if ($filtroAtivo)
                    <a href="{{ route('empresas-certificados.index') }}"
                       class="inline-flex items-center justify-center px-4 py-2 ml-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Limpar
                    </a>
                @endif
            </div>
        {!! Form::close() !!}
    </div>

    {{-- Listagem --}}
    <div class="bg-white rounded-lg shadow-xs overflow-hidden">
        @if ($certificados->count())
            <div class="px-5 py-3 border-b text-sm text-gray-500">
                {{ $certificados->total() }} {{ $certificados->total() == 1 ? 'certificado encontrado' : 'certificados encontrados' }}
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Empresa</th>
                            <th class="px-5 py-3">Validade</th>
                            <th class="px-5 py-3">Situação</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($certificados as $item)
                            @php
                                $dias = $item->data_validade ? $hoje->diffInDays($item->data_validade, false) : null;
                                $vencido = !is_null($dias) && $dias < 0;
                                $vencendo = !is_null($dias) && $dias >= 0 && $dias <= 30;
                                $empresa = $item->empresa;
                                $nome = optional($empresa)->razao_social ?: $item->razao_social;
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center">
                                        <span class="flex-shrink-0 flex items-center justify-center w-10 h-10 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">
                                            {{ mb_strtoupper(mb_substr($nome ?: '?', 0, 1)) }}
                                        </span>
                                        <div>
                                            <a href="{{ route('empresas-certificados.edit', $item->id) }}" class="block font-semibold text-gray-800 hover:text-blue-700 truncate" style="max-width: 24rem;" title="{{ $nome }}">
                                                {{ $nome }}
                                            </a>
                                            <span class="block text-xs text-gray-500">
                                                #{{ $item->id }}
                                                @if ($empresa)
                                                    · {{ $empresa->cpf_cnpj_fmt }}
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($item->data_validade)
                                        <span class="font-semibold text-gray-800">{{ $item->data_validade->format('d/m/Y') }}</span>
                                        <span class="block text-xs text-gray-500">
                                            @if ($dias < 0)
                                                vencido há {{ abs($dias) }} {{ abs($dias) == 1 ? 'dia' : 'dias' }}
                                            @elseif ($dias == 0)
                                                vence hoje
                                            @else
                                                {{ $dias == 1 ? 'falta 1 dia' : 'faltam ' . $dias . ' dias' }}
                                            @endif
                                        </span>
                                    @else
                                        <span class="text-gray-500">-</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($vencido)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-red-500"></span>Vencido
                                        </span>
                                    @elseif ($vencendo)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-orange-500"></span>Vence em breve
                                        </span>
                                    @elseif (!is_null($dias))
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Válido
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Sem validade
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end whitespace-no-wrap">
                                        <a href="{{ route('empresas-certificados.edit', $item->id) }}"
                                           class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Editar
                                        </a>
                                        @if (($vencido || $vencendo) && $empresa)
                                            @php
                                                $msgWhats = rawurlencode("Olá! Quero renovar o Certificado Digital da empresa {$empresa->razao_social} ({$empresa->cpf_cnpj_fmt}) e ganhar 1 ano de licença.");
                                            @endphp
                                            <a href="{{ $whatsapp . $msgWhats }}" target="_blank" rel="noopener noreferrer"
                                               class="inline-flex items-center px-3 py-1 ml-1 rounded-md border border-transparent bg-green-600 text-xs font-semibold text-white hover:bg-green-700">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                                                Renovar
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($certificados->hasPages())
                <div class="px-5 py-3 border-t">
                    {!! $certificados->links('pagination') !!}
                </div>
            @endif
        @else
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><circle cx="12" cy="14" r="2"/><path d="M12 16v3"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">{{ $filtroAtivo ? 'Nenhum certificado encontrado' : 'Você ainda não tem certificados' }}</h3>
                <p class="mt-1 max-w-md text-sm text-gray-500">
                    {{ $filtroAtivo ? 'A empresa selecionada não tem certificado cadastrado.' : 'Envie o arquivo .pfx do certificado A1 da empresa para começar a emitir notas fiscais.' }}
                </p>
                <div class="flex flex-wrap justify-center mt-5">
                    <a href="{{ route('empresas-certificados.create') }}"
                       class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                        Adicionar certificado
                    </a>
                </div>
            </div>
        @endif
    </div>
</div>

@section('jquery')
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
<script>
    new TomSelect('#empresa_filtro', {
        allowEmptyOption: true,
        placeholder: 'Todas as empresas: digite o CNPJ ou a razão social',
        render: {
            no_results: function () {
                return '<div class="no-results">Nenhuma empresa encontrada</div>';
            }
        }
    });
</script>
<style>
    .ts-wrapper { margin-top: .25rem; }
    .ts-wrapper .ts-control { border-radius: .375rem; padding: .55rem .75rem; border-color: #d2d6dc; min-height: 42px; font-size: .875rem; }
    .ts-wrapper.focus .ts-control { border-color: #76a9fa; box-shadow: 0 0 0 3px rgba(118, 169, 250, .45); }
    .ts-dropdown { font-size: .875rem; border-radius: .375rem; }
    .ts-dropdown .active { background-color: #ebf5ff; color: #1e429f; }
</style>
@endsection
</x-area-cliente-layout>

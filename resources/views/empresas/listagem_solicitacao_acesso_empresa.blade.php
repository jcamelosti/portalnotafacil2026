<x-area-cliente-layout title="Solicitações de acesso">
{{--
    Solicitações de acesso a empresas de outras contas feitas pelo usuário logado
    (EmpresasController@listagemSolicitacaoCompartilhamentoEmpresa).
    autorizado: 'S' = liberado; 'N' = aguardando liberação ou bloqueado pelo responsável (não há distinção no banco).
--}}
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <h1 class="text-2xl font-bold text-gray-800">Solicitações de acesso</h1>
            <p class="mt-1 text-sm text-gray-500">Empresas de outras contas que você pediu para gerenciar e o status de cada liberação.</p>
        </div>
        <div class="flex flex-wrap items-center">
            <a href="{{ route('empresas.index') }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/></svg>
                Minhas empresas
            </a>
            <a href="{{ route('empresas.nova-solicitar-acesso-empresa') }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                Solicitar acesso
            </a>
        </div>
    </div>

    @include('components.mensagens')

    {{-- Listagem --}}
    <div class="bg-white rounded-lg shadow-xs overflow-hidden">
        @if ($solicitacoes->total() > 0)
            <div class="px-5 py-3 border-b text-sm text-gray-500">
                {{ $solicitacoes->total() }} {{ $solicitacoes->total() === 1 ? 'solicitação encontrada' : 'solicitações encontradas' }}
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Empresa</th>
                            <th class="px-5 py-3">Responsável</th>
                            <th class="px-5 py-3">Solicitada em</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($solicitacoes as $item)
                            @php
                                $empresa = $item->empresa;
                                $nome = $empresa ? ($empresa->razao_social ?: ($empresa->nome_fantasia ?: $empresa->cpf_cnpj)) : null;
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center">
                                        <span class="flex-shrink-0 flex items-center justify-center w-10 h-10 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">
                                            {{ mb_strtoupper(mb_substr($nome ?: '?', 0, 1)) }}
                                        </span>
                                        <div>
                                            @if ($empresa)
                                                <span class="block font-semibold text-gray-800 truncate" style="max-width: 24rem;" title="{{ $nome }}">{{ $nome }}</span>
                                                <span class="block text-xs text-gray-500">{{ $empresa->cpf_cnpj_fmt }}</span>
                                            @else
                                                <span class="block font-semibold text-gray-500">Empresa indisponível</span>
                                                <span class="block text-xs text-gray-500">Removida pelo responsável</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">{{ optional($item->responsavel)->name ?? '—' }}</td>
                                <td class="px-5 py-3">{{ optional($item->created_at)->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    @if ($item->autorizado == 'S')
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Liberado
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700"
                                              title="Aguardando liberação ou bloqueado pelo responsável" style="cursor: help;">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-yellow-500"></span>Não liberado
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            {{-- Estado vazio --}}
            <div class="flex flex-col items-center px-5 py-12 text-center">
                <span class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </span>
                <h2 class="text-base font-semibold text-gray-800">Nenhuma solicitação de acesso</h2>
                <p class="mt-1 text-sm text-gray-500">Peça acesso a uma empresa de outra conta informando o CNPJ dela.</p>
                <a href="{{ route('empresas.nova-solicitar-acesso-empresa') }}"
                   class="inline-flex items-center px-4 py-2 mt-4 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                    Solicitar acesso
                </a>
            </div>
        @endif
    </div>

    {!! $solicitacoes->links('pagination') !!}
</div>
</x-area-cliente-layout>

<x-area-cliente-layout title="Empresas compartilhadas">
{{--
    Pedidos de acesso às empresas do usuário logado (EmpresasController@listagemCompartilhamentoEmpresa).
    Cada linha envia PATCH em empresas.alterar-solicitar-acesso-empresa, que ALTERNA autorizado (N -> S libera, S -> N bloqueia).
    O botão desabilita após o clique: um duplo clique alternaria duas vezes e desfaria a ação.
--}}
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <h1 class="text-2xl font-bold text-gray-800">Empresas compartilhadas</h1>
            <p class="mt-1 text-sm text-gray-500">Usuários que pediram acesso às suas empresas. Libere ou bloqueie o acesso de cada um.</p>
        </div>
        <div class="flex flex-wrap items-center">
            <a href="{{ route('empresas.index') }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/></svg>
                Minhas empresas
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
                            <th class="px-5 py-3">Solicitante</th>
                            <th class="px-5 py-3">Empresa</th>
                            <th class="px-5 py-3">Solicitada em</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($solicitacoes as $item)
                            @php
                                $solicitante = $item->solicitante;
                                $empresa = $item->empresa;
                                $nomeSolicitante = optional($solicitante)->name;
                                $nomeEmpresa = $empresa ? ($empresa->razao_social ?: ($empresa->nome_fantasia ?: $empresa->cpf_cnpj)) : null;
                                $liberado = $item->autorizado == 'S';
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center">
                                        <span class="flex-shrink-0 flex items-center justify-center w-10 h-10 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">
                                            {{ mb_strtoupper(mb_substr($nomeSolicitante ?: '?', 0, 1)) }}
                                        </span>
                                        <div>
                                            <span class="block font-semibold text-gray-800 truncate" style="max-width: 16rem;" title="{{ $nomeSolicitante }}">{{ $nomeSolicitante ?: 'Usuário removido' }}</span>
                                            @if ($solicitante)
                                                <span class="block text-xs text-gray-500 truncate" style="max-width: 16rem;">{{ $solicitante->email }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($empresa)
                                        <span class="block font-semibold text-gray-800 truncate" style="max-width: 20rem;" title="{{ $nomeEmpresa }}">{{ $nomeEmpresa }}</span>
                                        <span class="block text-xs text-gray-500">{{ $empresa->cpf_cnpj_fmt }}</span>
                                    @else
                                        <span class="block font-semibold text-gray-500">Empresa indisponível</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">{{ optional($item->created_at)->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-5 py-3">
                                    @if ($liberado)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Liberado
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700"
                                              title="Aguardando sua liberação ou bloqueado" style="cursor: help;">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-yellow-500"></span>Não liberado
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end">
                                        <form method="POST" action="{{ route('empresas.alterar-solicitar-acesso-empresa', base64_encode($item->id)) }}"
                                              x-data="{ enviando: false }" x-on:submit="enviando = true">
                                            {{ csrf_field() }}
                                            {{ method_field('patch') }}
                                            @if ($liberado)
                                                <button type="submit" :disabled="enviando"
                                                        class="inline-flex items-center px-3 py-1 rounded-md border border-red-600 bg-white text-xs font-semibold text-red-600 hover:bg-red-600 hover:text-white transition">
                                                    Bloquear acesso
                                                </button>
                                            @else
                                                <button type="submit" :disabled="enviando"
                                                        class="inline-flex items-center px-3 py-1 rounded-md bg-green-600 text-xs font-semibold text-white hover:bg-green-700">
                                                    Liberar acesso
                                                </button>
                                            @endif
                                        </form>
                                    </div>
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
                <h2 class="text-base font-semibold text-gray-800">Nenhum pedido de acesso</h2>
                <p class="mt-1 text-sm text-gray-500">Quando outro usuário pedir acesso a uma das suas empresas, o pedido aparece aqui.</p>
            </div>
        @endif
    </div>

    {!! $solicitacoes->links('pagination') !!}
</div>
</x-area-cliente-layout>

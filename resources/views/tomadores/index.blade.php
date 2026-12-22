<x-area-empresa-layout title="Tomadores">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- CABEÇALHO --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Tomadores</h1>
            <p class="mt-1 text-sm text-gray-500">{{ $total }} {{ $total == 1 ? 'tomador cadastrado' : 'tomadores cadastrados' }} para esta empresa</p>
        </div>

        <div class="flex flex-wrap items-center mt-4 md:mt-0">
            <a href="{{ route('tomadores.create_ext') }}"
               class="inline-flex items-center px-4 py-2 mr-2 mb-2 md:mb-0 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                Tomador no exterior
            </a>
            <a href="{{ route('tomadores.create') }}"
               class="inline-flex items-center px-4 py-2 mr-2 mb-2 md:mb-0 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                Cadastro manual
            </a>
            <a href="{{ route('tomadores.adicionar') }}"
               class="inline-flex items-center px-4 py-2 mb-2 md:mb-0 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Novo tomador (buscar CNPJ)
            </a>
        </div>
    </div>

    @include('components.mensagens')

    {{-- BUSCA --}}
    <div class="bg-white rounded-lg shadow-xs">
        <form method="GET" action="{{ route('tomadores.index') }}" class="p-4">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <label class="block text-sm md:col-span-10">
                    <span class="text-gray-700">Buscar tomador</span>
                    <input type="text" name="busca" value="{{ $busca }}"
                           placeholder="Razão social, nome fantasia, e-mail ou CPF/CNPJ"
                           class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
                </label>
                <div class="flex items-end md:col-span-2">
                    <button type="submit"
                            class="w-full inline-flex items-center justify-center px-4 py-2 rounded-lg bg-gray-800 text-white text-sm font-semibold hover:bg-gray-900 transition">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        Pesquisar
                    </button>
                </div>
            </div>
            @if ($busca !== '' || request()->filled('tomador_id'))
                <div class="flex justify-end mt-2">
                    <a href="{{ route('tomadores.index') }}" class="text-sm text-gray-500 hover:text-gray-700 hover:underline">Limpar busca</a>
                </div>
            @endif
        </form>
    </div>

    {{-- LISTAGEM --}}
    <div class="bg-white rounded-lg shadow-xs overflow-hidden">
        @if ($tomadores->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Tomador</th>
                            <th class="px-5 py-3">CPF/CNPJ</th>
                            <th class="px-5 py-3">Localidade</th>
                            <th class="px-5 py-3">Contato</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($tomadores as $item)
                            @php
                                $exterior = (string) $item->cidade_id === '99999';
                                // "cidade" é também uma coluna (texto, exterior): usa a relação já carregada
                                $municipio = $item->relationLoaded('cidade') ? $item->getRelation('cidade') : null;
                            @endphp
                            <tr>
                                <td class="px-5 py-3">
                                    <span class="font-semibold text-gray-800" title="{{ $item->razao_social }}">{{ Str::limit($item->razao_social, 40, '...') }}</span>
                                    @if ($item->nome_fantasia && $item->nome_fantasia !== $item->razao_social)
                                        <span class="block text-xs text-gray-500" title="{{ $item->nome_fantasia }}">{{ Str::limit($item->nome_fantasia, 40, '...') }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($exterior)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">Exterior</span>
                                    @else
                                        {{ $item->cpf_cnpj_fmt ?: '—' }}
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($exterior)
                                        {{ $item->cidade ?: '—' }}
                                        <span class="block text-xs text-gray-500">{{ trim(($item->provincia ? $item->provincia . ' · ' : '') . ($item->pais ?? '')) ?: '—' }}</span>
                                    @else
                                        {{ optional($municipio)->municipio ?? '—' }}
                                        <span class="block text-xs text-gray-500">{{ optional(optional($municipio)->estado)->sigla ?? '' }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    {{ $item->email ?: '—' }}
                                    @if ($item->telefone1 || $item->telefone2)
                                        <span class="block text-xs text-gray-500">{{ $item->telefone1 ?: $item->telefone2 }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('tomadores.edit', $item->id) }}"
                                       class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                                        Editar
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5">
                {!! $tomadores->links('pagination') !!}
            </div>
        @else
            <div class="flex flex-col items-center justify-center px-4 py-16 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                @if ($busca !== '')
                    <p class="text-base font-semibold text-gray-700">Nenhum tomador encontrado</p>
                    <p class="mt-1 text-sm text-gray-500">Nenhum resultado para "{{ $busca }}".</p>
                    <a href="{{ route('tomadores.index') }}" class="mt-4 text-sm font-semibold text-blue-700 hover:underline">Limpar busca</a>
                @else
                    <p class="text-base font-semibold text-gray-700">Nenhum tomador cadastrado</p>
                    <p class="mt-1 text-sm text-gray-500">Cadastre os clientes para quem a empresa presta serviços.</p>
                    <a href="{{ route('tomadores.adicionar') }}"
                       class="mt-4 inline-flex items-center px-5 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                        Cadastrar primeiro tomador
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>
</x-area-empresa-layout>

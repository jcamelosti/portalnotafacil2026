<x-area-admin-layout title="Empresas">
@php
    $hoje = \Carbon\Carbon::today();
    $filtroAtivo = !empty($pesquisa['empresa_id']) || !empty($pesquisa['cidade_id']);
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <h1 class="text-2xl font-bold text-gray-800">Empresas</h1>
            <p class="mt-1 text-sm text-gray-500">Todas as empresas cadastradas no portal, com responsável e situação da licença.</p>
        </div>
        <div class="flex flex-wrap items-center">
            <a href="{{ route('admin.empresas.por-estado') }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                Por cidade/estado
            </a>
            <a href="{{ route('admin.empresas.create') }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                Adicionar empresa
            </a>
        </div>
    </div>

    @include('components.mensagens')

    {{-- Indicadores (todas as empresas) --}}
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-blue-100 text-blue-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Empresas</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->total }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-green-100 text-green-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Licença ativa</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->licencas_ativas }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-red-100 text-red-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Sem licença ativa</p>
                <p class="text-xl font-bold text-gray-800">{{ max(0, (int) $resumo->total - (int) $resumo->licencas_ativas) }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-purple-100 text-purple-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">MEI</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->mei }}</p>
            </div>
        </div>
    </div>

    {{-- Pesquisa --}}
    <div class="bg-white rounded-lg shadow-xs">
        {!! Form::open(['route' => 'admin.empresas.index', 'method' => 'GET', 'class' => 'p-4 grid md:grid-cols-12 gap-4 items-end']) !!}
            <div class="md:col-span-5">
                <label class="block text-sm font-medium text-gray-700" for="empresa_filtro">Empresa</label>
                {!! Form::select('empresa_id', $empresasList, $pesquisa['empresa_id'] ?? null, [
                    'id' => 'empresa_filtro', 'class' => 'block w-full mt-1 text-sm form-select',
                ]) !!}
            </div>
            <div class="md:col-span-4">
                <label class="block text-sm font-medium text-gray-700" for="cidade_filtro">Cidade atendida</label>
                <select name="cidade_id" id="cidade_filtro" class="block w-full mt-1 text-sm form-select">
                    <option value="">Todas as cidades</option>
                    @foreach ($cidades as $cidade)
                        @if ($cidade->total_empresas > 0)
                            <option value="{{ $cidade->codigo }}" {{ (string) ($pesquisa['cidade_id'] ?? '') === (string) $cidade->codigo ? 'selected' : '' }}>{{ $cidade->municipio }} ({{ $cidade->total_empresas }})</option>
                        @endif
                    @endforeach
                </select>
            </div>
            <div class="flex md:col-span-3">
                <button type="submit"
                        class="inline-flex items-center justify-center flex-1 px-4 py-2 rounded-lg bg-gray-800 text-sm font-semibold text-white hover:bg-gray-900">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    Pesquisar
                </button>
                @if ($filtroAtivo)
                    <a href="{{ route('admin.empresas.index') }}"
                       class="inline-flex items-center justify-center px-4 py-2 ml-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Limpar
                    </a>
                @endif
            </div>
        {!! Form::close() !!}
    </div>

    {{-- Listagem --}}
    <div class="bg-white rounded-lg shadow-xs">
        @if ($empresas->count())
            <div class="px-5 py-3 border-b text-sm text-gray-500">
                {{ $empresas->total() }} {{ $empresas->total() === 1 ? 'empresa encontrada' : 'empresas encontradas' }}
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Empresa</th>
                            <th class="px-5 py-3">Município</th>
                            <th class="px-5 py-3">Responsável</th>
                            <th class="px-5 py-3">Licença</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($empresas as $item)
                            @php
                                $validade = $item->validade_licenca ? \Carbon\Carbon::parse($item->validade_licenca) : null;
                                $licencaAtiva = $validade && $validade->gte($hoje);
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center">
                                        <span class="flex-shrink-0 flex items-center justify-center w-10 h-10 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">
                                            {{ mb_strtoupper(mb_substr($item->razao_social ?: $item->nome_fantasia ?: '?', 0, 1)) }}
                                        </span>
                                        <div>
                                            <a href="{{ route('admin.empresas.edit', $item->id) }}" class="block font-semibold text-gray-800 hover:text-blue-700 truncate" style="max-width: 22rem;" title="{{ $item->razao_social }}">
                                                {{ $item->razao_social ?: $item->nome_fantasia }}
                                            </a>
                                            <span class="block text-xs text-gray-500">
                                                #{{ $item->id }} · {{ $item->cpf_cnpj_fmt }}
                                                @if ($item->is_mei == '1')
                                                    · <span class="font-semibold text-purple-700">MEI</span>
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-gray-600">{{ optional($item->cidade)->municipio ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="block text-gray-800 truncate" style="max-width: 14rem;">{{ optional($item->responsavel)->name ?? 'Não informado' }}</span>
                                    @if (optional($item->responsavel)->email)
                                        <span class="block text-xs text-gray-500 truncate" style="max-width: 14rem;">{{ $item->responsavel->email }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($licencaAtiva)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Ativa
                                        </span>
                                        <span class="block mt-1 text-xs text-gray-500">até {{ $validade->format('d/m/Y') }}</span>
                                    @elseif ($validade)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-red-500"></span>Vencida
                                        </span>
                                        <span class="block mt-1 text-xs text-gray-500">em {{ $validade->format('d/m/Y') }}</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Sem licença
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="flex items-center justify-end whitespace-no-wrap">
                                    <a href="{{ route('admin.empresas.edit', $item->id) }}"
                                       class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                        Editar
                                    </a>
                                    <a href="{{ route('admin.licencas.licenca', $item->id) }}"
                                       class="inline-flex items-center px-3 py-1 ml-1 rounded-md border border-transparent bg-green-600 text-xs font-semibold text-white hover:bg-green-700">
                                        Liberar licença
                                    </a>
                                    <a href="{{ route('admin.licencas.edit', $item->id) }}"
                                       class="inline-flex items-center px-3 py-1 ml-1 rounded-md border border-transparent bg-indigo-600 text-xs font-semibold text-white hover:bg-indigo-700">
                                        Editar licença
                                    </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($empresas->hasPages())
                <div class="px-5 py-3 border-t">
                    {!! $empresas->links('pagination') !!}
                </div>
            @endif
        @else
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">Nenhuma empresa encontrada</h3>
                <p class="mt-1 max-w-md text-sm text-gray-500">{{ $filtroAtivo ? 'A pesquisa não retornou resultados.' : 'Nenhuma empresa cadastrada até o momento.' }}</p>
                @if ($filtroAtivo)
                    <a href="{{ route('admin.empresas.index') }}"
                       class="inline-flex items-center px-4 py-2 mt-5 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Limpar pesquisa
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>

@section('jquery')
    @include('empresas._tom-select', ['seletores' => ['#empresa_filtro', '#cidade_filtro']])
@endsection
</x-area-admin-layout>

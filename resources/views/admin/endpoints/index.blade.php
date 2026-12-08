<x-area-admin-layout title="Endpoints de Emissão">
@php
    $provedores = \App\Models\EndPoint::PROVEDORES;
    $filtroAtivo = collect($filtros)->filter(fn ($valor) => $valor !== '')->isNotEmpty();
    $corProvedor = ['issnet' => 'indigo', 'fiorilli' => 'purple', 'nacional' => 'blue', 'outros' => 'gray'];
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <h1 class="text-2xl font-bold text-gray-800">Endpoints de Emissão</h1>
            <p class="mt-1 text-sm text-gray-500">Municípios liberados para emissão, com provedor e URLs dos webservices. Só municípios com endpoint aparecem no cadastro de empresa.</p>
        </div>
        <div class="flex flex-wrap items-center">
            <a href="{{ route('admin.endpoints.create') }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
                Adicionar endpoint
            </a>
        </div>
    </div>

    @include('components.mensagens')

    {{-- Indicadores (todos os endpoints) --}}
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-blue-100 text-blue-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Municípios liberados</p>
                <p class="text-xl font-bold text-gray-800">{{ number_format((int) $resumo->total, 0, ',', '.') }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-indigo-100 text-indigo-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect width="20" height="8" x="2" y="2" rx="2"/><rect width="20" height="8" x="2" y="14" rx="2"/><path d="M6 6h.01"/><path d="M6 18h.01"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Webservice próprio</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->webservice }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-green-100 text-green-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Com empresas</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->com_empresas }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="flex-shrink-0 p-3 mr-4 rounded-full bg-red-100 text-red-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/></svg>
            </div>
            <div>
                <p class="text-xs font-semibold uppercase text-gray-500">Inativos</p>
                <p class="text-xl font-bold text-gray-800">{{ (int) $resumo->inativos }}</p>
            </div>
        </div>
    </div>

    {{-- Pesquisa --}}
    <div class="bg-white rounded-lg shadow-xs">
        {!! Form::open(['route' => 'admin.endpoints.index', 'method' => 'GET', 'class' => 'p-4 grid md:grid-cols-12 gap-4 items-end']) !!}
            <div class="md:col-span-3">
                <label class="block text-sm font-medium text-gray-700" for="q">Município</label>
                <input type="text" name="q" id="q" value="{{ $filtros['q'] }}" maxlength="60" placeholder="Nome ou código IBGE"
                       class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700" for="uf_filtro">UF</label>
                {!! Form::select('uf_id', ['' => 'Todas'] + $ufs, $filtros['uf_id'], ['id' => 'uf_filtro', 'class' => 'block w-full mt-1 text-sm form-select']) !!}
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700" for="provedor_filtro">Provedor</label>
                {!! Form::select('provedor', ['' => 'Todos'] + $provedores, $filtros['provedor'], ['id' => 'provedor_filtro', 'class' => 'block w-full mt-1 text-sm form-select']) !!}
            </div>
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-gray-700" for="status_filtro">Status</label>
                {!! Form::select('status', ['' => 'Todos', '1' => 'Ativo', '0' => 'Inativo'], $filtros['status'], ['id' => 'status_filtro', 'class' => 'block w-full mt-1 text-sm form-select']) !!}
            </div>
            <div class="flex md:col-span-3">
                <button type="submit"
                        class="inline-flex items-center justify-center flex-1 px-4 py-2 rounded-lg bg-gray-800 text-sm font-semibold text-white hover:bg-gray-900">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    Pesquisar
                </button>
                @if ($filtroAtivo)
                    <a href="{{ route('admin.endpoints.index') }}"
                       class="inline-flex items-center justify-center px-4 py-2 ml-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Limpar
                    </a>
                @endif
            </div>
        {!! Form::close() !!}
    </div>

    {{-- Listagem --}}
    <div class="bg-white rounded-lg shadow-xs overflow-hidden">
        @if ($endpoints->count())
            <div class="px-5 py-3 border-b text-sm text-gray-500">
                {{ number_format($endpoints->total(), 0, ',', '.') }} {{ $endpoints->total() === 1 ? 'endpoint encontrado' : 'endpoints encontrados' }}
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Município</th>
                            <th class="px-5 py-3">Provedor</th>
                            <th class="px-5 py-3">URLs</th>
                            <th class="px-5 py-3">Empresas</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($endpoints as $item)
                            @php $cor = $corProvedor[$item->provedor] ?? 'gray'; @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center">
                                        <span class="flex-shrink-0 flex items-center justify-center w-10 h-10 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">
                                            {{ mb_strtoupper(mb_substr($item->municipio_nome ?: '?', 0, 1)) }}
                                        </span>
                                        <div>
                                            <a href="{{ route('admin.endpoints.edit', $item) }}" class="block font-semibold text-gray-800 hover:text-blue-700 truncate" style="max-width: 18rem;" title="{{ $item->municipio_nome }}">
                                                @if ($item->municipio_nome)
                                                    {{ $item->municipio_nome }}{{ $item->uf_sigla ? ' / ' . $item->uf_sigla : '' }}
                                                @else
                                                    <span class="text-red-600">Município não encontrado</span>
                                                @endif
                                            </a>
                                            <span class="block text-xs text-gray-500">#{{ $item->id }} · IBGE {{ $item->codigo_municipio }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-{{ $cor }}-100 text-{{ $cor }}-700">
                                        {{ $provedores[$item->provedor] ?? ($item->provedor ?: 'Não informado') }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-xs">
                                    @if (\App\Models\EndPoint::urlUtilizada($item->url_endpoint) || \App\Models\EndPoint::urlUtilizada($item->url_endpoint2))
                                        <span class="block truncate text-gray-700" style="max-width: 24rem;" title="{{ $item->url_endpoint }}"><b class="text-gray-500">Prod.</b> {{ $item->url_endpoint }}</span>
                                        <span class="block truncate text-gray-500" style="max-width: 24rem;" title="{{ $item->url_endpoint2 }}"><b>Hom.</b> {{ $item->url_endpoint2 }}</span>
                                    @else
                                        <span class="text-gray-400">Não utiliza webservice</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($item->empresas_count)
                                        <a href="{{ route('admin.empresas.index', ['cidade_id' => $item->codigo_municipio]) }}"
                                           class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700 hover:bg-green-200">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>{{ $item->empresas_count }} {{ $item->empresas_count == 1 ? 'empresa' : 'empresas' }}
                                        </a>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Sem empresas
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ((int) $item->status === 1)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Ativo
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Inativo
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center justify-end">
                                        <a href="{{ route('admin.endpoints.edit', $item) }}"
                                           class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                            Editar
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($endpoints->hasPages())
                <div class="px-5 py-3 border-t">
                    {!! $endpoints->links('pagination') !!}
                </div>
            @endif
        @else
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">Nenhum endpoint encontrado</h3>
                <p class="mt-1 max-w-md text-sm text-gray-500">
                    {{ $filtroAtivo ? 'Nenhum endpoint corresponde aos filtros informados.' : 'Nenhum endpoint cadastrado até o momento.' }}
                </p>
                @if ($filtroAtivo)
                    <a href="{{ route('admin.endpoints.index') }}"
                       class="inline-flex items-center px-4 py-2 mt-5 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Limpar pesquisa
                    </a>
                @else
                    <a href="{{ route('admin.endpoints.create') }}"
                       class="inline-flex items-center px-4 py-2 mt-5 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                        Adicionar endpoint
                    </a>
                @endif
            </div>
        @endif
    </div>
</div>
</x-area-admin-layout>

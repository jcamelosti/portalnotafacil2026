<x-area-admin-layout title="Usuários">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <h1 class="text-2xl font-bold text-gray-800">Usuários</h1>
            <p class="mt-1 text-sm text-gray-500">Contas de acesso ao portal: clientes e administradores.</p>
        </div>
        <a href="{{ route('admin.usuarios.create') }}"
           class="inline-flex items-center px-4 py-2 mb-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
            Novo usuário
        </a>
    </div>

    @include('components.mensagens')

    {{-- Indicadores --}}
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="p-3 mr-4 rounded-full bg-blue-100 text-blue-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-600">Usuários</p>
                <p class="text-lg font-semibold text-gray-700">{{ number_format($resumo->total, 0, ',', '.') }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="p-3 mr-4 rounded-full bg-purple-100 text-purple-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-600">Administradores</p>
                <p class="text-lg font-semibold text-gray-700">{{ number_format($resumo->administradores, 0, ',', '.') }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="p-3 mr-4 rounded-full bg-red-100 text-red-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-600">E-mail não verificado</p>
                <p class="text-lg font-semibold text-gray-700">{{ number_format($resumo->nao_verificados, 0, ',', '.') }}</p>
            </div>
        </div>
        <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
            <div class="p-3 mr-4 rounded-full bg-orange-100 text-orange-600">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-600">Sem WhatsApp</p>
                <p class="text-lg font-semibold text-gray-700">{{ number_format($resumo->sem_whatsapp, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="bg-white rounded-lg shadow-xs px-5 py-4">
        {!! Form::open(['route' => 'admin.usuarios.index', 'method' => 'GET']) !!}
            <div class="grid md:grid-cols-12 gap-4 items-end">
                <label class="block text-sm md:col-span-4">
                    <span class="font-medium text-gray-700">Usuário</span>
                    {!! Form::select('user_id', $usersList, $pesquisa['user_id'] ?? null, ['id' => 'user_filtro', 'class' => 'block w-full mt-1 text-sm form-select']) !!}
                </label>
                <label class="block text-sm md:col-span-4">
                    <span class="font-medium text-gray-700">Nome ou e-mail</span>
                    <input type="text" name="busca" value="{{ $pesquisa['busca'] ?? '' }}" placeholder="Parte do nome ou e-mail"
                           class="block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue">
                </label>
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Perfil</span>
                    {!! Form::select('perfil', ['' => 'Todos', '1' => 'Administradores', '0' => 'Clientes'], $pesquisa['perfil'] ?? '', ['class' => 'block w-full mt-1 text-sm form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue']) !!}
                </label>
                <div class="flex md:col-span-2">
                    <button type="submit" class="flex-1 inline-flex items-center justify-center px-4 py-2 rounded-lg bg-gray-800 text-sm font-semibold text-white hover:bg-gray-700">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        Filtrar
                    </button>
                    @if (array_filter($pesquisa ?? [], fn ($v) => $v !== null && $v !== ''))
                        <a href="{{ route('admin.usuarios.index') }}" class="ml-2 inline-flex items-center px-3 py-2 rounded-lg border border-gray-300 bg-white text-sm text-gray-700 hover:bg-gray-50">Limpar</a>
                    @endif
                </div>
            </div>
        {!! Form::close() !!}
    </div>

    {{-- Listagem --}}
    <div class="bg-white rounded-lg shadow-xs">
        <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100">
            <h2 class="text-sm font-semibold text-gray-700">{{ $users->total() }} usuário(s) encontrado(s)</h2>
        </div>

        @if ($users->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Usuário</th>
                            <th class="px-5 py-3">Perfil</th>
                            <th class="px-5 py-3">Contato</th>
                            <th class="px-5 py-3 text-center">Empresas</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($users as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <div class="flex items-center">
                                        <div class="flex items-center justify-center flex-shrink-0 w-9 h-9 mr-3 rounded-full {{ $item->is_admin == '1' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }} text-sm font-bold">
                                            {{ mb_strtoupper(mb_substr($item->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <a href="{{ route('admin.usuarios.show', $item->id) }}" class="font-semibold text-gray-800 hover:text-blue-600">{{ $item->name }}</a>
                                            @if ($item->id === auth()->id())
                                                <span class="ml-1 text-xs text-gray-500">(você)</span>
                                            @endif
                                            <p class="text-xs text-gray-500">#{{ $item->id }} · desde {{ optional($item->created_at)->format('d/m/Y') }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($item->is_admin == '1')
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-purple-500"></span>Administrador
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Cliente
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex items-center">
                                        <span>{{ $item->email }}</span>
                                        @if ($item->email_verified_at)
                                            <span class="ml-2 inline-flex items-center px-2 rounded-full text-xs font-semibold bg-green-100 text-green-700" title="Verificado em {{ $item->email_verified_at->format('d/m/Y H:i') }}">verificado</span>
                                        @else
                                            <span class="ml-2 inline-flex items-center px-2 rounded-full text-xs font-semibold bg-red-100 text-red-700">não verificado</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs {{ $item->whatsapp ? 'text-gray-500' : 'text-orange-600' }}">
                                        {{ $item->whatsapp ? 'WhatsApp: ' . $item->whatsapp : 'WhatsApp não cadastrado' }}
                                    </p>
                                </td>
                                <td class="px-5 py-3 text-center">
                                    <span class="text-base font-semibold text-gray-800">{{ $item->empresas_count }}</span>
                                    @if ($item->empresas_compartilhadas_count)
                                        <p class="text-xs text-gray-500">+ {{ $item->empresas_compartilhadas_count }} compartilhada(s)</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('admin.usuarios.show', $item->id) }}"
                                       class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/></svg>
                                        Empresas
                                    </a>
                                    <a href="{{ route('admin.usuarios.edit', $item->id) }}"
                                       class="ml-1 inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                        Editar
                                    </a>
                                    @if ($item->id !== auth()->id())
                                        <a href="{{ route('admin.usuarios.excluir', $item->id) }}" title="Excluir usuário"
                                           class="ml-1 inline-flex items-center px-2 py-1 rounded-md border border-red-200 bg-white text-xs font-semibold text-red-600 hover:bg-red-50">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($users->hasPages())
                <div class="px-5 py-3 border-t">
                    {!! $users->links('pagination') !!}
                </div>
            @endif
        @else
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">Nenhum usuário encontrado</h3>
                <p class="mt-1 text-sm text-gray-500">Ajuste os filtros ou limpe a pesquisa.</p>
            </div>
        @endif
    </div>
</div>

@include('empresas._tom-select', ['seletores' => ['#user_filtro']])
</x-area-admin-layout>

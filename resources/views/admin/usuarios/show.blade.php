<x-area-admin-layout title="Empresas por Usuário">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div>
        <a href="{{ route('admin.usuarios.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para usuários
        </a>
    </div>

    @include('components.mensagens')

    {{-- Cartão do usuário --}}
    <div class="bg-white rounded-lg shadow-xs px-5 py-5">
        <div class="flex flex-wrap items-center justify-between">
            <div class="flex items-center mb-3 mr-4">
                <div class="flex items-center justify-center flex-shrink-0 w-12 h-12 mr-4 rounded-full {{ $user->is_admin == '1' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700' }} text-lg font-bold">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div>
                    <div class="flex flex-wrap items-center">
                        <h1 class="mr-3 text-2xl font-bold text-gray-800">{{ $user->name }}</h1>
                        @if ($user->is_admin == '1')
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">
                                <span class="w-2 h-2 mr-1 rounded-full bg-purple-500"></span>Administrador
                            </span>
                        @else
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Cliente
                            </span>
                        @endif
                    </div>
                    <p class="text-sm text-gray-500">
                        {{ $user->email }}
                        @if ($user->whatsapp) · WhatsApp {{ $user->whatsapp }} @endif
                        · #{{ $user->id }}, desde {{ optional($user->created_at)->format('d/m/Y') }}
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center">
                <div class="px-4 mb-3 mr-4 text-center border-r border-gray-200">
                    <p class="text-2xl font-bold text-blue-600">{{ $empresas->total() }}</p>
                    <p class="text-xs font-semibold uppercase text-gray-500">Empresas</p>
                </div>
                <a href="{{ route('admin.usuarios.edit', $user->id) }}"
                   class="inline-flex items-center px-4 py-2 mb-3 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    Editar
                </a>
                @if ($user->id !== auth()->id())
                    <a href="{{ route('admin.usuarios.excluir', $user->id) }}"
                       class="inline-flex items-center px-4 py-2 mb-3 rounded-lg border border-red-200 bg-white text-sm font-semibold text-red-600 hover:bg-red-50">
                        Excluir
                    </a>
                @endif
            </div>
        </div>
    </div>

    {{-- Empresas --}}
    <div class="bg-white rounded-lg shadow-xs">
        <div class="px-5 py-3 border-b border-gray-100">
            <h2 class="text-sm font-semibold text-gray-700">Empresas próprias e compartilhadas</h2>
            <p class="text-xs text-gray-500">Somente empresas com licença e plano cadastrados.</p>
        </div>

        @if ($empresas->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Empresa</th>
                            <th class="px-5 py-3">Vínculo</th>
                            <th class="px-5 py-3">Plano</th>
                            <th class="px-5 py-3">Licença</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($empresas as $empresa)
                            @php
                                $validade = $empresa->validate_licenca ? \Carbon\Carbon::parse($empresa->validate_licenca)->startOfDay() : null;
                                $dias = $validade ? now()->startOfDay()->diffInDays($validade, false) : null;
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <p class="font-semibold text-gray-800">{{ $empresa->razao_social }}</p>
                                    <p class="text-xs text-gray-500">#{{ $empresa->id }} · {{ $empresa->cpf_cnpj }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($empresa->user_id == $user->id)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-blue-500"></span>Própria
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-yellow-500"></span>Compartilhada
                                        </span>
                                        <p class="mt-1 text-xs text-gray-500">de {{ $empresa->name }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3">{{ $empresa->plano_nome ?: '-' }}</td>
                                <td class="px-5 py-3">
                                    @if (is_null($validade))
                                        <span class="text-xs text-gray-500">-</span>
                                    @elseif ($dias < 0)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-red-500"></span>Vencida
                                        </span>
                                    @elseif ($dias <= 30)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-800">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-yellow-500"></span>Vence em {{ $dias }} dia(s)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Ativa
                                        </span>
                                    @endif
                                    @if ($validade)
                                        <p class="mt-1 text-xs text-gray-500">até {{ $validade->format('d/m/Y') }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('admin.empresas.edit', $empresa->id) }}"
                                       class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50">
                                        Abrir empresa
                                    </a>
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
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/></svg>
                </div>
                <h3 class="text-base font-semibold text-gray-800">Nenhuma empresa vinculada</h3>
                <p class="mt-1 text-sm text-gray-500">Este usuário não tem empresas próprias nem compartilhadas com licença.</p>
            </div>
        @endif
    </div>
</div>
</x-area-admin-layout>

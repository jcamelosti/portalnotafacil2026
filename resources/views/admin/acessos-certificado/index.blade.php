<x-area-admin-layout title="Acessos por Certificado">
@php
    $cores = ['login' => 'blue', 'vinculo' => 'green', 'revogacao' => 'gray', 'contestacao' => 'red'];
    $fmt = fn ($cnpj) => \App\Utilitarios\Utilitarios::formatar('cnpj', $cnpj);
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Acessos por Certificado</h1>
        <p class="mt-1 text-sm text-gray-500">Certificados (e-CNPJ) vinculados a usuários, histórico de logins e contestações de titularidade.</p>
    </div>

    @include('components.mensagens')

    <div class="bg-white rounded-lg shadow-xs">
        <form method="GET" action="{{ route('admin.acessos-certificado.index') }}" class="p-4 grid md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-5">
                <label class="block text-sm font-medium text-gray-700" for="cnpj">CNPJ</label>
                <input type="text" name="cnpj" id="cnpj" value="{{ $filtros['cnpj'] }}" maxlength="18" class="block w-full mt-1 text-sm form-input">
            </div>
            <div class="md:col-span-4">
                <label class="block text-sm font-medium text-gray-700" for="evento">Evento do histórico</label>
                <select name="evento" id="evento" class="block w-full mt-1 text-sm form-select">
                    <option value="">Todos</option>
                    @foreach ($eventos as $valor => $rotulo)
                        <option value="{{ $valor }}" {{ $filtros['evento'] === $valor ? 'selected' : '' }}>{{ $rotulo }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex md:col-span-3">
                <button type="submit" class="inline-flex items-center justify-center flex-1 px-4 py-2 rounded-lg bg-gray-800 text-sm font-semibold text-white hover:bg-gray-900">Pesquisar</button>
                @if ($filtros['cnpj'] !== '' || $filtros['evento'] !== '')
                    <a href="{{ route('admin.acessos-certificado.index') }}" class="inline-flex items-center justify-center px-4 py-2 ml-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">Limpar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="bg-white rounded-lg shadow-xs overflow-hidden">
        <h2 class="px-5 py-3 border-b text-base font-semibold text-gray-800">Vínculos ativos</h2>
        @if ($acessos->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">CNPJ</th>
                            <th class="px-5 py-3">Usuário</th>
                            <th class="px-5 py-3">Vinculado em</th>
                            <th class="px-5 py-3">Último acesso</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($acessos as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3 font-semibold text-gray-800">{{ $fmt($item->cnpj) }}</td>
                                <td class="px-5 py-3">{{ $item->user->name }}<span class="block text-xs text-gray-500">#{{ $item->user_id }} · {{ $item->user->email }}</span></td>
                                <td class="px-5 py-3">{{ $item->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3">{{ $item->ultimo_acesso_em ? $item->ultimo_acesso_em->format('d/m/Y H:i') : 'Nunca' }}</td>
                                <td class="px-5 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.acessos-certificado.destroy', $item->id) }}" onsubmit="return confirm('Remover o vínculo? Quem tiver o certificado poderá se identificar e vinculá-lo de novo.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1 rounded-lg border border-red-300 bg-white text-sm font-semibold text-red-700 hover:bg-red-50">Remover</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t">{{ $acessos->links() }}</div>
        @else
            <p class="px-5 py-6 text-sm text-gray-500">Nenhum certificado vinculado.</p>
        @endif
    </div>

    <div class="bg-white rounded-lg shadow-xs overflow-hidden">
        <h2 class="px-5 py-3 border-b text-base font-semibold text-gray-800">Histórico</h2>
        @if ($logs->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">Data</th>
                            <th class="px-5 py-3">Evento</th>
                            <th class="px-5 py-3">CNPJ</th>
                            <th class="px-5 py-3">Usuário</th>
                            <th class="px-5 py-3">IP</th>
                            <th class="px-5 py-3">Detalhes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($logs as $log)
                            @php $cor = $cores[$log->evento] ?? 'gray'; @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3 whitespace-no-wrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3 whitespace-no-wrap"><span class="px-2 py-1 text-xs font-semibold rounded-full bg-{{ $cor }}-100 text-{{ $cor }}-700">{{ $eventos[$log->evento] ?? $log->evento }}</span></td>
                                <td class="px-5 py-3 whitespace-no-wrap">{{ $fmt($log->cnpj) }}</td>
                                <td class="px-5 py-3">{{ $log->user ? $log->user->name . ' (#' . $log->user_id . ')' : '—' }}</td>
                                <td class="px-5 py-3 whitespace-no-wrap" title="{{ $log->user_agent }}">{{ $log->ip }}</td>
                                <td class="px-5 py-3 text-xs">
                                    @foreach (array_filter($log->detalhes ?? []) as $campo => $valor)
                                        <span class="block"><b>{{ str_replace('_', ' ', $campo) }}:</b> {{ $valor }}</span>
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t">{{ $logs->links() }}</div>
        @else
            <p class="px-5 py-6 text-sm text-gray-500">Nenhum registro encontrado.</p>
        @endif
    </div>
</div>
</x-area-admin-layout>

<x-area-admin-layout title="Migrações do Banco">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Migrações do Banco') }}
        </h2>
    </x-slot>

    <div class="w-full px-4 py-6 sm:px-6 lg:px-8">

        <div class="bg-white shadow-xl rounded-lg py-1">
            <h1 class="px-4 py-3">
                Migrações do Banco
                <p class="mt-1 text-sm text-gray-500">
                    Aplica as migrations pendentes (<code>php artisan migrate --force</code>) no banco desta instalação
                </p>
            </h1>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 px-4 pb-4">
                <div class="rounded-lg border-l-4 {{ count($pendentes) ? 'border-orange-500 bg-orange-50' : 'border-green-500 bg-green-50' }} px-4 py-3">
                    <p class="text-xs font-semibold uppercase {{ count($pendentes) ? 'text-orange-700' : 'text-green-700' }}">Pendentes</p>
                    <p class="text-2xl font-bold text-gray-800">{{ count($pendentes) }}</p>
                </div>
                <div class="rounded-lg border-l-4 border-blue-500 bg-blue-50 px-4 py-3">
                    <p class="text-xs font-semibold uppercase text-blue-700">Executadas</p>
                    <p class="text-2xl font-bold text-gray-800">{{ $totalExecutadas }}</p>
                </div>
                <div class="rounded-lg border-l-4 border-gray-500 bg-gray-50 px-4 py-3">
                    <p class="text-xs font-semibold uppercase text-gray-700">Arquivos de migration</p>
                    <p class="text-2xl font-bold text-gray-800">{{ $totalArquivos }}</p>
                </div>
            </div>
        </div>

        @include('components.mensagens')

        @if (session('saida_migrate'))
            <div class="mt-5 bg-white rounded-lg shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b bg-gray-50">
                    <h3 class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Saída da última execução</h3>
                </div>
                <pre class="px-4 py-3 text-xs text-gray-100 bg-gray-900 overflow-x-auto">{{ session('saida_migrate') }}</pre>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-5">

            {{-- Pendentes + executar --}}
            <div class="bg-white rounded-lg shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b bg-gray-50">
                    <h3 class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Migrations pendentes</h3>
                </div>

                @if (!$repositorioExiste)
                    <p class="px-4 py-4 text-sm text-orange-700">A tabela de controle de migrations ainda não existe; ela será criada na primeira execução.</p>
                @endif

                @forelse ($pendentes as $migracao)
                    <div class="px-4 py-2 border-b font-mono text-xs text-gray-800 break-all">{{ $migracao }}</div>
                @empty
                    <p class="px-4 py-4 text-sm text-gray-500">Nenhuma migration pendente. O banco está atualizado.</p>
                @endforelse

                <div class="px-4 py-4 bg-gray-50 border-t border-gray-200">
                    <div class="px-3 py-2 mb-3 rounded-md bg-yellow-50 border border-yellow-200 text-xs text-yellow-800">
                        As alterações de estrutura são aplicadas <strong>diretamente no banco em uso</strong>.
                        Faça backup antes de executar em produção.
                    </div>

                    <form method="POST" action="{{ route('admin.migracoes.executar') }}"
                          x-data="{ enviando: false }"
                          @submit="if (!confirm('Executar {{ count($pendentes) }} migration(s) pendente(s) agora?')) { $event.preventDefault(); return; } enviando = true">
                        @csrf
                        <button type="submit" {{ count($pendentes) ? '' : 'disabled' }} :disabled="enviando"
                                class="w-full inline-flex justify-center rounded-md border border-transparent px-4 py-2 text-sm font-medium text-white shadow-sm {{ count($pendentes) ? 'bg-orange-600 hover:bg-orange-700' : 'bg-gray-400 cursor-not-allowed' }}">
                            <span x-show="!enviando">Executar migrations pendentes</span>
                            <span x-show="enviando" style="display: none;">Executando...</span>
                        </button>
                    </form>
                </div>
            </div>

            {{-- Últimas executadas --}}
            <div class="bg-white rounded-lg shadow-xs overflow-hidden">
                <div class="px-4 py-3 border-b bg-gray-50">
                    <h3 class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Últimas executadas</h3>
                </div>
                <div class="w-full overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b">
                                <th class="px-4 py-3">Migration</th>
                                <th class="px-4 py-3 text-center">Lote</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            @forelse ($ultimas as $m)
                                <tr class="text-xs text-gray-700">
                                    <td class="px-4 py-2 font-mono break-all">{{ $m->migration }}</td>
                                    <td class="px-4 py-2 text-center">{{ $m->batch }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="px-4 py-4 text-sm text-gray-500">Nenhuma migration executada.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-area-admin-layout>

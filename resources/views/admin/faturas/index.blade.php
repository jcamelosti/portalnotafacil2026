<x-area-admin-layout title="Cobranças">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Faturas') }}
        </h2>
    </x-slot>

    @php
        $statusAtual = (string) ($filtros['status'] ?? '');
        $opcoesStatus = ['' => 'Todos'] + $statusFatura->mapWithKeys(fn ($s) => [$s->id => trim($s->nome)])->all();
        $urlAlterarStatus = route('admin.faturas.alterar-status', '__ID__');
    @endphp

    <div class="w-full px-4 py-6 sm:px-6 lg:px-8"
         x-data="{
            aberto: false,
            acao: '',
            numDoc: '',
            cliente: '',
            statusAtual: '',
            statusNovo: '',
            abrir(el) {
                this.acao = '{{ $urlAlterarStatus }}'.replace('__ID__', el.dataset.id);
                this.numDoc = el.dataset.numDoc;
                this.cliente = el.dataset.cliente;
                this.statusAtual = el.dataset.status;
                this.statusNovo = el.dataset.status;
                this.aberto = true;
            }
         }"
         @keydown.escape.window="aberto = false">

        {{-- Cabeçalho + indicadores --}}
        <div class="bg-white shadow-xl rounded-lg py-1">
            <h1 class="px-4 py-3">
                Faturas
                <p class="mt-1 text-sm text-gray-500">
                    Faturas de cobrança de licenças e créditos dos clientes
                </p>
            </h1>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 px-4 pb-4">
                <div class="rounded-lg border-l-4 border-green-500 bg-green-50 px-4 py-3">
                    <p class="text-xs font-semibold uppercase text-green-700">Recebimentos do mês</p>
                    <p class="text-2xl font-bold text-gray-800">R$ {{ number_format($totais['total_mes'], 2, ',', '.') }}</p>
                </div>
                <div class="rounded-lg border-l-4 border-blue-500 bg-blue-50 px-4 py-3">
                    <p class="text-xs font-semibold uppercase text-blue-700">Recebimentos do dia · {{ date('d/m/Y') }}</p>
                    <p class="text-2xl font-bold text-gray-800">R$ {{ number_format($totais['total_dia'], 2, ',', '.') }}</p>
                </div>
            </div>

            {{-- Filtro rápido por status --}}
            <div class="flex flex-wrap items-center px-4 pb-4">
                <a href="{{ route('admin.faturas.index', array_filter(['busca' => $filtros['busca']])) }}"
                   class="inline-flex items-center px-3 py-1 mr-2 mb-2 rounded-full border text-xs font-semibold {{ $statusAtual === '' ? 'bg-gray-800 border-gray-800 text-white' : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-100' }}">
                    Todas
                    <span class="ml-1">{{ $contagemStatus->sum() }}</span>
                </a>
                @foreach ($statusFatura as $st)
                    @php $qtd = (int) ($contagemStatus[$st->id] ?? 0); @endphp
                    @if ($qtd > 0 || $statusAtual === (string) $st->id)
                        <a href="{{ route('admin.faturas.index', array_filter(['busca' => $filtros['busca'], 'status' => $statusAtual === (string) $st->id ? null : $st->id])) }}"
                           class="inline-flex items-center px-3 py-1 mr-2 mb-2 rounded-full border text-xs font-semibold {{ $statusAtual === (string) $st->id ? 'bg-gray-800 border-gray-800 text-white' : 'bg-white border-gray-300 text-gray-700 hover:bg-gray-100' }}">
                            {{ trim($st->nome) }}
                            <span class="ml-1">{{ $qtd }}</span>
                        </a>
                    @endif
                @endforeach
            </div>

            {{-- Filtros --}}
            <div class="px-4 py-3 bg-gray-50 border-t border-gray-200">
                {!! Form::open(['route' => 'admin.faturas.index', 'method' => 'GET']) !!}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <label class="block text-sm md:col-span-2">
                        <span class="text-gray-700">Cliente / Nº documento:</span>
                        <input type="text" name="busca" value="{{ $filtros['busca'] }}"
                               placeholder="Nome, e-mail, razão social ou número do documento"
                               class="block w-full mt-1 text-sm form-input focus:border-purple-400 focus:outline-none focus:shadow-outline-purple">
                    </label>

                    <label class="block text-sm">
                        <span class="text-gray-700">Status:</span>
                        {!! Form::select('status', $opcoesStatus, $statusAtual, ['class' => 'block w-full mt-1 text-sm form-select focus:border-purple-400 focus:outline-none focus:shadow-outline-purple']) !!}
                    </label>
                </div>

                <div class="flex justify-end mt-3">
                    <a href="{{ route('admin.faturas.index') }}"
                       class="inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 mr-2 bg-white text-sm font-medium text-gray-700 shadow-sm hover:text-gray-500">
                        Limpar Pesquisa
                    </a>
                    <button type="submit"
                            class="inline-flex justify-center rounded-md border border-transparent px-4 py-2 bg-green-600 text-sm font-medium text-white shadow-sm hover:bg-green-500">
                        Pesquisar
                    </button>
                </div>
                {!! Form::close() !!}
            </div>
        </div>

        @include('components.mensagens')

        {{-- Tabela --}}
        <div class="w-full mt-5 overflow-hidden rounded-lg shadow-xs bg-white">
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-4 py-3">Nº Doc.</th>
                            <th class="px-4 py-3">Cliente</th>
                            <th class="px-4 py-3">Operação</th>
                            <th class="px-4 py-3">Criada em</th>
                            <th class="px-4 py-3 text-right">Valor</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">NFSe</th>
                            <th class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y">
                        @forelse ($faturas as $item)
                            @php
                                $nomeCliente = optional($item->user)->name ?? '—';
                                $nomeFaturamento = optional(optional($item->user)->cliente)->razao_social;
                            @endphp
                            <tr class="text-gray-700 text-sm">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.faturas.show', $item->id) }}" class="font-semibold text-blue-700 hover:underline">
                                        {{ $item->num_doc }}
                                    </a>
                                    <span class="block text-xs text-gray-500">ID {{ $item->id }}</span>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="font-semibold" title="{{ $nomeCliente }}">{{ Str::limit($nomeCliente, 30, '...') }}</span>
                                    @if ($nomeFaturamento && $nomeFaturamento !== $nomeCliente)
                                        <span class="block text-xs text-gray-500" title="{{ $nomeFaturamento }}">{{ Str::limit($nomeFaturamento, 35, '...') }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    {{ $item->items_count > 0 ? 'Licença' : 'Crédito em conta' }}
                                </td>
                                <td class="px-4 py-3">
                                    {{ optional($item->created_at)->format('d/m/Y') }}
                                    <span class="block text-xs text-gray-500">{{ optional($item->created_at)->format('H:i') }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">
                                    R$ {{ number_format($item->total, 2, ',', '.') }}
                                </td>
                                <td class="px-4 py-3">
                                    @include('admin.faturas._status-badge', ['statusId' => $item->fatura_status_id, 'nome' => optional($item->statusFatura)->nome])
                                </td>
                                <td class="px-4 py-3">
                                    @if (!empty(optional($item->servico)->chave_nfse))
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700" title="{{ $item->servico->chave_nfse }}">
                                            Emitida
                                        </span>
                                    @elseif (!empty(optional($item->servico)->id))
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">
                                            Serviço gerado
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400">Não emitida</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.faturas.show', $item->id) }}"
                                       class="inline-flex items-center px-3 py-2 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700">
                                        Visualizar
                                    </a>
                                    <button type="button"
                                            data-id="{{ $item->id }}"
                                            data-num-doc="{{ $item->num_doc }}"
                                            data-cliente="{{ $nomeCliente }}"
                                            data-status="{{ $item->fatura_status_id }}"
                                            @click="abrir($event.currentTarget)"
                                            class="inline-flex items-center px-3 py-2 rounded-lg border border-blue-600 text-blue-700 text-xs font-semibold hover:bg-blue-50">
                                        Status
                                    </button>
                                    @if (empty(optional($item->servico)->id))
                                        <a href="{{ route('admin.faturas.gerar-servico', $item->id) }}"
                                           class="inline-flex items-center px-3 py-2 rounded-lg bg-green-600 text-white text-xs font-semibold hover:bg-green-700">
                                            Emitir NFSe
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500">
                                    Nenhuma fatura encontrada.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {!! $faturas->links('pagination') !!}
        </div>

        {{-- Modal: alterar status --}}
        <div x-show="aberto" style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center px-4"
             role="dialog" aria-modal="true" aria-labelledby="titulo-modal-status">
            <div class="absolute inset-0 bg-gray-900 opacity-50" @click="aberto = false"></div>

            <div class="relative w-full max-w-lg bg-white rounded-lg shadow-xl">
                <form method="POST" :action="acao">
                    @csrf
                    @method('PATCH')

                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 id="titulo-modal-status" class="text-lg font-semibold text-gray-800">Alterar status da fatura</h3>
                        <p class="mt-1 text-sm text-gray-500">
                            Nº <span class="font-semibold" x-text="numDoc"></span> · <span x-text="cliente"></span>
                        </p>
                    </div>

                    <div class="px-6 py-4">
                        <label class="block text-sm">
                            <span class="text-gray-700">Novo status:</span>
                            <select name="fatura_status_id" x-model="statusNovo" required
                                    class="block w-full mt-1 text-sm form-select focus:border-purple-400 focus:outline-none focus:shadow-outline-purple">
                                @foreach ($statusFatura as $st)
                                    <option value="{{ $st->id }}">{{ trim($st->nome) }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="block text-sm mt-4">
                            <span class="text-gray-700">Observação <span class="text-gray-400">(opcional)</span>:</span>
                            <textarea name="observacao" rows="3" maxlength="500"
                                      placeholder="Ex.: pagamento confirmado via PIX direto"
                                      class="block w-full mt-1 text-sm form-textarea focus:border-purple-400 focus:outline-none focus:shadow-outline-purple"></textarea>
                        </label>

                        <div class="mt-4 px-3 py-2 rounded-md bg-yellow-50 border border-yellow-200 text-xs text-yellow-800">
                            A alteração muda <strong>somente o status</strong>: não renova licença, não adiciona nem estorna crédito.
                            O ajuste de licença/crédito, se necessário, deve ser feito manualmente.
                        </div>
                    </div>

                    <div class="flex justify-end px-6 py-3 bg-gray-50 border-t border-gray-200 rounded-b-lg">
                        <button type="button" @click="aberto = false"
                                class="inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 mr-2 bg-white text-sm font-medium text-gray-700 shadow-sm hover:text-gray-500">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="statusNovo == statusAtual"
                                :class="{ 'opacity-50 cursor-not-allowed': statusNovo == statusAtual }"
                                class="inline-flex justify-center rounded-md border border-transparent px-4 py-2 bg-blue-600 text-sm font-medium text-white shadow-sm hover:bg-blue-700">
                            Salvar status
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-area-admin-layout>

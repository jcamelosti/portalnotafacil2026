<x-area-admin-layout title="Cobranças">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Faturas') }}
        </h2>
    </x-slot>

    @php
        $ehLicenca = $fatura->items->count() > 0;
        $nomeCliente = optional($fatura->user)->name ?? '—';
        $nomeFaturamento = optional(optional($fatura->user)->cliente)->razao_social ?: $nomeCliente;
        $chaveNfse = optional($fatura->servico)->chave_nfse;
        $ehPaga = (int) $fatura->fatura_status_id === 3;
    @endphp

    <div class="w-full px-4 py-6 sm:px-6 lg:px-8">

        {{-- Cabeçalho --}}
        <div class="bg-white shadow-xl rounded-lg px-4 py-4">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('admin.faturas.index') }}"
               class="text-sm text-blue-700 hover:underline">&larr; Voltar para faturas</a>

            <div class="flex flex-col md:flex-row md:items-center md:justify-between mt-2">
                <div>
                    <h1 class="text-xl font-semibold text-gray-800">
                        Fatura nº {{ $fatura->num_doc }}
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ $nomeFaturamento }} · {{ $ehLicenca ? 'Liberação de licença' : 'Crédito em conta' }}
                    </p>
                </div>
                <div class="flex items-center mt-3 md:mt-0">
                    @include('admin.faturas._status-badge', ['statusId' => $fatura->fatura_status_id, 'nome' => optional($fatura->statusFatura)->nome])
                    <span class="ml-4 text-2xl font-bold text-gray-800">R$ {{ number_format($fatura->total, 2, ',', '.') }}</span>
                </div>
            </div>
        </div>

        @include('components.mensagens')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-5">

            {{-- Coluna principal --}}
            <div class="lg:col-span-2">

                {{-- Dados da fatura --}}
                <div class="bg-white rounded-lg shadow-xs overflow-hidden">
                    <div class="px-4 py-3 border-b bg-gray-50">
                        <h3 class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Dados da fatura</h3>
                    </div>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-4 px-4 py-4 text-sm">
                        <div>
                            <dt class="text-gray-500">Nº documento</dt>
                            <dd class="font-semibold text-gray-800">{{ $fatura->num_doc }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Operação</dt>
                            <dd class="font-semibold text-gray-800">{{ $ehLicenca ? 'Liberação de licença' : 'Crédito em conta' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Cliente (usuário)</dt>
                            <dd class="font-semibold text-gray-800">
                                {{ $nomeCliente }}
                                @if (optional($fatura->user)->email)
                                    <span class="block text-xs font-normal text-gray-500">{{ $fatura->user->email }}</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Nome de faturamento</dt>
                            <dd class="font-semibold text-gray-800">{{ $nomeFaturamento }}</dd>
                        </div>
                        @if ($ehLicenca)
                            <div class="md:col-span-2">
                                <dt class="text-gray-500">Empresa</dt>
                                <dd class="font-semibold text-gray-800">
                                    {{ optional($fatura->empresa)->razao_social ?? '—' }}
                                    @if ($fatura->empresa)
                                        <a href="{{ route('admin.licencas.edit', $fatura->empresa->id) }}" class="ml-2 text-xs font-normal text-blue-700 hover:underline">ver licença</a>
                                    @endif
                                </dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-gray-500">Criada em</dt>
                            <dd class="font-semibold text-gray-800">{{ optional($fatura->created_at)->format('d/m/Y H:i:s') }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500">Última atualização</dt>
                            <dd class="font-semibold text-gray-800">{{ optional($fatura->updated_at)->format('d/m/Y H:i:s') }}</dd>
                        </div>
                        <div class="md:col-span-2">
                            <dt class="text-gray-500">ID da transação</dt>
                            <dd class="font-mono text-xs text-gray-800 break-all">{{ $fatura->transacao_id ?: '—' }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- Itens --}}
                <div class="bg-white rounded-lg shadow-xs overflow-hidden mt-6">
                    <div class="px-4 py-3 border-b bg-gray-50">
                        <h3 class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Itens</h3>
                    </div>
                    <div class="w-full overflow-x-auto">
                        <table class="w-full whitespace-no-wrap">
                            <thead>
                                <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b">
                                    <th class="px-4 py-3">Descrição</th>
                                    <th class="px-4 py-3 text-right">Qtd.</th>
                                    <th class="px-4 py-3 text-right">Valor unit.</th>
                                    <th class="px-4 py-3 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y text-sm text-gray-700">
                                @forelse ($fatura->items as $fatItem)
                                    <tr>
                                        <td class="px-4 py-3">
                                            {{ optional($fatItem->plano)->plano_nome }}
                                            <span class="block text-xs text-gray-500">{{ optional($fatItem->variacaoPlano)->descricao }}</span>
                                        </td>
                                        <td class="px-4 py-3 text-right">{{ $fatItem->qtd }}</td>
                                        <td class="px-4 py-3 text-right">R$ {{ number_format($fatItem->valor, 2, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right font-semibold">R$ {{ number_format($fatItem->valor * $fatItem->qtd, 2, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td class="px-4 py-3">Crédito em conta</td>
                                        <td class="px-4 py-3 text-right">1</td>
                                        <td class="px-4 py-3 text-right">R$ {{ number_format($fatura->total, 2, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right font-semibold">R$ {{ number_format($fatura->total, 2, ',', '.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot>
                                <tr class="border-t-2 border-gray-200">
                                    <td colspan="3" class="px-4 py-3 text-right text-sm font-semibold text-gray-600 uppercase">Total da fatura</td>
                                    <td class="px-4 py-3 text-right text-lg font-bold text-gray-800">R$ {{ number_format($fatura->total, 2, ',', '.') }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                {{-- Histórico de status --}}
                <div class="bg-white rounded-lg shadow-xs overflow-hidden mt-6">
                    <div class="px-4 py-3 border-b bg-gray-50">
                        <h3 class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Histórico de alterações de status</h3>
                    </div>
                    @forelse ($fatura->historicoStatus as $hist)
                        <div class="px-4 py-3 border-b text-sm">
                            <div class="flex flex-wrap items-center">
                                @include('admin.faturas._status-badge', ['statusId' => $hist->status_anterior_id, 'nome' => optional($hist->statusAnterior)->nome])
                                <span class="mx-2 text-gray-400">&rarr;</span>
                                @include('admin.faturas._status-badge', ['statusId' => $hist->status_novo_id, 'nome' => optional($hist->statusNovo)->nome])
                            </div>
                            <p class="mt-1 text-xs text-gray-500">
                                {{ optional($hist->created_at)->format('d/m/Y H:i') }} · por {{ optional($hist->user)->name ?? 'usuário removido' }}
                            </p>
                            @if ($hist->observacao)
                                <p class="mt-1 text-gray-700">{{ $hist->observacao }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="px-4 py-4 text-sm text-gray-500">Nenhuma alteração manual de status registrada.</p>
                    @endforelse
                </div>
            </div>

            {{-- Coluna lateral --}}
            <div>
                {{-- Alterar status --}}
                <div class="bg-white rounded-lg shadow-xs overflow-hidden">
                    <div class="px-4 py-3 border-b bg-gray-50">
                        <h3 class="text-xs font-semibold tracking-wide text-gray-500 uppercase">Alterar status</h3>
                    </div>
                    <form method="POST" action="{{ route('admin.faturas.alterar-status', $fatura->id) }}" class="px-4 py-4"
                          x-data="{ statusNovo: '{{ old('fatura_status_id', $fatura->fatura_status_id) }}', statusAtual: '{{ $fatura->fatura_status_id }}' }">
                        @csrf
                        @method('PATCH')

                        <label class="block text-sm">
                            <span class="text-gray-700">Novo status:</span>
                            <select name="fatura_status_id" x-model="statusNovo" required
                                    class="block w-full mt-1 text-sm form-select focus:border-purple-400 focus:outline-none focus:shadow-outline-purple">
                                @foreach ($statusFatura as $st)
                                    <option value="{{ $st->id }}" {{ (string) old('fatura_status_id', $fatura->fatura_status_id) === (string) $st->id ? 'selected' : '' }}>{{ trim($st->nome) }}</option>
                                @endforeach
                            </select>
                        </label>

                        <label class="block text-sm mt-4">
                            <span class="text-gray-700">Observação <span class="text-gray-400">(opcional)</span>:</span>
                            <textarea name="observacao" rows="3" maxlength="500"
                                      placeholder="Ex.: pagamento confirmado via PIX direto"
                                      class="block w-full mt-1 text-sm form-textarea focus:border-purple-400 focus:outline-none focus:shadow-outline-purple">{{ old('observacao') }}</textarea>
                        </label>

                        <div class="mt-4 px-3 py-2 rounded-md bg-yellow-50 border border-yellow-200 text-xs text-yellow-800">
                            @if ($ehPaga)
                                Esta fatura está <strong>paga</strong>. Mudar o status <strong>não estorna</strong>
                                {{ $ehLicenca ? 'os dias de licença já liberados' : 'o crédito já adicionado' }}; faça o ajuste manualmente, se necessário.
                            @else
                                Marcar como paga por aqui <strong>não {{ $ehLicenca ? 'renova a licença' : 'adiciona o crédito' }}</strong>; faça o ajuste manualmente, se necessário.
                            @endif
                        </div>

                        <button type="submit" :disabled="statusNovo == statusAtual"
                                :class="{ 'opacity-50 cursor-not-allowed': statusNovo == statusAtual }"
                                class="w-full mt-4 inline-flex justify-center rounded-md border border-transparent px-4 py-2 bg-blue-600 text-sm font-medium text-white shadow-sm hover:bg-blue-700">
                            Salvar status
                        </button>
                    </form>
                </div>

                {{-- NFSe --}}
                <div class="bg-white rounded-lg shadow-xs overflow-hidden mt-6">
                    <div class="px-4 py-3 border-b bg-gray-50">
                        <h3 class="text-xs font-semibold tracking-wide text-gray-500 uppercase">NFSe</h3>
                    </div>
                    <div class="px-4 py-4 text-sm">
                        @if ($chaveNfse)
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Emitida</span>
                            <p class="mt-2 text-gray-500">Chave de acesso</p>
                            <p class="font-mono text-xs text-gray-800 break-all">{{ $chaveNfse }}</p>
                        @elseif (optional($fatura->servico)->id)
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">Serviço gerado</span>
                            <p class="mt-2 text-gray-500">O serviço foi gerado e aguarda a emissão da nota.</p>
                        @else
                            <p class="text-gray-500">Nota ainda não emitida para esta fatura.</p>
                            <a href="{{ route('admin.faturas.gerar-servico', $fatura->id) }}"
                               class="w-full mt-3 inline-flex justify-center rounded-md border border-transparent px-4 py-2 bg-green-600 text-sm font-medium text-white shadow-sm hover:bg-green-500">
                                Emitir NFSe
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-area-admin-layout>

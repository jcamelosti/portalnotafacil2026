{{-- Formulário de variação do plano. Vigência: select com os períodos padrão ou valor personalizado em dias. --}}
@php
    $modoEdicao = $variacao->exists;
    $inp = 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
    $padroes = \App\Models\PlanoVariacao::VIGENCIAS_PADRAO;

    $vigencia = (int) old('fator_vigencia', $variacao->fator_vigencia ?: 30);
    $opcao = array_key_exists($vigencia, $padroes) ? (string) $vigencia : 'outro';
    $valorInicial = old('valor', $variacao->exists ? number_format((float) $variacao->valor, 2, '.', '') : '');
    $exibir = old('_token') ? (bool) old('exibir_site') : (bool) $variacao->exibir_site;

    $alpine = [
        'opcao' => $opcao,
        'dias' => $vigencia,
        'valor' => (string) $valorInicial,
        'descricao' => (string) old('descricao', $variacao->descricao),
        'padroes' => array_map('strval', $padroes),
    ];
@endphp

@include('components.mensagens')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5"
     x-data="{{ json_encode($alpine) }}">
    <div class="lg:col-span-2">
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Período e valor</h2>
                    <p class="text-xs text-gray-500">Plano {{ $plano->plano_nome }}</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-2 gap-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Vigência <span class="text-red-600">*</span></span>
                    <select x-model="opcao" class="block w-full mt-1 text-sm form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue"
                            @change="if (opcao !== 'outro') { if (!descricao || Object.values(padroes).indexOf(descricao) !== -1) { descricao = padroes[opcao]; } dias = opcao; }">
                        @foreach ($padroes as $dias => $rotulo)
                            <option value="{{ $dias }}">{{ $rotulo }} ({{ $dias }} dias)</option>
                        @endforeach
                        <option value="outro">Personalizada</option>
                    </select>
                    <input type="hidden" name="fator_vigencia" :value="opcao === 'outro' ? dias : opcao" value="{{ $vigencia }}">
                    @error('fator_vigencia')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm" x-show="opcao === 'outro'" @if($opcao !== 'outro') style="display: none;" @endif>
                    <span class="font-medium text-gray-700">Dias de vigência <span class="text-red-600">*</span></span>
                    <input type="number" min="1" max="3650" step="1" x-model="dias" class="{{ $inp }}" placeholder="Ex.: 60">
                </label>
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Descrição <span class="text-red-600">*</span></span>
                    <input type="text" name="descricao" x-model="descricao" maxlength="255" required class="{{ $inp }}" placeholder="Ex.: Mensal">
                    <span class="block mt-1 text-xs text-gray-500">Exibida ao cliente como "Plano {descrição}" e na descrição da fatura/NFS-e.</span>
                    @error('descricao')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Valor (R$) <span class="text-red-600">*</span></span>
                    <input type="number" name="valor" x-model="valor" min="0.01" step="0.01" required class="{{ $inp }}" placeholder="0,00">
                    @error('valor')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <div class="block text-sm">
                    <span class="font-medium text-gray-700">Equivale por mês</span>
                    <p class="mt-3 text-gray-800 font-semibold"
                       x-text="(function () { var d = parseInt(opcao === 'outro' ? dias : opcao, 10) || 30; var m = Math.max(1, Math.round(d / 30)); var v = parseFloat(valor) || 0; return 'R$ ' + (v / m).toFixed(2).replace('.', ',') + ' (' + m + (m > 1 ? ' meses)' : ' mês)'); })()"></p>
                </div>
                <label class="flex items-start text-sm md:col-span-2">
                    <input type="checkbox" name="exibir_site" value="1" class="form-checkbox h-4 w-4 text-blue-600 mt-1" {{ $exibir ? 'checked' : '' }}>
                    <span class="ml-3">
                        <span class="block font-medium text-gray-700">Visível na renovação</span>
                        <span class="block text-xs text-gray-500">Quando desmarcada, a variação não aparece para o cliente ao renovar a licença.</span>
                    </span>
                </label>
            </div>
        </section>
    </div>

    <div class="space-y-5">
        @if ($modoEdicao)
            <div class="bg-white rounded-lg shadow-xs px-5 py-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Variação nº</p>
                <p class="mt-1 text-2xl font-bold text-gray-800">{{ $variacao->id }}</p>
                <p class="mt-2 text-sm text-gray-600">Usada em <span class="font-semibold">{{ $faturasVinculadas }}</span> item(ns) de fatura. Faturas emitidas mantêm o valor original.</p>
            </div>
        @endif

        <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
            <button type="submit" :disabled="enviando"
                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                <span x-show="!enviando">{{ $modoEdicao ? 'Salvar alterações' : 'Cadastrar variação' }}</span>
                <span x-show="enviando" style="display: none;">Salvando...</span>
            </button>
            <a href="{{ route('admin.planos.edit', $plano) }}"
               class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancelar
            </a>
        </section>
    </div>
</div>

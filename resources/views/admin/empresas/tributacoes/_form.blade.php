{{--
    Formulário da tributação IBS/CBS da empresa (admin).
    - A classificação tributária é filtrada pelo CST escolhido (validado também no servidor).
    - O cTribNac não é digitado: vem da correlação do NBS escolhido (mesma regra da emissão).
--}}
@php
    $modoEdicao = $tributacao->exists;
    $inp = 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
    $sel = 'block w-full mt-1 text-sm form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
    $chk = 'form-checkbox h-4 w-4 text-blue-600';
    // Checkbox desmarcado não é enviado: havendo old input, ele prevalece sobre o model
    $ativo = count(old()) ? (string) old('ativo') === '1' : (bool) $tributacao->ativo;
    $classificacaoAtual = old('classificacao_tributaria_id', $tributacao->classificacao_tributaria_id);
@endphp

@include('components.mensagens')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">

        {{-- 1. Tributação IBS/CBS --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Tributação IBS/CBS</h2>
                    <p class="text-xs text-gray-500">Situação tributária, classificação e indicador de operação</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label for="cst_ibs_cbs_id" class="block text-sm font-medium text-gray-700">CST IBS/CBS <span class="text-red-600">*</span></label>
                    {!! Form::select('cst_ibs_cbs_id', $cstList, null, [
                        'id' => 'cst_ibs_cbs_id', 'required', 'placeholder' => 'Selecione o CST', 'class' => $sel,
                    ]) !!}
                    @error('cst_ibs_cbs_id')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </div>
                <div class="md:col-span-2">
                    <label for="classificacao_tributaria_id" class="block text-sm font-medium text-gray-700">Classificação tributária (cClassTrib) <span class="text-red-600">*</span></label>
                    <select name="classificacao_tributaria_id" id="classificacao_tributaria_id" required class="{{ $sel }}"
                            data-selecionado="{{ $classificacaoAtual }}">
                        <option value="">Selecione o CST primeiro</option>
                    </select>
                    @error('classificacao_tributaria_id')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </div>
                <div class="md:col-span-2">
                    <label for="indicador_operacao_id" class="block text-sm font-medium text-gray-700">Indicador de operação</label>
                    {!! Form::select('indicador_operacao_id', $indicadorList, null, [
                        'id' => 'indicador_operacao_id', 'placeholder' => 'Digite o código ou a descrição', 'class' => $sel,
                    ]) !!}
                    @error('indicador_operacao_id')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </div>
            </div>
        </section>

        {{-- 2. Serviço --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">2</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Serviço</h2>
                    <p class="text-xs text-gray-500">NBS da empresa e códigos de tributação municipal e nacional</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label for="empresa_nbs_id" class="block text-sm font-medium text-gray-700">NBS <span class="text-red-600">*</span></label>
                    {!! Form::select('empresa_nbs_id', $nbsList, null, [
                        'id' => 'empresa_nbs_id', 'required', 'placeholder' => 'Digite o código ou a descrição do NBS', 'class' => $sel,
                    ]) !!}
                    @error('empresa_nbs_id')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    @if (empty($nbsList))
                        <p class="mt-2 text-xs text-orange-600">
                            A empresa não tem NBS. Cadastre antes no <a href="{{ route('admin.empresa-nbs.create', $empresa) }}" class="font-semibold underline">cadastro de NBS</a>.
                        </p>
                    @else
                        <p class="mt-1 text-xs text-gray-500">O cód. trib. nacional (cTribNac) é preenchido a partir da correlação do NBS.</p>
                    @endif
                </div>
                <div>
                    <label for="c_trib_mun" class="block text-sm font-medium text-gray-700">Cód. trib. municipal (cTribMun)</label>
                    {!! Form::select('c_trib_mun', $atividadeList, null, [
                        'id' => 'c_trib_mun', 'placeholder' => 'Selecione a atividade', 'class' => $sel,
                    ]) !!}
                    @error('c_trib_mun')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    @if (empty($atividadeList))
                        <p class="mt-2 text-xs text-orange-600">
                            A empresa não tem atividades. Cadastre em <a href="{{ route('admin.empresa-atividades.index', ['empresa-id' => $empresa->id]) }}" class="font-semibold underline">Atividades</a>.
                        </p>
                    @endif
                </div>
                <div>
                    <span class="block text-sm font-medium text-gray-700">Cód. trib. nacional (cTribNac)</span>
                    <p class="mt-1 px-3 py-2 rounded-md bg-gray-50 border border-gray-200 text-sm text-gray-700">{{ $tributacao->c_trib_nac ?: 'Definido ao salvar' }}</p>
                </div>
            </div>
        </section>

        {{-- 3. Vigência --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">3</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Vigência</h2>
                    <p class="text-xs text-gray-500">Período de validade; em branco significa sem limite</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-3 gap-4">
                <div>
                    <label for="vigencia_inicio" class="block text-sm font-medium text-gray-700">Início</label>
                    <input type="date" name="vigencia_inicio" id="vigencia_inicio" class="{{ $inp }}"
                           value="{{ old('vigencia_inicio', optional($tributacao->vigencia_inicio)->format('Y-m-d')) }}">
                    @error('vigencia_inicio')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </div>
                <div>
                    <label for="vigencia_fim" class="block text-sm font-medium text-gray-700">Fim</label>
                    <input type="date" name="vigencia_fim" id="vigencia_fim" class="{{ $inp }}"
                           value="{{ old('vigencia_fim', optional($tributacao->vigencia_fim)->format('Y-m-d')) }}">
                    @error('vigencia_fim')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </div>
                <label class="flex items-start text-sm md:mt-6">
                    {!! Form::checkbox('ativo', 1, $ativo, ['class' => $chk . ' mt-1']) !!}
                    <span class="ml-3">
                        <span class="block font-medium text-gray-700">Ativa</span>
                        <span class="block text-xs text-gray-500">Inativa permanece no histórico.</span>
                    </span>
                </label>
            </div>
        </section>
    </div>

    {{-- COLUNA LATERAL --}}
    <div class="space-y-5">
        @if ($modoEdicao)
            <div class="bg-white rounded-lg shadow-xs px-5 py-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Tributação nº</p>
                <p class="mt-1 text-2xl font-bold text-gray-800">{{ $tributacao->id }}</p>
                <p class="mt-1 text-xs text-gray-500">
                    Criada em {{ optional($tributacao->created_at)->format('d/m/Y H:i') ?? '-' }}
                    · atualizada em {{ optional($tributacao->updated_at)->format('d/m/Y H:i') ?? '-' }}
                </p>
            </div>
        @endif

        <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
            <button type="submit" :disabled="enviando"
                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                <span x-show="!enviando">{{ $modoEdicao ? 'Salvar alterações' : 'Cadastrar tributação' }}</span>
                <span x-show="enviando" style="display: none;">Salvando...</span>
            </button>
            <a href="{{ route('admin.empresas.tributacoes.index', $empresa) }}"
               class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancelar
            </a>
            <p class="mt-4 text-xs text-gray-500 leading-relaxed">
                Campos com <span class="text-red-600">*</span> são obrigatórios. Não é permitido repetir a mesma combinação
                de CST, classificação, NBS, códigos de tributação e indicador na empresa.
            </p>
        </section>
    </div>
</div>

@section('jquery')
    @include('empresas._tom-select', ['seletores' => ['#indicador_operacao_id', '#empresa_nbs_id', '#c_trib_mun']])
    <script>
        (function () {
            var classificacoes = @json($classificacoes);
            var cst = document.getElementById('cst_ibs_cbs_id');
            var classificacao = document.getElementById('classificacao_tributaria_id');
            if (!cst || !classificacao) return;

            function montar(selecionado) {
                var lista = classificacoes.filter(function (c) { return String(c.cst_id) === cst.value; });
                classificacao.innerHTML = '';
                var vazio = document.createElement('option');
                vazio.value = '';
                vazio.textContent = cst.value === '' ? 'Selecione o CST primeiro'
                    : (lista.length ? 'Selecione a classificação' : 'Nenhuma classificação para este CST');
                classificacao.appendChild(vazio);
                lista.forEach(function (c) {
                    var opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = c.texto;
                    if (String(c.id) === String(selecionado)) opt.selected = true;
                    classificacao.appendChild(opt);
                });
            }

            montar(classificacao.dataset.selecionado);
            cst.addEventListener('change', function () { montar(''); });
        })();
    </script>
@endsection

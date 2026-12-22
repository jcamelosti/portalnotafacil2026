{{--
    Formulário de NBS da empresa (criação/edição). Campos: correlaca_trib_id e nbs_id (código do NBS),
    os mesmos de antes, lidos pelo NbsController.
--}}
@php
    $rp = $rp ?? '';
    $modoEdicao = $empresaNbs->exists;
    $semPlaceholder = fn ($lista) => array_filter($lista ?? [], fn ($v, $k) => $k !== '' && $k !== null, ARRAY_FILTER_USE_BOTH);
    $opcoesCorrelacao = $semPlaceholder($tributacaoNacList ?? []);
    $opcoesNbs = $semPlaceholder($nbsList ?? []);
@endphp

@include('components.mensagens')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    <div class="lg:col-span-2 space-y-5">
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Vínculo do NBS</h2>
                    <p class="text-xs text-gray-500">Escolha o código de tributação nacional e o NBS usado nas notas</p>
                </div>
            </header>
            <div class="px-5 py-4 space-y-4">
                <div>
                    <label for="correlaca_trib_id" class="block text-sm font-medium text-gray-700">Cód. trib. nacional <span class="text-red-600">*</span></label>
                    {!! Form::select('correlaca_trib_id', $opcoesCorrelacao, null, [
                        'id' => 'correlaca_trib_id', 'required', 'placeholder' => 'Selecione o código de tributação nacional',
                        'class' => 'block w-full mt-1 text-sm form-select',
                    ]) !!}
                    @error('correlaca_trib_id')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    @if (empty($opcoesCorrelacao))
                        <p class="mt-2 text-xs text-orange-600">
                            Cadastre antes uma <a href="{{ route($rp.'codtrimun-codtribnac.create', $empresa) }}" class="font-semibold underline">correlação de códigos</a>.
                        </p>
                    @endif
                </div>

                <div>
                    <label for="nbs_id" class="block text-sm font-medium text-gray-700">NBS <span class="text-red-600">*</span></label>
                    {!! Form::select('nbs_id', $opcoesNbs, $empresaNbs->codigo, [
                        'id' => 'nbs_id', 'required', 'placeholder' => 'Digite o código ou a descrição do NBS',
                        'class' => 'block w-full mt-1 text-sm form-select',
                    ]) !!}
                    @error('nbs_id')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </div>
            </div>
        </section>
    </div>

    {{-- COLUNA LATERAL --}}
    <div class="space-y-5">
        @if ($modoEdicao)
            <div class="bg-white rounded-lg shadow-xs px-5 py-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Cód. interno</p>
                <p class="mt-1 text-2xl font-bold text-gray-800">{{ $empresaNbs->id }}</p>
            </div>
        @endif

        <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
            <button type="submit" :disabled="enviando"
                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                <span x-show="!enviando">{{ $modoEdicao ? 'Salvar alterações' : 'Cadastrar NBS' }}</span>
                <span x-show="enviando" style="display: none;">Salvando...</span>
            </button>
            <a href="{{ route($rp.'empresa-nbs.index', ['empresa' => $empresa]) }}"
               class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancelar
            </a>
            <p class="mt-4 text-xs text-gray-500 leading-relaxed">Campos com <span class="text-red-600">*</span> são obrigatórios.</p>
        </section>
    </div>
</div>

@section('jquery')
    @include('empresas._tom-select', ['seletores' => ['#correlaca_trib_id', '#nbs_id']])
@endsection

{{--
    Formulário de correlação Cód. Trib. Municipal x Cód. Trib. Nacional (criação/edição).
    Nomes dos campos inalterados: o controller grava $request->all().
--}}
@php
    $rp = $rp ?? '';
    $modoEdicao = $correlacaoTribMunTribNac->exists;
    $opcoesAtividade = array_filter($atividades ?? [], fn ($v, $k) => $k !== '' && $k !== null, ARRAY_FILTER_USE_BOTH);
    $inp = 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
@endphp

@include('components.mensagens')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    <div class="lg:col-span-2 space-y-5">
        {{-- 1. ATIVIDADE MUNICIPAL --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Atividade no município</h2>
                    <p class="text-xs text-gray-500">Código de tributação municipal cadastrado para a empresa</p>
                </div>
            </header>
            <div class="px-5 py-4">
                <label for="cTribMun" class="block text-sm font-medium text-gray-700">Atividade <span class="text-red-600">*</span></label>
                {!! Form::select('cTribMun', $opcoesAtividade, $correlacaoTribMunTribNac->cTribMun, [
                    'id' => 'cTribMun', 'required', 'placeholder' => 'Digite o código ou a descrição da atividade',
                    'class' => 'block w-full mt-1 text-sm form-select',
                ]) !!}
                @error('cTribMun')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                @if (empty($opcoesAtividade))
                    <p class="mt-2 text-xs text-orange-600">A empresa não tem atividades municipais cadastradas. Fale com o suporte.</p>
                @endif
            </div>
        </section>

        {{-- 2. TRIBUTAÇÃO NACIONAL --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">2</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Tributação nacional</h2>
                    <p class="text-xs text-gray-500">Código da NFS-e Nacional e alíquota de ISS</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-6 gap-4">
                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Cód. trib. nacional <span class="text-red-600">*</span></span>
                    {!! Form::text('cTribNac', null, [
                        'minlength' => 6, 'maxlength' => '6', 'required', 'inputmode' => 'numeric',
                        'class' => $inp, 'placeholder' => '000000',
                    ]) !!}
                    <span class="mt-1 block text-xs text-gray-500">6 dígitos</span>
                    @error('cTribNac')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>

                <label class="block text-sm md:col-span-4">
                    <span class="font-medium text-gray-700">Descrição <span class="text-red-600">*</span></span>
                    {!! Form::text('xTribNac', null, [
                        'maxlength' => '255', 'required', 'class' => $inp, 'placeholder' => 'Descrição do código de tributação nacional',
                    ]) !!}
                    @error('xTribNac')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>

                <label class="block text-sm md:col-span-2">
                    <span class="font-medium text-gray-700">Alíquota (%) <span class="text-red-600">*</span></span>
                    {!! Form::number('aliquota', null, [
                        'step' => '0.01', 'min' => '0', 'required', 'class' => $inp, 'placeholder' => '0,00',
                    ]) !!}
                    @error('aliquota')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>
    </div>

    {{-- COLUNA LATERAL --}}
    <div class="space-y-5">
        @if ($modoEdicao)
            <div class="bg-white rounded-lg shadow-xs px-5 py-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Cód. interno</p>
                <p class="mt-1 text-2xl font-bold text-gray-800">{{ $correlacaoTribMunTribNac->id }}</p>
            </div>
        @endif

        <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
            <button type="submit" :disabled="enviando"
                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                <span x-show="!enviando">{{ $modoEdicao ? 'Salvar alterações' : 'Cadastrar correlação' }}</span>
                <span x-show="enviando" style="display: none;">Salvando...</span>
            </button>
            <a href="{{ route($rp.'codtrimun-codtribnac.index', ['empresa' => $empresa]) }}"
               class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancelar
            </a>
            <p class="mt-4 text-xs text-gray-500 leading-relaxed">Campos com <span class="text-red-600">*</span> são obrigatórios.</p>
        </section>

        @unless ($modoEdicao)
            <div class="bg-blue-50 rounded-lg px-5 py-4 text-sm text-blue-800">
                <p class="font-semibold">NBS automáticos</p>
                <p class="mt-1 text-xs leading-relaxed">Ao salvar, os NBS ligados ao código nacional informado são incluídos no cadastro de NBS da empresa.</p>
            </div>
        @endunless
    </div>
</div>

@section('jquery')
    @include('empresas._tom-select', ['seletores' => ['#cTribMun']])
@endsection

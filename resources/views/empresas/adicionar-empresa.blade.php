<x-area-cliente-layout title="Adicionar empresa">
{{--
    1º passo do cadastro de empresa (EmpresasController@buscarDadosEmpresa).
    POST consulta o CPF/CNPJ na Receita (Utilitarios::consultarEmpresaCNPJ) e segue para empresas.create
    já preenchido; se a consulta falhar, segue para o preenchimento manual com aviso.
    Também é o destino do onboarding (usuário sem empresa), que só libera esta tela e o cadastro.
--}}
@php $semEmpresa = auth()->user()->semEmpresaVinculada(); @endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div>
        @unless ($semEmpresa)
            <a href="{{ route('empresas.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-blue-700">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                Voltar para minhas empresas
            </a>
        @endunless
        <h1 class="{{ $semEmpresa ? '' : 'mt-2 ' }}text-2xl font-bold text-gray-800">Adicionar empresa</h1>
        <p class="mt-1 text-sm text-gray-500">Informe o CPF ou CNPJ para buscarmos os dados cadastrais na Receita Federal.</p>
    </div>

    @include('components.mensagens')

    <div class="max-w-2xl bg-white rounded-lg shadow-xs">
        {!! Form::open(['route' => 'empresas.adicionar', 'method' => 'POST', 'x-data' => '{ enviando: false }', 'x-on:submit' => 'enviando = true']) !!}
            <div class="px-5 py-5">
                <label class="block text-sm" for="cpf_cnpj">
                    <span class="font-medium text-gray-700">CPF ou CNPJ da empresa</span>
                </label>
                {!! Form::text('cpf_cnpj', '', [
                    'id' => 'cpf_cnpj',
                    'class' => 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue',
                    'placeholder' => 'Digite o CPF ou CNPJ',
                    'autocomplete' => 'off',
                    'autofocus',
                ]) !!}
                @if ($errors->has('cpf_cnpj'))
                    <span class="block mt-1 text-xs text-red-600">{{ $errors->first('cpf_cnpj') }}</span>
                @endif

                <div class="flex items-center justify-end mt-5">
                    <button type="submit" :disabled="enviando"
                            class="inline-flex items-center px-4 py-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        <span x-show="!enviando">Buscar dados</span>
                        <span x-show="enviando" style="display: none;">Consultando...</span>
                    </button>
                </div>
            </div>

            <div class="px-5 py-4 bg-gray-50 border-t border-gray-100 rounded-b-lg text-xs text-gray-600">
                Na próxima etapa você confere e completa o cadastro antes de salvar.
                Se a consulta à Receita não estiver disponível, os dados poderão ser preenchidos manualmente.
            </div>
        {!! Form::close() !!}
    </div>
</div>

@section('jquery')
<script src="https://code.jquery.com/jquery-3.6.0.min.js"
        integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/vanilla-masker/1.2.0/vanilla-masker.min.js"
        integrity="sha512-RbMQw6xKGymv6bRMO4z5OxHBzzem7BPEQX7nTJC9G08A70gXdUka76Rvgey83MsSXrIEJddog0vxUKN6iTce2Q=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script src="https://cdn.es.gov.br/scripts/jquery/jquery-maskedinput/1.4.1/jquery.maskedinput-1.4.1.min.js"></script>
<script type="text/javascript">
    function triggerEvent(el, type) {
        if ('createEvent' in document) {
            var e = document.createEvent('HTMLEvents');
            e.initEvent(type, false, true);
            el.dispatchEvent(e);
        }
    }

    function inputHandler(masks, max, event) {
        var c = event.target;
        var v = c.value.replace(/\D/g, '');
        var m = c.value.length > max ? 1 : 0;
        VMasker(c).unMask();
        VMasker(c).maskPattern(masks[m]);
        c.value = VMasker.toPattern(v, masks[m]);
    }

    //CPF/CNPJ
    var docMask = ['999.999.999-99', '99.999.999/9999-99'];
    var doc1 = document.querySelector('#cpf_cnpj');
    var doc2 = document.querySelector('#cpf_cnpj');
    if(doc1 != null) {
        if(doc1.value.length <= 14){
            VMasker(doc1).maskPattern(docMask[0]);
            doc1.addEventListener('input', inputHandler.bind(undefined, docMask, 14), false);
            triggerEvent(doc1, 'keyup');
        }
    }

    if(doc2 != null) {
        VMasker(doc2).maskPattern(docMask[1]);
        if(doc2.value.length == 18) {
            doc2.addEventListener('input', inputHandler.bind(undefined, docMask, 18), false);
            triggerEvent(doc1, 'keyup');
        }
    }
</script>
@endsection
</x-area-cliente-layout>

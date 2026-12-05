<x-area-cliente-layout title="Solicitar acesso a empresa">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div>
        <a href="{{ route('empresas.listar-solicitacao-acesso-empresa') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-blue-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para solicitações de acesso
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Solicitar acesso a empresa</h1>
        <p class="mt-1 text-sm text-gray-500">Peça para gerenciar uma empresa cadastrada em outra conta.</p>
    </div>

    @include('components.mensagens')

    <div class="max-w-2xl bg-white rounded-lg shadow-xs">
        {!! Form::open(['route' => 'empresas.gravar-solicitar-acesso-empresa', 'x-data' => '{ enviando: false }', 'x-on:submit' => 'enviando = true']) !!}
            <div class="px-5 py-5">
                <label class="block text-sm" for="cpf_cnpj">
                    <span class="font-medium text-gray-700">CNPJ da empresa <span class="text-red-600">*</span></span>
                </label>
                {!! Form::text('cpf_cnpj', null, [
                    'required',
                    'id' => 'cpf_cnpj',
                    'class' => 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue',
                    'placeholder' => '00.000.000/0000-00',
                    'autocomplete' => 'off',
                ]) !!}
                @if ($errors->has('cpf_cnpj'))
                    <span class="block mt-1 text-xs text-red-600">{{ $errors->first('cpf_cnpj') }}</span>
                @endif
                <p class="mt-2 text-xs text-gray-500">A empresa precisa estar cadastrada no portal por outro usuário.</p>

                <div class="flex items-center justify-end mt-5">
                    <a href="{{ route('empresas.listar-solicitacao-acesso-empresa') }}"
                       class="inline-flex items-center px-4 py-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Cancelar
                    </a>
                    <button type="submit" :disabled="enviando"
                            class="inline-flex items-center px-4 py-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg>
                        <span x-show="!enviando">Enviar solicitação</span>
                        <span x-show="enviando" style="display: none;">Enviando...</span>
                    </button>
                </div>
            </div>

            <div class="px-5 py-4 bg-gray-50 border-t border-gray-100 rounded-b-lg text-xs text-gray-600">
                O responsável pela empresa recebe a solicitação e decide se libera o acesso.
                Acompanhe o status em <a href="{{ route('empresas.listar-solicitacao-acesso-empresa') }}" class="font-semibold text-blue-700 hover:underline">Solicitações de acesso</a>.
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

        //tratamentos mascaras
        //CPF/CNPJ
        var docMask = ['99.999.999/9999-99', '99.999.999/9999-99'];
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

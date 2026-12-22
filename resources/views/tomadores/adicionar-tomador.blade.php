<x-area-empresa-layout title="Novo Tomador">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- CABEÇALHO --}}
    <div>
        <a href="{{ route('tomadores.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para tomadores
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Novo tomador</h1>
        <p class="mt-1 text-sm text-gray-500">Informe o CNPJ e os dados cadastrais serão buscados na Receita Federal.</p>
    </div>

    @include('components.mensagens')

    <div class="max-w-2xl bg-white rounded-lg shadow-xs">
        {!! Form::open(['route' => 'tomadores.adicionar', 'method' => 'POST', 'x-data' => '{ enviando: false }', 'x-on:submit' => 'enviando = true']) !!}
            <div class="px-5 py-5">
                <label class="block text-sm" for="cpf_cnpj">
                    <span class="font-medium text-gray-700">CNPJ do tomador <span class="text-red-600">*</span></span>
                </label>
                <div class="flex flex-col sm:flex-row mt-1">
                    {!! Form::text('cpf_cnpj', '', [
                        'id' => 'cpf_cnpj',
                        'required',
                        'autofocus',
                        'inputmode' => 'numeric',
                        'autocomplete' => 'off',
                        'placeholder' => '00.000.000/0000-00',
                        'class' => 'flex-1 block w-full text-lg form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue',
                    ]) !!}
                    <button type="submit" :disabled="enviando"
                            class="mt-3 sm:mt-0 sm:ml-3 inline-flex items-center justify-center px-5 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold shadow-md hover:bg-blue-700">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        <span x-show="!enviando">Buscar dados</span>
                        <span x-show="enviando" style="display: none;">Buscando...</span>
                    </button>
                </div>
                @error('cpf_cnpj')
                    <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
                <p class="mt-2 text-xs text-gray-500">Depois da busca, você confere e completa os dados antes de salvar.</p>
            </div>

            <div class="px-5 py-4 bg-gray-50 border-t border-gray-100 rounded-b-lg text-sm text-gray-600">
                Tomador pessoa física ou sem CNPJ?
                <a href="{{ route('tomadores.create') }}" class="font-semibold text-blue-700 hover:underline">Cadastrar manualmente</a>
                · Tomador fora do Brasil?
                <a href="{{ route('tomadores.create_ext') }}" class="font-semibold text-blue-700 hover:underline">Cadastrar no exterior</a>
            </div>
        {!! Form::close() !!}
    </div>
</div>

@section('jquery')
<script src="https://cdnjs.cloudflare.com/ajax/libs/vanilla-masker/1.2.0/vanilla-masker.min.js"
        integrity="sha512-RbMQw6xKGymv6bRMO4z5OxHBzzem7BPEQX7nTJC9G08A70gXdUka76Rvgey83MsSXrIEJddog0vxUKN6iTce2Q=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
    (function () {
        // Máscara dinâmica CPF/CNPJ (mesma regra da tela anterior)
        var docMask = ['999.999.999-99', '99.999.999/9999-99'];
        var campo = document.querySelector('#cpf_cnpj');
        if (!campo) return;

        function aplicarMascara() {
            var v = campo.value.replace(/\D/g, '');
            var m = v.length > 11 ? 1 : 0;
            VMasker(campo).unMask();
            VMasker(campo).maskPattern(docMask[m]);
            campo.value = VMasker.toPattern(v, docMask[m]);
        }

        campo.addEventListener('input', aplicarMascara, false);
    })();
</script>
@endsection
</x-area-empresa-layout>

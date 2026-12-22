<x-area-admin-layout title="Adicionar Empresa">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div>
        <a href="{{ route('admin.empresas.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para empresas
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Adicionar empresa</h1>
        <p class="mt-1 text-sm text-gray-500">Informe o CNPJ: os dados são consultados na Receita Federal e a empresa é criada para você completar na edição.</p>
    </div>

    @include('components.mensagens')

    <div class="max-w-2xl bg-white rounded-lg shadow-xs">
        {!! Form::open(['route' => 'admin.empresas.store', 'x-data' => '{ enviando: false }', 'x-on:submit' => 'enviando = true']) !!}
            <div class="px-5 py-5">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">CNPJ <span class="text-red-600">*</span></span>
                    {!! Form::text('cpf_cnpj', null, [
                        'required', 'id' => 'cpf_cnpj', 'placeholder' => '00.000.000/0000-00', 'autofocus',
                        'class' => 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue',
                    ]) !!}
                    @error('cpf_cnpj')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>

                <button type="submit" x-bind:disabled="enviando"
                        class="w-full mt-5 inline-flex items-center justify-center px-5 py-3 rounded-lg bg-blue-600 text-white text-sm font-semibold shadow-md hover:bg-blue-700">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <span x-show="!enviando">Consultar e cadastrar</span>
                    <span x-show="enviando" style="display: none;">Consultando a Receita Federal...</span>
                </button>
            </div>
            <div class="px-5 py-4 bg-gray-50 border-t border-gray-100 rounded-b-lg text-xs text-gray-600 leading-relaxed">
                Se o CNPJ já estiver cadastrado, você é levado para a edição da empresa existente.
                A empresa nova fica com o usuário nº 1 como responsável, inscrição municipal "00000" e licença vencida: ajuste na edição.
            </div>
        {!! Form::close() !!}
    </div>
</div>

@section('jquery')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/vanilla-masker/1.2.0/vanilla-masker.min.js"
            integrity="sha512-RbMQw6xKGymv6bRMO4z5OxHBzzem7BPEQX7nTJC9G08A70gXdUka76Rvgey83MsSXrIEJddog0vxUKN6iTce2Q=="
            crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    @include('admin.empresas._mascara-documento')
@endsection
</x-area-admin-layout>

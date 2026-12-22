<x-area-cliente-layout title="Meu Cadastro">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Meu Cadastro') }}
        </h2>
    </x-slot>

    <div class="py-10 mx-auto max-w-3xl sm:px-6 lg:px-8">
        @include('components.mensagens')

        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg py-1">
            <h1 class="px-4 py-3">
                Meu Cadastro
                <p class="mt-1 text-sm text-gray-500">
                    {{ $user->name }} &middot; {{ $user->email }}
                </p>
            </h1>

            @if($precisaAtualizar)
                <div class="mx-4 mb-2 px-4 py-3 text-sm text-yellow-800 bg-yellow-100 border-l-4 border-yellow-500 rounded">
                    @if(empty($user->whatsapp))
                        Precisamos do <b>seu</b> número de WhatsApp para falar diretamente com você
                        (não o número da empresa). O acesso ao portal é liberado após informá-lo.
                    @else
                        Faz mais de {{ $validadeDias }} dias desde a última confirmação. Confirme se o número abaixo
                        continua sendo o seu WhatsApp ou informe o novo número.
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('meu-cadastro.update') }}" class="px-4 py-3">
                @csrf
                @method('PUT')

                <label class="block text-sm">
                    <span class="text-gray-700">WhatsApp para contato <span class="text-red-600">*</span></span>
                    <input id="whatsapp" name="whatsapp" type="tel" inputmode="numeric" autocomplete="tel-national"
                           maxlength="15" required placeholder="(62) 99999-8888"
                           value="{{ old('whatsapp', $user->whatsapp_formatado) }}"
                           class="block w-full mt-1 text-sm form-input focus:border-purple-400 focus:outline-none focus:shadow-outline-purple">
                    @if ($errors->has('whatsapp_digitos'))
                        <span class="text-xs text-red-600">
                            <strong>{{ $errors->first('whatsapp_digitos') }}</strong>
                        </span>
                    @endif
                </label>

                @if($user->whatsapp_atualizado_em)
                    <p class="mt-2 text-xs text-gray-500">
                        Última confirmação: {{ $user->whatsapp_atualizado_em->format('d/m/Y') }}.
                        Pediremos nova confirmação a cada {{ $validadeDias }} dias.
                    </p>
                @endif

                <div class="mt-4 flex justify-end">
                    <button type="submit"
                            class="inline-flex justify-center rounded-md border border-transparent px-4 py-2 bg-green-600 text-sm font-medium text-white shadow-sm hover:bg-green-500 focus:outline-none">
                        {{ empty($user->whatsapp) ? 'Salvar' : 'Confirmar número' }}
                    </button>
                </div>
            </form>
        </div>

        @if ($certificadosVinculados->isNotEmpty())
            @include('meu-cadastro._certificados')
        @endif
    </div>

@section('otherJS')
<script>
    (function () {
        var campo = document.getElementById('whatsapp');
        if (!campo) return;

        function mascarar(valor) {
            var d = valor.replace(/\D/g, '').slice(0, 11);
            if (d.length <= 2) return d.length ? '(' + d : '';
            if (d.length <= 7) return '(' + d.slice(0, 2) + ') ' + d.slice(2);
            return '(' + d.slice(0, 2) + ') ' + d.slice(2, 7) + '-' + d.slice(7);
        }

        campo.addEventListener('input', function () { campo.value = mascarar(campo.value); });
        campo.value = mascarar(campo.value);
    })();
</script>
@endsection
</x-area-cliente-layout>

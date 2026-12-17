<x-guest-layout title="Contestar titularidade">
    <div class="flex items-center justify-center min-h-screen p-6 bg-gradient-to-br from-purple-50 via-gray-50 to-white">
        <div class="w-full max-w-md overflow-hidden bg-white shadow-xl rounded-2xl">
            <div class="h-2 bg-purple-600"></div>
            <div class="px-6 py-8 sm:px-10">
                <h1 class="mb-1 text-xl font-semibold text-center text-gray-700">Contestar titularidade</h1>
                <p class="text-sm text-center text-gray-700">{{ $certificado['razao_social'] }}</p>
                <p class="mb-6 text-sm text-center text-gray-500">CNPJ {{ \App\Utilitarios\Utilitarios::formatar('cnpj', $certificado['cnpj']) }}</p>

                @if ($errors->any())
                    <div class="p-3 mb-6 text-sm text-red-600 border border-red-200 rounded-lg bg-red-50" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <p class="mb-4 text-sm text-gray-600">
                    Esta empresa está na conta de outro usuário. Se você é o titular e não reconhece esse cadastro, informe seus dados. O suporte vai analisar e entrar em contato.
                </p>

                <form method="POST" action="{{ route('login.certificado.contestar.store') }}">
                    @csrf
                    <label class="block text-sm">
                        <span class="text-gray-700">Nome completo</span>
                        <input class="block w-full mt-1 text-sm form-input" name="name" value="{{ old('name') }}" required autocomplete="name" />
                    </label>
                    <label class="block mt-4 text-sm">
                        <span class="text-gray-700">E-mail</span>
                        <input class="block w-full mt-1 text-sm form-input" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" />
                    </label>
                    <label class="block mt-4 text-sm">
                        <span class="text-gray-700">Telefone ou WhatsApp</span>
                        <input class="block w-full mt-1 text-sm form-input" type="tel" name="telefone" value="{{ old('telefone') }}" maxlength="20" required autocomplete="tel" />
                    </label>
                    <label class="block mt-4 text-sm">
                        <span class="text-gray-700">Mensagem (opcional)</span>
                        <textarea class="block w-full mt-1 text-sm form-input" name="mensagem" rows="3" maxlength="1000">{{ old('mensagem') }}</textarea>
                    </label>
                    <button class="block w-full px-4 py-2 mt-6 text-sm font-medium text-center text-white bg-purple-600 rounded-lg hover:bg-purple-700" type="submit">
                        Enviar contestação
                    </button>
                </form>

                <p class="mt-6 text-sm text-center text-gray-600">
                    <a class="font-medium text-purple-600 hover:underline" href="{{ route('login') }}">Voltar ao login</a>
                </p>
            </div>
        </div>
    </div>
</x-guest-layout>

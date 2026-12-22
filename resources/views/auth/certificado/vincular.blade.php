<x-guest-layout title="Vincular certificado digital">
    <div class="flex items-center justify-center min-h-screen p-6 bg-gradient-to-br from-purple-50 via-gray-50 to-white">
        <div class="w-full max-w-md overflow-hidden bg-white shadow-xl rounded-2xl">
            <div class="h-2 bg-purple-600"></div>
            <div class="px-6 py-8 text-sm text-gray-600 sm:px-10">
                <h1 class="mb-4 text-xl font-semibold text-center text-gray-700">{{ $somenteSenha ? 'Adicionar empresa à sua conta?' : 'Vincular certificado à sua conta?' }}</h1>
                <p><strong>{{ $certificado['razao_social'] }}</strong></p>
                <p>CNPJ {{ \App\Utilitarios\Utilitarios::formatar('cnpj', $certificado['cnpj']) }}</p>
                <p class="mt-4">Conta: <strong>{{ auth()->user()->email }}</strong></p>

                @if ($errors->any())
                    <div class="p-3 mt-4 text-sm text-red-600 border border-red-200 rounded-lg bg-red-50" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                @if ($somenteSenha)
                    <p class="mt-4">A empresa será adicionada à sua conta. Como você tem acesso a outras empresas, o login continuará sendo com e-mail e senha.</p>
                @else
                    <p class="mt-4">Quem tiver este certificado poderá entrar na sua conta <strong>sem a senha</strong>. Se você passar a ter acesso a outras empresas, a senha volta a ser exigida.</p>
                @endif

                <form method="POST" action="{{ route('login.certificado.vincular') }}">
                    @csrf
                    <button class="block w-full px-4 py-2 mt-6 font-medium text-center text-white bg-purple-600 rounded-lg hover:bg-purple-700" type="submit">{{ $somenteSenha ? 'Adicionar empresa' : 'Vincular' }}</button>
                </form>
                <a class="block mt-4 font-medium text-center text-purple-600 hover:underline" href="{{ route('dashboard') }}">Agora não</a>
            </div>
        </div>
    </div>
</x-guest-layout>

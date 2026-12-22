<x-guest-layout title="Recuperar Senha">
    <div class="flex items-center justify-center min-h-screen p-6 bg-gradient-to-br from-purple-50 via-gray-50 to-white">
        <div class="w-full max-w-md">
            <div class="overflow-hidden bg-white shadow-xl rounded-2xl">
                {{-- Faixa superior com a identidade do portal --}}
                <div class="h-2 bg-purple-600"></div>

                <div class="px-6 py-8 sm:px-10">
                    <div class="flex justify-center mb-6">
                        <a href="{{ url('/') }}">
                            <img src="{{ asset('img/logo.png') }}" alt="Portal Nota Fácil" class="h-14 w-auto" />
                        </a>
                    </div>

                    <div class="flex justify-center mb-4">
                        <div class="flex items-center justify-center rounded-full w-14 h-14 bg-purple-100">
                            <svg class="w-7 h-7 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                            </svg>
                        </div>
                    </div>

                    <h1 class="mb-1 text-xl font-semibold text-center text-gray-700">
                        Recuperação de senha
                    </h1>
                    <p class="mb-6 text-sm text-center text-gray-500">
                        Informe o e-mail usado no cadastro e enviaremos um link para você criar uma nova senha.
                    </p>

                    @if ($errors->any())
                        <div class="p-3 mb-6 text-sm text-red-600 border border-red-200 rounded-lg bg-red-50" role="alert">
                            <div class="font-medium">Opa! Algo deu errado.</div>
                            <ul class="mt-2 list-disc list-inside">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (session('status'))
                        <div class="p-3 mb-6 text-sm font-medium text-green-700 border border-green-200 rounded-lg bg-green-50" role="alert">
                            {{ session('status') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.email') }}">
                        @csrf

                        <label class="block text-sm">
                            <span class="text-gray-700">E-mail</span>
                            <input class="block w-full mt-1 text-sm focus:border-purple-400 focus:outline-none focus:shadow-outline-purple form-input" placeholder="Informe seu e-mail de cadastro" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus />
                        </label>

                        <button class="block w-full px-4 py-2 mt-6 text-sm font-medium leading-5 text-center text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple" type="submit">
                            Enviar link de redefinição
                        </button>
                    </form>

                    <p class="mt-6 text-sm text-center text-gray-600">
                        Lembrou a senha?
                        <a class="font-medium text-purple-600 hover:underline" href="{{ route('login') }}">Voltar para o login</a>
                    </p>
                </div>
            </div>

            <p class="mt-6 text-xs text-center text-gray-500">
                &copy; {{ date('Y') }} Portal Nota Fácil
            </p>
        </div>
    </div>
</x-guest-layout>

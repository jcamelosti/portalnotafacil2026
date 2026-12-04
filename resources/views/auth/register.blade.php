<x-guest-layout title="Criar Conta">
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

                    <h1 class="mb-1 text-xl font-semibold text-center text-gray-700">
                        Crie sua conta
                    </h1>
                    <p class="mb-6 text-sm text-center text-gray-500">
                        Comece a emitir suas notas fiscais em poucos minutos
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

                    <form method="POST" action="{{ route('register') }}">
                        @csrf

                        <label class="block text-sm">
                            <span class="text-gray-700">Nome completo</span>
                            <input class="block w-full mt-1 text-sm focus:border-purple-400 focus:outline-none focus:shadow-outline-purple form-input" placeholder="Seu nome completo" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name" />
                        </label>

                        <label class="block mt-4 text-sm">
                            <span class="text-gray-700">E-mail</span>
                            <input class="block w-full mt-1 text-sm focus:border-purple-400 focus:outline-none focus:shadow-outline-purple form-input" placeholder="seuemail@dominio.com.br" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" />
                        </label>

                        <label class="block mt-4 text-sm">
                            <span class="text-gray-700">Senha</span>
                            <input class="block w-full mt-1 text-sm focus:border-purple-400 focus:outline-none focus:shadow-outline-purple form-input" placeholder="***************" type="password" name="password" required autocomplete="new-password" />
                            <span class="block mt-1 text-xs text-gray-500">Mínimo de 8 caracteres.</span>
                        </label>

                        <label class="block mt-4 text-sm">
                            <span class="text-gray-700">Confirme a senha</span>
                            <input class="block w-full mt-1 text-sm focus:border-purple-400 focus:outline-none focus:shadow-outline-purple form-input" placeholder="***************" type="password" name="password_confirmation" required autocomplete="new-password" />
                        </label>

                        <button class="block w-full px-4 py-2 mt-6 text-sm font-medium leading-5 text-center text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple" type="submit">
                            {{ __('Register') }}
                        </button>
                    </form>

                    <p class="mt-6 text-sm text-center text-gray-600">
                        Já é cliente?
                        <a class="font-medium text-purple-600 hover:underline" href="{{ route('login') }}">Acesse sua conta</a>
                    </p>
                </div>
            </div>

            <p class="mt-6 text-xs text-center text-gray-500">
                &copy; {{ date('Y') }} Portal Nota Fácil
            </p>
        </div>
    </div>
</x-guest-layout>

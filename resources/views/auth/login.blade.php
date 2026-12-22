<x-guest-layout title="Login">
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
                        Acesse sua conta
                    </h1>
                    <p class="mb-6 text-sm text-center text-gray-500">
                        Informe seu e-mail e senha para continuar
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

                    <form method="POST" action="{{ route('login') }}">
                        @csrf

                        <label class="block text-sm">
                            <span class="text-gray-700">E-mail</span>
                            <input class="block w-full mt-1 text-sm focus:border-purple-400 focus:outline-none focus:shadow-outline-purple form-input" placeholder="E-mail de acesso" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus />
                        </label>

                        <label class="block mt-4 text-sm">
                            <span class="text-gray-700">Senha</span>
                            <input class="block w-full mt-1 text-sm focus:border-purple-400 focus:outline-none focus:shadow-outline-purple form-input" placeholder="***************" type="password" name="password" required autocomplete="current-password" />
                        </label>

                        <div class="flex items-center justify-between mt-4 text-sm">
                            <label class="flex items-center">
                                <input type="checkbox" class="form-checkbox" name="remember">
                                <span class="ml-2 text-gray-700">{{ __('Remember me') }}</span>
                            </label>

                            <a class="font-medium text-purple-600 hover:underline" href="{{ route('password.request') }}">
                                Esqueceu sua senha?
                            </a>
                        </div>

                        <button class="block w-full px-4 py-2 mt-6 text-sm font-medium leading-5 text-center text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple" type="submit">
                            {{ __('Login') }}
                        </button>
                    </form>

                    @if (filled(config('services.certificado_login.url')))
                        <a class="block w-full px-4 py-2 mt-4 text-sm font-medium leading-5 text-center text-purple-600 transition-colors duration-150 border border-purple-600 rounded-lg hover:bg-purple-50" href="{{ route('login.certificado.iniciar') }}">
                            Entrar com certificado digital (e-CNPJ)
                        </a>
                    @endif

                    <p class="mt-6 text-sm text-center text-gray-600">
                        Ainda não tem uma conta?
                        <a class="font-medium text-purple-600 hover:underline" href="/register">Criar uma conta</a>
                    </p>
                </div>
            </div>

            <p class="mt-6 text-xs text-center text-gray-500">
                &copy; {{ date('Y') }} Portal Nota Fácil
            </p>
        </div>
    </div>
</x-guest-layout>

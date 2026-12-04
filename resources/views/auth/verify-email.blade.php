<x-guest-layout title="Verificar E-mail">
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
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                        </div>
                    </div>

                    <h1 class="mb-2 text-xl font-semibold text-center text-gray-700">
                        Confirme seu endereço de e-mail
                    </h1>

                    <p class="mb-2 text-sm text-center text-gray-600">
                        Obrigado por se cadastrar! Antes de começar, confirme seu e-mail clicando no link que acabamos de enviar para:
                    </p>

                    @auth
                        <p class="mb-4 text-sm font-semibold text-center text-purple-600 break-all">
                            {{ auth()->user()->email }}
                        </p>
                    @endauth

                    <p class="mb-6 text-xs text-center text-gray-500">
                        Não recebeu o e-mail? Verifique também a caixa de spam ou lixo eletrônico. Se preferir, enviaremos um novo link.
                    </p>

                    @if (session('status') == 'verification-link-sent')
                        <div class="flex items-start p-3 mb-6 text-sm font-medium text-green-700 border border-green-200 rounded-lg bg-green-50" role="alert">
                            <svg class="flex-shrink-0 w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Um novo link de verificação foi enviado para o e-mail informado no cadastro.</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('verification.send') }}">
                        @csrf
                        <button type="submit" class="block w-full px-4 py-2 text-sm font-medium leading-5 text-center text-white transition-colors duration-150 bg-purple-600 border border-transparent rounded-lg active:bg-purple-600 hover:bg-purple-700 focus:outline-none focus:shadow-outline-purple">
                            Reenviar e-mail de verificação
                        </button>
                    </form>

                    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">
                        @csrf
                        <button type="submit" class="text-sm font-medium text-gray-600 hover:text-gray-900 hover:underline focus:outline-none">
                            Sair
                        </button>
                    </form>
                </div>
            </div>

            <p class="mt-6 text-xs text-center text-gray-500">
                &copy; {{ date('Y') }} Portal Nota Fácil
            </p>
        </div>
    </div>
</x-guest-layout>

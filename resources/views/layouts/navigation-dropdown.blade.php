@php
    $usuario = Auth::user();
    $nomeUsuario = trim((string) ($usuario->name ?? ''));
    $partesNome = preg_split('/\s+/', $nomeUsuario, -1, PREG_SPLIT_NO_EMPTY);
    $primeiroNome = $partesNome[0] ?? 'Usuário';
    $iniciais = mb_strtoupper(
        mb_substr($partesNome[0] ?? 'U', 0, 1) . (count($partesNome) > 1 ? mb_substr(end($partesNome), 0, 1) : '')
    );

    $itemMenu = 'flex items-center w-full px-3 py-2 text-sm font-medium text-gray-700 transition-colors duration-150 rounded-lg hover:bg-gray-100 hover:text-gray-900';
@endphp

<header class="z-10 bg-white border-b border-gray-200 shadow-sm">
    <div class="flex items-center justify-between h-16 px-4 sm:px-6 lg:px-8">

        {{-- Esquerda: menu mobile + saudação --}}
        <div class="flex items-center min-w-0">
            <button class="p-2 mr-3 -ml-2 text-gray-500 transition-colors duration-150 rounded-lg md:hidden hover:bg-gray-100 hover:text-gray-800 focus:outline-none focus:shadow-outline-blue"
                    @click="toggleSideMenu" aria-label="Abrir menu">
                <svg class="w-6 h-6" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <div class="min-w-0">
                <p class="text-xs font-medium tracking-wide text-gray-400 uppercase">Bem-vindo de volta</p>
                <p class="text-base font-semibold leading-tight text-gray-800 truncate">Olá, {{ $primeiroNome }}</p>
            </div>
        </div>

        {{-- Direita: menu do usuário --}}
        <div class="relative flex-shrink-0 ml-3">
            <button class="flex items-center p-1 transition-colors duration-150 rounded-full md:pr-3 md:rounded-lg hover:bg-gray-100 focus:outline-none focus:shadow-outline-blue"
                    @click="toggleProfileMenu" @keydown.escape="closeProfileMenu"
                    aria-label="Menu da conta" aria-haspopup="true">
                <span class="flex items-center justify-center flex-shrink-0 text-sm font-semibold text-white bg-blue-600 rounded-full w-9 h-9" aria-hidden="true">
                    {{ $iniciais }}
                </span>
                <span class="hidden min-w-0 ml-3 text-left md:block">
                    <span class="block text-sm font-semibold leading-tight text-gray-800 truncate" style="max-width: 12rem;">{{ $nomeUsuario }}</span>
                    <span class="block text-xs leading-tight text-gray-500 truncate" style="max-width: 12rem;">{{ $usuario->email }}</span>
                </span>
                <svg class="hidden w-4 h-4 ml-2 text-gray-400 md:block" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>

            <template x-if="isProfileMenuOpen">
                <div @click.away="closeProfileMenu" @keydown.escape="closeProfileMenu"
                     class="absolute right-0 z-20 mt-2 overflow-hidden bg-white border border-gray-100 shadow-lg w-72 rounded-xl"
                     role="menu" aria-label="Menu da conta">

                    {{-- Identificação --}}
                    <div class="flex items-center px-4 py-3 border-b border-gray-100 bg-gray-50">
                        <span class="flex items-center justify-center flex-shrink-0 w-10 h-10 text-sm font-semibold text-white bg-blue-600 rounded-full" aria-hidden="true">
                            {{ $iniciais }}
                        </span>
                        <div class="min-w-0 ml-3">
                            <p class="text-sm font-semibold text-gray-800 truncate">{{ $nomeUsuario }}</p>
                            <p class="text-xs text-gray-500 truncate">{{ $usuario->email }}</p>
                        </div>
                    </div>

                    <ul class="p-2">
                        <li>
                            <a class="{{ $itemMenu }}" href="/user/profile" role="menuitem">
                                <svg class="w-5 h-5 mr-3 text-gray-400" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                {{ __('Profile') }}
                            </a>
                        </li>

                        @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
                            <li>
                                <a class="{{ $itemMenu }}" href="/user/api-tokens" role="menuitem">
                                    <svg class="w-5 h-5 mr-3 text-gray-400" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                    </svg>
                                    {{ __('API Tokens') }}
                                </a>
                            </li>
                        @endif

                        @if (Laravel\Jetstream\Jetstream::hasTeamFeatures())
                            <li class="px-3 pt-3 pb-1 text-xs font-semibold tracking-wide text-gray-400 uppercase">
                                {{ __('Manage Team') }}
                            </li>
                            <li>
                                <a class="{{ $itemMenu }}" href="/teams/{{ $usuario->currentTeam->id }}" role="menuitem">
                                    <svg class="w-5 h-5 mr-3 text-gray-400" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                    {{ __('Team Settings') }}
                                </a>
                            </li>
                            @can('create', Laravel\Jetstream\Jetstream::newTeamModel())
                                <li>
                                    <a class="{{ $itemMenu }}" href="/teams/create" role="menuitem">
                                        <svg class="w-5 h-5 mr-3 text-gray-400" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        {{ __('Create New Team') }}
                                    </a>
                                </li>
                            @endcan

                            <li class="px-3 pt-3 pb-1 text-xs font-semibold tracking-wide text-gray-400 uppercase">
                                {{ __('Switch Teams') }}
                            </li>
                            @foreach ($usuario->allTeams() as $team)
                                <li>
                                    <form method="POST" action="/current-team">
                                        @method('PUT')
                                        @csrf
                                        <input type="hidden" name="team_id" value="{{ $team->id }}">
                                        <button type="submit" class="{{ $itemMenu }}" role="menuitem">
                                            <svg class="w-5 h-5 mr-3 {{ $usuario->isCurrentTeam($team) ? 'text-green-500' : 'text-gray-400' }}" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                            <span class="truncate">{{ $team->name }}</span>
                                        </button>
                                    </form>
                                </li>
                            @endforeach
                        @endif
                    </ul>

                    <div class="p-2 border-t border-gray-100">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" role="menuitem"
                                    class="flex items-center w-full px-3 py-2 text-sm font-medium text-red-600 transition-colors duration-150 rounded-lg hover:bg-red-50 hover:text-red-700 focus:outline-none">
                                <svg class="w-5 h-5 mr-3" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                                {{ __('Logout') }}
                            </button>
                        </form>
                    </div>
                </div>
            </template>
        </div>
    </div>
</header>

{{--
    Menu lateral padrão (desktop e mobile).

    Parâmetros:
    - $secoesMenu  array  [titulo|null => [item, ...]]. Título null = seção sem rótulo, separada por linha.
                          item: route, active (padrão de routeIs), label, icon (conteúdo do SVG 24x24),
                                title (opcional, tooltip), visible (opcional, bool; padrão true).
    - $rotaLogo    string Rota do link da logo (padrão: dashboard).
    - $contexto    array|null Cartão abaixo da logo: titulo, subtitulo (opcional), badge (opcional).

    Usa apenas classes existentes no Tailwind 1.x pré-compilado (public/css/app.css).
--}}
<nav class="pb-6" aria-label="Menu principal">
    <a class="flex items-center h-16 px-6 border-b border-gray-200" href="{{ route($rotaLogo ?? 'dashboard') }}">
        <img src="{{ asset('img/logo.png') }}" alt="{{ config('app.name') }}" class="block w-auto h-10" />
    </a>

    @if (!empty($contexto['titulo']))
        <div class="px-3 pt-4">
            <div class="px-3 py-3 border border-gray-200 rounded-lg bg-gray-50">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold tracking-wide text-gray-400 uppercase">Empresa</p>
                    @if (!empty($contexto['badge']))
                        <span class="px-2 text-xs font-semibold text-blue-700 bg-blue-100 rounded-full">{{ $contexto['badge'] }}</span>
                    @endif
                </div>
                <p class="mt-1 text-sm font-semibold leading-tight text-gray-800 truncate" title="{{ $contexto['titulo'] }}">{{ $contexto['titulo'] }}</p>
                @if (!empty($contexto['subtitulo']))
                    <p class="mt-1 text-xs text-gray-500 truncate">{{ $contexto['subtitulo'] }}</p>
                @endif
            </div>
        </div>
    @endif

    @foreach ($secoesMenu as $tituloSecao => $itens)
        @php $itensVisiveis = array_filter($itens, fn ($item) => $item['visible'] ?? true); @endphp
        @if (count($itensVisiveis))
            @if (is_string($tituloSecao) && $tituloSecao !== '')
                <p class="px-6 pt-4 mt-2 mb-2 text-xs font-semibold tracking-wide text-gray-400 uppercase">{{ $tituloSecao }}</p>
            @else
                <div class="pt-2 mx-6 mt-4 mb-2 border-t border-gray-200"></div>
            @endif
            <ul class="space-y-1">
                @foreach ($itensVisiveis as $item)
                    @php $ativo = request()->routeIs($item['active']); @endphp
                    <li class="relative mx-3">
                        <a data-turbolinks-action="replace"
                           href="{{ route($item['route']) }}"
                           @isset($item['title']) title="{{ $item['title'] }}" @endisset
                           @if ($ativo) aria-current="page" @endif
                           class="flex items-center px-3 py-2 text-sm font-medium transition-colors duration-150 rounded-lg {{ $ativo ? 'bg-blue-50 text-blue-700' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                            <svg class="flex-shrink-0 w-5 h-5 {{ $ativo ? 'text-blue-600' : 'text-gray-400' }}" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                {!! $item['icon'] !!}
                            </svg>
                            <span class="ml-3 truncate">{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    @endforeach
</nav>

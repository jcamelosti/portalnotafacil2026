<x-area-cliente-layout title="Vencimento dos Certificados">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Vencimento dos Certificados') }}
        </h2>
    </x-slot>

    @php
        $estilos = [
            'vencido' => ['badge' => 'bg-red-100 text-red-700',       'dias' => 'text-red-600',    'barra' => 'bg-red-500',    'borda' => 'border-red-500',    'fundo' => 'bg-red-50',    'rotulo' => 'Vencido'],
            'critico' => ['badge' => 'bg-orange-100 text-orange-700', 'dias' => 'text-orange-600', 'barra' => 'bg-orange-500', 'borda' => 'border-orange-500', 'fundo' => 'bg-orange-50', 'rotulo' => 'Vence em breve'],
            'atencao' => ['badge' => 'bg-yellow-100 text-yellow-800', 'dias' => 'text-yellow-700', 'barra' => 'bg-yellow-400', 'borda' => 'border-yellow-400', 'fundo' => 'bg-yellow-50', 'rotulo' => 'Atenção'],
            'ok'      => ['badge' => 'bg-green-100 text-green-700',   'dias' => 'text-green-700',  'barra' => 'bg-green-500',  'borda' => 'border-green-500',  'fundo' => 'bg-green-50',  'rotulo' => 'Em dia'],
            'sem'     => ['badge' => 'bg-gray-100 text-gray-600',     'dias' => 'text-gray-500',   'barra' => 'bg-gray-300',   'borda' => 'border-gray-300',   'fundo' => 'bg-gray-50',   'rotulo' => 'Sem certificado'],
        ];

        $filtros = [
            '30'       => 'Vencem em até 30 dias',
            '60'       => 'Vencem em até 60 dias',
            '90'       => 'Vencem em até 90 dias',
            'vencidos' => 'Somente vencidos',
            'sem'      => 'Sem certificado',
            'todos'    => 'Todas as empresas',
        ];

        $cardsResumo = [
            ['vencido', 'Vencidos', 'vencidos'],
            ['critico', 'Até 30 dias', '30'],
            ['atencao', '31 a 90 dias', '90'],
            ['ok', 'Em dia', 'todos'],
            ['sem', 'Sem certificado', 'sem'],
        ];

        $whatsapp = 'https://wa.me/' . config('suporte.whatsapp') . '?text=';
    @endphp

    <div class="py-10 mx-auto w-full sm:px-6 lg:px-8">

        {{-- Cabeçalho --}}
        <div class="bg-white overflow-hidden shadow-xl sm:rounded-lg">
            <div class="px-4 py-4 sm:px-6 sm:flex sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-lg font-semibold text-gray-800">Vencimento dos Certificados Digitais</h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Acompanhe a validade dos certificados de todas as suas empresas e renove antes de parar de emitir notas.
                    </p>
                </div>
                <a href="{{ route('empresas-certificados.index') }}"
                    class="mt-3 sm:mt-0 inline-flex justify-center rounded-md border border-blue-700 px-4 py-2 bg-white text-sm font-medium text-gray-700 shadow-sm hover:text-gray-500 transition">
                    Todos os certificados
                </a>
            </div>

            {{-- Resumo --}}
            <div class="grid grid-cols-2 gap-3 px-4 pb-4 sm:px-6 md:grid-cols-5">
                @foreach ($cardsResumo as [$chave, $titulo, $filtroCard])
                    <a href="{{ route('empresas-certificados.vencimentos', ['filtro' => $filtroCard]) }}"
                        class="block rounded-lg border border-gray-200 p-3 hover:shadow-md transition">
                        <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold {{ $estilos[$chave]['badge'] }}">
                            {{ $titulo }}
                        </span>
                        <p class="mt-2 text-2xl font-bold text-gray-800">{{ $resumo[$chave] }}</p>
                        <p class="text-xs text-gray-500">{{ $resumo[$chave] == 1 ? 'empresa' : 'empresas' }}</p>
                    </a>
                @endforeach
            </div>

            {{-- Filtro --}}
            <form method="GET" action="{{ route('empresas-certificados.vencimentos') }}"
                class="bg-gray-50 px-4 py-3 sm:px-6">
                <label class="block text-sm">
                    <span class="text-gray-700">Exibir:</span>
                    <select name="filtro" onchange="this.form.submit()"
                        class="block w-full mt-1 text-sm form-select focus:border-purple-400 focus:outline-none">
                        @foreach ($filtros as $valor => $rotulo)
                            <option value="{{ $valor }}" {{ $filtro === (string) $valor ? 'selected' : '' }}>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </label>
                <noscript>
                    <button type="submit" class="rounded-md bg-green-600 px-4 py-2 text-sm font-medium text-white">Filtrar</button>
                </noscript>
            </form>
        </div>

        @include('components.mensagens')

        {{-- Lista --}}
        <div class="mt-6 bg-white shadow-xl sm:rounded-lg overflow-hidden">
            @forelse ($linhas as $linha)
                @php
                    $estilo = $estilos[$linha->situacao];
                    $empresa = $linha->empresa;
                    $certificado = $linha->certificado;
                    // Barra: 365 dias = cheia
                    $percentual = is_null($linha->dias) ? 0 : max(0, min(100, round($linha->dias / 365 * 100)));
                    $msgWhats = rawurlencode("Olá! Quero renovar o Certificado Digital da empresa {$empresa->razao_social} ({$empresa->cpf_cnpj_fmt}) e ganhar 1 ano de licença.");
                @endphp

                {{-- Obs.: tailwind.output.css é carregado depois do app.css e redefine w-full/flex-col/text-left,
                     anulando variantes md:/sm:. Por isso a linha usa flex-wrap + gap, sem trocar classes por breakpoint. --}}
                <div class="flex flex-wrap items-center gap-4 px-4 py-4 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">

                    {{-- Faixa de cor da situação --}}
                    <div class="w-1 self-stretch rounded-full {{ $estilo['barra'] }}"></div>

                    {{-- Dias restantes --}}
                    <div class="w-28 flex-shrink-0 text-center rounded-lg py-2 {{ $estilo['fundo'] }}">
                        @if (is_null($linha->dias))
                            <p class="text-sm font-semibold {{ $estilo['dias'] }}">—</p>
                        @elseif ($linha->dias < 0)
                            <p class="text-3xl font-black {{ $estilo['dias'] }}">{{ abs($linha->dias) }}</p>
                            <p class="text-xs font-semibold {{ $estilo['dias'] }}">{{ abs($linha->dias) == 1 ? 'dia vencido' : 'dias vencido' }}</p>
                        @elseif ($linha->dias == 0)
                            <p class="text-xl font-black {{ $estilo['dias'] }}">Hoje</p>
                            <p class="text-xs font-semibold {{ $estilo['dias'] }}">vence hoje</p>
                        @else
                            <p class="text-3xl font-black {{ $estilo['dias'] }}">{{ $linha->dias }}</p>
                            <p class="text-xs font-semibold text-gray-500">{{ $linha->dias == 1 ? 'dia restante' : 'dias restantes' }}</p>
                        @endif
                    </div>

                    {{-- Empresa --}}
                    <div class="flex-1" style="min-width: 220px;">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-bold text-gray-800 break-words">{{ $empresa->razao_social }}</h3>
                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-semibold {{ $estilo['badge'] }}">
                                {{ $estilo['rotulo'] }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-500">{{ $empresa->cpf_cnpj_fmt }}</p>

                        @if ($certificado)
                            <p class="mt-1 text-sm text-gray-600">
                                Validade: <span class="font-semibold">{{ $certificado->data_validade->format('d/m/Y') }}</span>
                            </p>
                            <div class="mt-2 h-2 w-full max-w-xs rounded-full bg-gray-100 overflow-hidden">
                                <div class="h-2 rounded-full {{ $estilo['barra'] }}" style="width: {{ $percentual }}%"></div>
                            </div>
                        @else
                            <p class="mt-1 text-sm text-gray-600">Nenhum certificado cadastrado para esta empresa.</p>
                        @endif
                    </div>

                    {{-- Ações --}}
                    <div class="flex flex-wrap gap-2">
                        @if ($linha->situacao !== 'ok')
                            <a href="{{ $whatsapp . $msgWhats }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center justify-center rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700 transition">
                                {{ $certificado ? 'Renovar + 1 ano de licença' : 'Emitir certificado' }}
                            </a>
                        @endif

                        @if ($certificado)
                            <a href="{{ route('empresas-certificados.edit', $certificado->id) }}"
                                class="inline-flex items-center justify-center rounded-lg border border-blue-600 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50 transition">
                                Enviar novo certificado
                            </a>
                        @else
                            <a href="{{ route('empresas-certificados.create') }}"
                                class="inline-flex items-center justify-center rounded-lg border border-blue-600 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-50 transition">
                                Cadastrar certificado
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-12 px-4">
                    <p class="text-gray-500 text-sm">Nenhuma empresa encontrada para o filtro selecionado.</p>
                    @if ($filtro !== 'todos')
                        <a href="{{ route('empresas-certificados.vencimentos', ['filtro' => 'todos']) }}"
                            class="mt-3 inline-block text-sm font-medium text-blue-700 hover:underline">
                            Ver todas as empresas
                        </a>
                    @endif
                </div>
            @endforelse
        </div>

        @if ($linhas->isNotEmpty())
            <p class="mt-3 text-xs text-gray-500">
                {{ $linhas->count() }} {{ $linhas->count() == 1 ? 'empresa listada' : 'empresas listadas' }}.
                Ao renovar o certificado com a gente, você ganha 1 ano de licença do {{ config('app.name') }}.
            </p>
        @endif
    </div>
</x-area-cliente-layout>

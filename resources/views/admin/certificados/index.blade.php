<x-area-admin-layout title="Certificados Digitais">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Certificados Digitais') }}
        </h2>
    </x-slot>

    @php
        $situacaoAtual = $filtros['situacao'] ?? '';
        $cards = [
            'vencidos'        => ['label' => 'Vencidos',                                         'valor' => (int) $contadores->vencidos,        'cor' => 'red'],
            'a_vencer'        => ['label' => "Vencem em até {$diasAVencer} dias",                'valor' => (int) $contadores->a_vencer,        'cor' => 'orange'],
            'atencao'         => ['label' => ($diasAVencer + 1) . " a {$diasAtencao} dias",      'valor' => (int) $contadores->atencao,         'cor' => 'yellow'],
            'validos'         => ['label' => 'Válidos',                                          'valor' => (int) $contadores->validos,         'cor' => 'green'],
            'sem_certificado' => ['label' => 'Sem certificado',                                  'valor' => (int) $contadores->sem_certificado, 'cor' => 'gray'],
        ];
        $situacoes = ['' => 'Todas'] + collect($cards)->map(fn ($c) => $c['label'])->all();

        // Classes completas (literais) para não serem removidas pelo purge do Tailwind
        $estilos = [
            'red'    => ['card' => 'border-red-500 bg-red-50',       'titulo' => 'text-red-700',    'ring' => 'shadow-outline-red',    'badge' => 'bg-red-100 text-red-700',       'dot' => 'bg-red-500',    'dias' => 'text-red-600'],
            'orange' => ['card' => 'border-orange-500 bg-orange-50', 'titulo' => 'text-orange-700', 'ring' => 'shadow-outline-orange', 'badge' => 'bg-orange-100 text-orange-700', 'dot' => 'bg-orange-500', 'dias' => 'text-orange-600'],
            'yellow' => ['card' => 'border-yellow-400 bg-yellow-50', 'titulo' => 'text-yellow-800', 'ring' => 'shadow-outline-yellow', 'badge' => 'bg-yellow-100 text-yellow-800', 'dot' => 'bg-yellow-400', 'dias' => 'text-yellow-700'],
            'green'  => ['card' => 'border-green-500 bg-green-50',   'titulo' => 'text-green-700',  'ring' => 'shadow-outline-green',  'badge' => 'bg-green-100 text-green-700',   'dot' => 'bg-green-500',  'dias' => 'text-green-700'],
            'gray'   => ['card' => 'border-gray-500 bg-gray-50',     'titulo' => 'text-gray-700',   'ring' => 'shadow-outline-gray',   'badge' => 'bg-gray-200 text-gray-700',     'dot' => 'bg-gray-500',   'dias' => 'text-gray-500'],
        ];
    @endphp

    <div class="w-full px-4 py-6 sm:px-6 lg:px-8">

        <div class="bg-white shadow-xl rounded-lg py-1">
            <h1 class="px-4 py-3">
                Certificados Digitais
                <p class="mt-1 text-sm text-gray-500">
                    Vencimento dos certificados digitais de todas as empresas cadastradas
                </p>
            </h1>

            {{-- Contadores / filtro rápido --}}
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4 px-4 pb-4">
                @foreach ($cards as $chave => $card)
                    <a href="{{ route('admin.certificados.index', array_merge(request()->except(['situacao', 'page']), ['situacao' => $situacaoAtual === $chave ? '' : $chave])) }}"
                       class="block rounded-lg border-l-4 {{ $estilos[$card['cor']]['card'] }} px-4 py-3 hover:shadow-md transition {{ $situacaoAtual === $chave ? $estilos[$card['cor']]['ring'] : '' }}">
                        <p class="text-xs font-semibold uppercase {{ $estilos[$card['cor']]['titulo'] }}">{{ $card['label'] }}</p>
                        <p class="text-2xl font-bold text-gray-800">{{ $card['valor'] }}</p>
                    </a>
                @endforeach
            </div>

            {{-- Filtros --}}
            <div class="px-4 py-3 bg-gray-50 border-t border-gray-200">
                {!! Form::open(['route' => 'admin.certificados.index', 'method' => 'GET']) !!}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <label class="block text-sm md:col-span-2">
                        <span class="text-gray-700">Empresa / CNPJ / ID:</span>
                        <input type="text" name="busca" value="{{ $filtros['busca'] ?? '' }}"
                               placeholder="Razão social, nome fantasia, CPF/CNPJ ou ID"
                               class="block w-full mt-1 text-sm form-input focus:border-purple-400 focus:outline-none focus:shadow-outline-purple">
                    </label>

                    <label class="block text-sm">
                        <span class="text-gray-700">Situação:</span>
                        {!! Form::select('situacao', $situacoes, $situacaoAtual, ['class' => 'block w-full mt-1 text-sm form-select focus:border-purple-400 focus:outline-none focus:shadow-outline-purple']) !!}
                    </label>
                </div>

                <div class="flex justify-end mt-3">
                    <a href="{{ route('admin.certificados.index') }}"
                       class="inline-flex justify-center rounded-md border border-gray-300 px-4 py-2 mr-2 bg-white text-sm font-medium text-gray-700 shadow-sm hover:text-gray-500">
                        Limpar Pesquisa
                    </a>
                    <button type="submit"
                            class="inline-flex justify-center rounded-md border border-transparent px-4 py-2 bg-green-600 text-sm font-medium text-white shadow-sm hover:bg-green-500">
                        Pesquisar
                    </button>
                </div>
                {!! Form::close() !!}
            </div>
        </div>

        @include('components.mensagens')

        {{-- Tabela --}}
        <div class="w-full mt-5 overflow-hidden rounded-lg shadow-xs bg-white">
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-4 py-3">#</th>
                            <th class="px-4 py-3">Razão Social</th>
                            <th class="px-4 py-3">CPF/CNPJ</th>
                            <th class="px-4 py-3">Responsável</th>
                            <th class="px-4 py-3">Validade Certificado</th>
                            <th class="px-4 py-3 text-center">Dias</th>
                            <th class="px-4 py-3">Situação</th>
                            <th class="px-4 py-3">Validade Licença</th>
                            <th class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y">
                        @forelse ($certificados as $item)
                            @php
                                $validade = $item->data_validade ? \Carbon\Carbon::parse($item->data_validade)->startOfDay() : null;
                                $dias = $validade ? $hoje->diffInDays($validade, false) : null;

                                if (is_null($validade)) {
                                    $sit = ['Sem certificado', 'gray'];
                                } elseif ($dias < 0) {
                                    $sit = ['Vencido', 'red'];
                                } elseif ($dias <= $diasAVencer) {
                                    $sit = [$dias === 0 ? 'Vence hoje' : 'A vencer', 'orange'];
                                } elseif ($dias <= $diasAtencao) {
                                    $sit = ['Atenção', 'yellow'];
                                } else {
                                    $sit = ['Válido', 'green'];
                                }

                                // WhatsApp do telefone da empresa (assume Brasil quando vier sem DDI)
                                $fone = preg_replace('/\D/', '', (string) $item->telefone1);
                                if (strlen($fone) === 10 || strlen($fone) === 11) {
                                    $fone = '55' . $fone;
                                }
                                $msgWhats = rawurlencode(
                                    "Olá! Aqui é do Portal Nota Fácil. " .
                                    ($validade
                                        ? ($dias < 0
                                            ? "O Certificado Digital da empresa {$item->razao_social} venceu em {$validade->format('d/m/Y')}."
                                            : "O Certificado Digital da empresa {$item->razao_social} vence em {$validade->format('d/m/Y')}.")
                                        : "Identificamos que a empresa {$item->razao_social} não possui Certificado Digital cadastrado.") .
                                    " Renovando com a gente você ganha 1 ano de licença. Podemos ajudar?"
                                );

                                $licenca = $item->licenca_validade ? \Carbon\Carbon::parse($item->licenca_validade)->startOfDay() : null;
                            @endphp
                            <tr class="text-gray-700 text-sm {{ $sit[1] === 'red' ? 'bg-red-50' : '' }}">
                                <td class="px-4 py-3">{{ $item->id }}</td>
                                <td class="px-4 py-3 font-semibold" title="{{ $item->razao_social }}">{{ Str::limit($item->razao_social, 30, '...') }}</td>
                                <td class="px-4 py-3">{{ $item->cpf_cnpj_fmt }}</td>
                                <td class="px-4 py-3">
                                    {{ $item->responsavel ?? '—' }}
                                    @if ($item->telefone1)
                                        <span class="block text-xs text-gray-500">{{ $item->telefone1 }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $validade ? $validade->format('d/m/Y') : '—' }}</td>
                                <td class="px-4 py-3 text-center">
                                    @if (is_null($dias))
                                        <span class="text-gray-400">—</span>
                                    @elseif ($dias < 0)
                                        <span class="text-lg font-bold {{ $estilos[$sit[1]]['dias'] }}">{{ abs($dias) }}</span>
                                        <span class="block text-xs {{ $estilos[$sit[1]]['dias'] }}">{{ abs($dias) == 1 ? 'dia vencido' : 'dias vencido' }}</span>
                                    @else
                                        <span class="text-lg font-bold {{ $estilos[$sit[1]]['dias'] }}">{{ $dias }}</span>
                                        <span class="block text-xs text-gray-500">{{ $dias == 1 ? 'dia restante' : 'dias restantes' }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold {{ $estilos[$sit[1]]['badge'] }}">
                                        <span class="w-2 h-2 rounded-full {{ $estilos[$sit[1]]['dot'] }} mr-1"></span>
                                        {{ $sit[0] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($licenca)
                                        <span class="{{ $licenca->lt($hoje) ? 'text-red-600 font-semibold' : '' }}">{{ $licenca->format('d/m/Y') }}</span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if ($fone && $sit[1] !== 'green')
                                        <a href="https://wa.me/{{ $fone }}?text={{ $msgWhats }}" target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center px-3 py-2 rounded-lg bg-green-600 text-white text-xs font-semibold hover:bg-green-700">
                                            WhatsApp
                                        </a>
                                    @endif
                                    <a href="{{ route('admin.empresas.edit', $item->id) }}"
                                       class="inline-flex items-center px-3 py-2 rounded-lg bg-blue-600 text-white text-xs font-semibold hover:bg-blue-700">
                                        Empresa
                                    </a>
                                    <a href="{{ route('admin.licencas.edit', $item->id) }}"
                                       class="inline-flex items-center px-3 py-2 rounded-lg border border-blue-600 text-blue-700 text-xs font-semibold hover:bg-blue-50">
                                        Licença
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center text-sm text-gray-500">
                                    Nenhuma empresa encontrada.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {!! $certificados->links('pagination') !!}
        </div>
    </div>
</x-area-admin-layout>

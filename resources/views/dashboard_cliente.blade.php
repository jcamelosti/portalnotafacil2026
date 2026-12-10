<x-area-empresa-layout title="Dashboard">
@php
    $validadeCertificado = $certificado && $certificado->data_validade ? \Carbon\Carbon::parse($certificado->data_validade)->startOfDay() : null;
    $diasCertificado = $validadeCertificado ? now()->startOfDay()->diffInDays($validadeCertificado, false) : null;

    $rotaEmitir = $ehMei ? route('servicos-mei.novo') : route('tomadores.selecionar-tomador');
    $rotaConsultar = $ehMei ? route('servicos-mei.index') : route('nota.index');
    $mesAtual = ucfirst(now()->locale('pt_BR')->translatedFormat('F/Y'));
    $ehIssnet = optional($empresa)->sigla_provedor == 'issnet';
    $iconeNota = '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6"/><path d="M9 17h4"/>';

    $indicadores = [
        ['label' => "Emitidas em {$mesAtual}", 'valor' => (int) $resumo->emitidas_mes, 'cor' => 'bg-blue-100 text-blue-600',
         'icone' => $iconeNota],
        ['label' => "Faturado em {$mesAtual}", 'valor' => 'R$ ' . number_format((float) $resumo->valor_mes, 2, ',', '.'), 'cor' => 'bg-green-100 text-green-600',
         'icone' => '<path d="M12 1v22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>'],
        $ehMei
            ? ['label' => 'Serviços pendentes de emissão', 'valor' => (int) $resumo->pendentes, 'cor' => 'bg-orange-100 text-orange-600',
               'icone' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>']
            : ['label' => "Canceladas em {$mesAtual}", 'valor' => (int) $resumo->canceladas_mes, 'cor' => 'bg-red-100 text-red-600',
               'icone' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>'],
        ['label' => $ehMei ? 'Total de notas emitidas' : 'Total de notas (todas)', 'valor' => (int) $resumo->total, 'cor' => 'bg-teal-100 text-teal-600',
         'icone' => '<path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><path d="M10 12h4"/>'],
    ];
@endphp

<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- CABEÇALHO DA EMPRESA --}}
    <div class="bg-white rounded-lg shadow-xs px-5 py-5">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
            <div class="flex items-center">
                <div class="flex-shrink-0 flex items-center justify-center w-12 h-12 mr-4 rounded-full bg-blue-100 text-blue-600">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/><path d="M15 9h2a2 2 0 0 1 2 2v10"/><path d="M8 7h2"/><path d="M8 11h2"/><path d="M8 15h2"/></svg>
                </div>
                <div>
                    <div class="flex flex-wrap items-center">
                        <h1 class="text-xl font-bold text-gray-800 mr-2">{{ $empresa->razao_social }}</h1>
                        @if ($ehMei)
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">MEI · NFS-e Nacional</span>
                        @endif
                    </div>
                    <p class="text-sm text-gray-500">{{ $empresa->cpf_cnpj_fmt }}</p>
                    @if ($validadeCertificado)
                        <p class="mt-1 text-xs {{ $diasCertificado <= 30 ? 'text-orange-600 font-semibold' : 'text-gray-500' }}">
                            Certificado digital válido até {{ $validadeCertificado->format('d/m/Y') }}
                            @if ($diasCertificado <= 30)
                                · vence em {{ $diasCertificado }} {{ $diasCertificado == 1 ? 'dia' : 'dias' }}
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center mt-4 lg:mt-0">
                @if ($ehIssnet)
                    <a href="{{ route('nfse.consultar-servicos-prestados') }}"
                    class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 0 1-15.5 6.2L3 16"/><path d="M3 12a9 9 0 0 1 15.5-6.2L21 8"/><path d="M21 3v5h-5"/><path d="M3 21v-5h5"/></svg>
                        Sincronizar serviços prestados
                    </a>
                @else
                    <a href="{{ route('servicos-tomados.index') }}"
                    class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                        Consultar emitidas/tomadas
                    </a>
                @endif
                <a href="{{ $rotaConsultar }}"
                   class="inline-flex items-center px-4 py-2 mr-2 mb-2 lg:mb-0 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                    {{ $ehMei ? 'Meus serviços' : 'Consultar notas' }}
                </a>
                <a href="{{ $rotaEmitir }}"
                   class="inline-flex items-center px-4 py-2 mb-2 lg:mb-0 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                    {{ $ehMei ? 'Novo serviço' : 'Emitir NFS-e' }}
                </a>
            </div>
        </div>
    </div>

    @include('components.mensagens')

    {{-- INDICADORES --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ($indicadores as $ind)
            <div class="flex items-center p-4 bg-white rounded-lg shadow-xs">
                <div class="flex-shrink-0 p-3 mr-4 rounded-full {{ $ind['cor'] }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">{!! $ind['icone'] !!}</svg>
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase text-gray-500">{{ $ind['label'] }}</p>
                    <p class="text-xl font-bold text-gray-800">{{ $ind['valor'] }}</p>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ÚLTIMAS NOTAS --}}
    <div class="bg-white rounded-lg shadow-xs overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <div>
                <h2 class="text-base font-semibold text-gray-800">Últimas notas emitidas</h2>
                <p class="text-xs text-gray-500">{{ $ehMei ? 'NFS-e Nacional emitidas a partir dos serviços cadastrados' : 'Notas fiscais de serviço emitidas por esta empresa' }}</p>
            </div>
            <a href="{{ $rotaConsultar }}" class="text-sm font-semibold text-blue-700 hover:underline">Ver todas</a>
        </div>

        @if ($notas->count())
            <div class="w-full overflow-x-auto">
                <table class="w-full whitespace-no-wrap">
                    <thead>
                        <tr class="text-xs font-semibold tracking-wide text-left text-gray-500 uppercase border-b bg-gray-50">
                            <th class="px-5 py-3">{{ $ehMei ? 'Serviço' : 'Nº NFS-e' }}</th>
                            <th class="px-5 py-3">Tomador</th>
                            <th class="px-5 py-3">{{ $ehMei ? 'Emissão' : 'Data' }}</th>
                            <th class="px-5 py-3 text-right">Valor</th>
                            <th class="px-5 py-3">Situação</th>
                            <th class="px-5 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y text-sm text-gray-700">
                        @foreach ($notas as $nota)
                            @php
                                if ($ehMei) {
                                    $cliente = !is_null($nota->tomador_id) ? $nota->tomador : $nota->empresa_cliente;
                                    $data = $nota->data_emissao ? \Carbon\Carbon::parse($nota->data_emissao) : $nota->created_at;
                                    $valor = $nota->valor_servico;
                                    $cancelada = false;
                                } else {
                                    $cliente = $nota->tomador;
                                    $data = $nota->created_at;
                                    $valor = $nota->valor;
                                    $cancelada = (string) $nota->cancelada !== '0';
                                }
                            @endphp
                            <tr class="{{ $cancelada ? 'bg-red-50' : '' }}">
                                <td class="px-5 py-3 font-semibold text-gray-800">
                                    @if ($ehMei)
                                        #{{ str_pad($nota->id, 5, '0', STR_PAD_LEFT) }}
                                        <span class="block text-xs font-normal text-gray-400 font-mono" title="{{ $nota->chave_nfse }}">{{ Str::limit($nota->chave_nfse, 18, '...') }}</span>
                                    @else
                                        {{ $nota->num_nfse ?: '—' }}
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <span class="font-semibold" title="{{ optional($cliente)->razao_social }}">{{ Str::limit(optional($cliente)->razao_social ?? '—', 32, '...') }}</span>
                                    <span class="block text-xs text-gray-500">{{ !empty(optional($cliente)->cpf_cnpj) ? $cliente->cpf_cnpj_fmt : '—' }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    {{ optional($data)->format('d/m/Y') }}
                                    @unless ($ehMei)
                                        <span class="block text-xs text-gray-500">{{ optional($data)->format('H:i') }}</span>
                                    @endunless
                                </td>
                                <td class="px-5 py-3 text-right font-semibold {{ $cancelada ? 'text-gray-400 line-through' : 'text-gray-800' }}">
                                    R$ {{ number_format((float) $valor, 2, ',', '.') }}
                                </td>
                                <td class="px-5 py-3">
                                    @if ($cancelada)
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-red-500"></span>Cancelada
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                                            <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Emitida
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    @if ($ehMei)
                                        <a href="{{ route('servicos-mei.show', $nota->id) }}"
                                           class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50">Visualizar</a>
                                        <a href="{{ route('servicos-mei.danfe', $nota->id) }}" target="_blank" rel="noopener"
                                           class="inline-flex items-center px-3 py-1 rounded-md bg-green-600 text-xs font-semibold text-white hover:bg-green-700">DANFSe</a>
                                        <a href="{{ route('servicos-mei.duplicar', $nota->id) }}"
                                           class="inline-flex items-center px-3 py-1 rounded-md bg-blue-600 text-xs font-semibold text-white hover:bg-blue-700">Duplicar</a>
                                    @else
                                        <a href="{{ route('notas.show', $nota->id) }}"
                                           class="inline-flex items-center px-3 py-1 rounded-md border border-gray-300 text-xs font-semibold text-gray-700 hover:bg-gray-50">Visualizar</a>
                                        <a href="{{ route('nfse.danfse.pdf', $nota->id) }}" target="_blank" rel="noopener"
                                           class="inline-flex items-center px-3 py-1 rounded-md bg-green-600 text-xs font-semibold text-white hover:bg-green-700">PDF</a>
                                        <a href="{{ route('notas.visualizar-xml', $nota->id) }}"
                                           class="inline-flex items-center px-3 py-1 rounded-md bg-teal-600 text-xs font-semibold text-white hover:bg-teal-700">XML</a>
                                        @if (!empty($nota->dados_emissao))
                                            <a href="{{ route('notas.duplicar', base64_encode($nota->id)) }}"
                                               class="inline-flex items-center px-3 py-1 rounded-md bg-blue-600 text-xs font-semibold text-white hover:bg-blue-700">Duplicar</a>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5">
                {!! $notas->links('pagination') !!}
            </div>
        @else
            <div class="flex flex-col items-center justify-center px-4 py-16 text-center">
                <div class="p-4 mb-4 rounded-full bg-gray-100 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">{!! $iconeNota !!}</svg>
                </div>
                <p class="text-base font-semibold text-gray-700">Nenhuma nota emitida ainda</p>
                <p class="mt-1 text-sm text-gray-500">
                    @if ($ehMei && (int) $resumo->pendentes > 0)
                        Você tem {{ (int) $resumo->pendentes }} {{ (int) $resumo->pendentes == 1 ? 'serviço pendente' : 'serviços pendentes' }} de emissão.
                    @else
                        Emita a primeira NFS-e desta empresa.
                    @endif
                </p>
                <a href="{{ ($ehMei && (int) $resumo->pendentes > 0) ? route('servicos-mei.index', ['situacao' => 'pendentes']) : $rotaEmitir }}"
                   class="mt-4 inline-flex items-center px-5 py-2 rounded-lg bg-blue-600 text-white text-sm font-semibold hover:bg-blue-700">
                    {{ ($ehMei && (int) $resumo->pendentes > 0) ? 'Ver serviços pendentes' : ($ehMei ? 'Cadastrar serviço' : 'Emitir NFS-e') }}
                </a>
            </div>
        @endif
    </div>
</div>
</x-area-empresa-layout>

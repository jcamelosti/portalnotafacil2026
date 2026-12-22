<x-area-cliente-layout title="Renovação de Licença de Uso">
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            {{ __('Renovação de Licença de Uso') }}
        </h2>
    </x-slot>

    @php
        // Destaque: plano com maior economia (normalmente o anual)
        $idDestaque = optional($variacaoPlanos->sortByDesc('economia')->first(fn ($v) => $v->economia > 0.005))->id;
        $totalPlanos = $variacaoPlanos->count();
        $gridCols = $totalPlanos >= 4 ? 'lg:grid-cols-4' : ($totalPlanos == 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-2');

        // Base = variação de menor vigência (mesma regra do controller)
        $variacaoBase = $variacaoPlanos->first();
        $mensalBase = max(0.01, $variacaoBase->valor / max(1, (int) round($variacaoBase->fator_vigencia / 30)));

        // Recursos do plano (cadastro admin grava separados por ";")
        $recursos = collect(explode(';', (string) $plano->plano_detalhes))->map(fn ($r) => trim($r))->filter()->values();

        // Textos por vigência: [selo, "por ...", "no ..."]
        $textosVigencia = [
            30  => ['Flexibilidade total', 'por mês, cobrado mensalmente', 'no mês'],
            90  => ['Economia trimestral', 'por trimestre', 'no trimestre'],
            180 => ['Bom custo-benefício', 'por semestre', 'no semestre'],
            365 => ['Economia máxima', 'por ano', 'no ano'],
        ];
    @endphp

    <div class="py-10 mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

        {{-- Cabeçalho --}}
        <div class="bg-white overflow-hidden shadow-xl rounded-lg">
            <div class="px-6 py-5 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <h1 class="text-lg font-semibold text-gray-800">Renovação de Licença de Uso</h1>
                    <p class="mt-1 text-sm text-gray-500">Escolha o período ideal e renove em poucos cliques.</p>
                </div>

                <div class="flex items-center gap-3 bg-gray-50 rounded-lg px-4 py-3">
                    <div class="w-10 h-10 flex-shrink-0 rounded-full bg-blue-600 flex items-center justify-center text-white font-bold">
                        {{ mb_strtoupper(mb_substr($empresa->razao_social, 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-gray-800 truncate">{{ $empresa->razao_social }}</div>
                        @if(!empty($empresa->cpf_cnpj))
                            <div class="text-xs text-gray-500">CPF/CNPJ {{ $empresa->cpf_cnpj_fmt ?? $empresa->cpf_cnpj }}</div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        @include('components.mensagens')

        {{-- Título do plano --}}
        <div class="text-center mt-12 mb-10">
            <span class="inline-block px-3 py-1 text-xs font-semibold uppercase tracking-wide text-blue-700 bg-blue-100 rounded-full">
                Seu plano
            </span>
            <h2 class="mt-3 font-bold text-3xl text-gray-800">{{ $plano->plano_nome }}</h2>
            <p class="mt-2 text-sm text-gray-500">Quanto maior o período, maior a economia em relação ao plano mensal.</p>
        </div>

        {{-- Cards dos planos --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 {{ $gridCols }} gap-6 items-stretch">
            @foreach($variacaoPlanos as $vPlano)
                @php
                    $destaque = $vPlano->id === $idDestaque;
                    $ehBase = $vPlano->id === $variacaoBase->id;
                    $meses = max(1, (int) round($vPlano->fator_vigencia / 30));
                    $porMes = $vPlano->valor / $meses;
                    $economia = (float) ($vPlano->economia ?? 0);

                    [$selo, $porPeriodo, $noPeriodo] = $textosVigencia[(int) $vPlano->fator_vigencia]
                        ?? ['Licença de ' . $meses . ' ' . ($meses > 1 ? 'meses' : 'mês'), 'por ' . $vPlano->fator_vigencia . ' dias', 'no período'];
                    if ($destaque) {
                        $selo = 'Mais Escolhido • Melhor Economia';
                    }

                    // Meses grátis = quantos mensais a economia cobre
                    $razaoGratis = $economia / $mensalBase;
                    $mesesGratis = (int) floor($razaoGratis + 0.0001);
                    $textoGratis = $mesesGratis >= 1
                        ? (($razaoGratis - $mesesGratis > 0.01 ? 'mais de ' : '') . $mesesGratis . ' ' . ($mesesGratis > 1 ? 'meses grátis' : 'mês grátis'))
                        : null;
                @endphp

                <div class="pl-card {{ $destaque ? 'pl-card--destaque' : '' }}">
                    <div>
                        <span class="pl-selo {{ $destaque ? 'pl-selo--destaque' : '' }}">{{ $selo }}</span>
                    </div>

                    <div class="pl-nome">Plano {{ mb_strtolower($vPlano->descricao) }}</div>

                    <div class="pl-preco">R$ {{ number_format($vPlano->valor, 2, ',', '.') }}</div>

                    <p class="pl-periodo">
                        {{ $porPeriodo }}@if($meses > 1) • equivale a R$ {{ number_format($porMes, 2, ',', '.') }}/mês @endif
                    </p>

                    @if($economia > 0.005)
                        <div class="pl-pilula pl-pilula--economia">
                            Economize R$ {{ number_format($economia, 2, ',', '.') }} {{ $noPeriodo }}
                            @if($textoGratis) ({{ $textoGratis }}) @endif
                        </div>
                    @elseif($ehBase)
                        <div class="pl-pilula pl-pilula--neutra">Sem compromisso de longo prazo</div>
                    @endif

                    <ul class="pl-recursos">
                        @if($ehBase)
                            @foreach($recursos as $recurso)
                                <li>{{ $recurso }}</li>
                            @endforeach
                        @else
                            <li>Todos os recursos do plano {{ mb_strtolower($variacaoBase->descricao) }}</li>
                            <li>Licença válida por {{ $meses }} meses</li>
                            <li>Pagamento único no período</li>
                        @endif
                    </ul>

                    <div class="pl-rodape">
                        <a href="{{ route('licenca.gerar-fatura', base64_encode($vPlano->id)) }}"
                           class="pl-btn {{ $destaque ? 'pl-btn--destaque' : '' }}">
                            Renovar Plano {{ $vPlano->descricao }}
                        </a>
                        <!--p class="pl-requisito">Requer Certificado Digital A1</p-->
                    </div>
                </div>
            @endforeach
        </div>

        <p class="mt-10 text-center text-xs text-gray-500">
            Ao clicar em renovar, será gerada a fatura do período escolhido para pagamento.
        </p>
    </div>

    <style>
        .pl-card {
            position: relative; display: flex; flex-direction: column;
            background: #fff; border: 1px solid #dbe4f0; border-radius: 1.25rem;
            padding: 1.5rem 1.25rem 1.25rem;
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .pl-card:hover { transform: translateY(-4px); box-shadow: 0 18px 40px -12px rgba(15, 40, 90, .18); }
        .pl-card--destaque {
            border: 2px solid #2563eb;
            background: linear-gradient(180deg, #f3f7ff 0%, #ffffff 45%);
            box-shadow: 0 20px 45px -15px rgba(37, 99, 235, .35);
        }
        .pl-card--destaque:hover { box-shadow: 0 24px 50px -12px rgba(37, 99, 235, .45); }

        .pl-selo {
            display: inline-block; padding: .3rem .7rem; border-radius: 9999px;
            font-size: .72rem; font-weight: 700; color: #1e40af; background: #e8f0fe;
        }
        .pl-selo--destaque { color: #fff; background: linear-gradient(90deg, #2563eb 0%, #06b6d4 100%); }

        .pl-nome { margin-top: 1rem; font-size: .95rem; font-weight: 500; color: #64748b; }
        .pl-preco { margin-top: .15rem; font-size: 2.25rem; line-height: 1.15; font-weight: 800; color: #0f1b33; letter-spacing: -.01em; }
        .pl-periodo { margin-top: .35rem; font-size: .85rem; line-height: 1.6; color: #64748b; }

        .pl-pilula {
            margin-top: .75rem; padding: .45rem .65rem; border-radius: .5rem;
            font-size: .78rem; font-weight: 700; line-height: 1.5;
        }
        .pl-pilula--economia { color: #15803d; background: #dcfce7; }
        .pl-pilula--neutra { color: #475569; background: #f1f5f9; }

        .pl-recursos { margin-top: 1.25rem; list-style: none; padding: 0; }
        .pl-recursos li {
            position: relative; padding-left: 1.6rem; margin-bottom: .6rem;
            font-size: .9rem; line-height: 1.6; color: #334155;
        }
        .pl-recursos li::before {
            content: "✓"; position: absolute; left: 0; top: .2rem;
            width: 1.05rem; height: 1.05rem; border-radius: 9999px;
            background: #dcfce7; color: #16a34a;
            font-size: .65rem; font-weight: 800; line-height: 1.05rem; text-align: center;
        }

        .pl-rodape { margin-top: auto; padding-top: 1.5rem; text-align: center; }
        .pl-btn {
            display: block; width: 100%; padding: .8rem 1rem; border-radius: 9999px;
            font-size: .92rem; font-weight: 700; text-align: center;
            color: #1e40af; border: 1.5px solid #1e40af; background: #fff;
            transition: background-color .15s ease, filter .15s ease, transform .15s ease;
        }
        .pl-btn:hover { background: #eff6ff; }
        .pl-btn--destaque {
            color: #fff; border: 0;
            background: linear-gradient(90deg, #2563eb 0%, #0ea5e9 100%);
            box-shadow: 0 10px 22px -8px rgba(37, 99, 235, .6);
        }
        .pl-btn--destaque:hover { background: linear-gradient(90deg, #2563eb 0%, #0ea5e9 100%); filter: brightness(1.07); transform: translateY(-1px); }
        .pl-requisito { margin-top: .6rem; font-size: .72rem; color: #64748b; }
    </style>

    @section('jquery')
    @endsection
</x-area-cliente-layout>

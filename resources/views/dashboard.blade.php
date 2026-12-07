<x-app-layout title="Dashboard">

    {{--
        Observação: o projeto usa Tailwind 1.x pré-compilado (public/css/app.css).
        Classes do Tailwind 2/3 (ex.: bg-blue-500/10, shrink-0, blur-3xl) não existem aqui.
    --}}
    <div class="w-full min-h-screen px-4 py-6 bg-gray-50 sm:px-6 lg:px-8">
        <div class="w-full mx-auto" style="max-width: 72rem;">

            {{-- CABEÇALHO --}}
            <div class="flex flex-col justify-between gap-4 mb-6 sm:flex-row sm:items-center">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-blue-600 uppercase">
                        Painel do cliente
                    </p>
                    <h1 class="mt-1 text-2xl font-bold text-gray-800 sm:text-3xl">
                        Área do Cliente
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Gerencie suas empresas, licenças e serviços em um só lugar.
                    </p>
                </div>

                <a href="{{ route('empresas.adicionar') }}"
                   class="inline-flex items-center justify-center px-5 py-3 text-sm font-semibold text-white transition duration-150 bg-blue-600 rounded-lg shadow-sm hover:bg-blue-700">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Adicionar empresa
                </a>
            </div>

            {{-- MENSAGENS DO SISTEMA --}}
            @include('components.mensagens')

            {{-- ALERTAS DE LICENÇA (somente quando exigem ação) --}}
            @if($empresas->count() == 1)
                @if(!$temLicencaValida)
                    <div class="flex flex-col gap-4 p-4 mb-6 border border-red-200 rounded-xl bg-red-50 sm:flex-row sm:items-center sm:p-5">
                        <div class="flex items-center justify-center flex-shrink-0 w-10 h-10 text-red-600 bg-red-100 rounded-lg">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                            </svg>
                        </div>

                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-red-800">Licença inativa</p>
                            <p class="text-sm text-red-700">
                                Para continuar emitindo suas Notas Fiscais de Serviços, renove sua licença.
                            </p>
                        </div>

                        <a href="{{ route('licenca.renovacao', ['id' => $empresa->id]) }}"
                           class="inline-flex items-center justify-center flex-shrink-0 px-5 py-2 text-sm font-semibold text-white transition duration-150 bg-red-600 rounded-lg hover:bg-red-700">
                            Renovar licença
                        </a>
                    </div>
                @endif
            @elseif($qtdEmpresasLicencaVencida > 0)
                <div class="flex flex-col gap-4 p-4 mb-6 border rounded-xl sm:flex-row sm:items-center sm:p-5"
                     style="background-color: #fffbeb; border-color: #fde68a;">
                    <div class="flex items-center justify-center flex-shrink-0 w-10 h-10 rounded-lg"
                         style="background-color: #fef3c7; color: #b45309;">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 9v3.75m9-1.5a9 9 0 11-18 0 9 9 0 0118 0zm-9 4.5h.008v.008H12v-.008z"/>
                        </svg>
                    </div>

                    <div class="flex-1 min-w-0">
                        <p class="font-semibold" style="color: #92400e;">Há empresas com licenças vencidas</p>
                        <p class="text-sm" style="color: #b45309;">
                            Verifique as empresas que estão com suas licenças fora da validade.
                        </p>
                    </div>

                    <a href="{{ route('licenca.index') }}"
                       class="dash-btn-aviso inline-flex items-center justify-center flex-shrink-0 px-5 py-2 text-sm font-semibold text-white transition duration-150 rounded-lg">
                        Conferir licenças
                    </a>
                </div>
            @endif

            {{-- INDICADORES --}}
            <div class="grid grid-cols-1 gap-4 mb-6 sm:grid-cols-2 lg:grid-cols-4">

                {{-- EMPRESAS --}}
                <div class="flex items-center p-5 bg-white border border-gray-200 rounded-xl">
                    <div class="flex items-center justify-center flex-shrink-0 w-12 h-12 mr-4 text-indigo-600 rounded-lg bg-indigo-50">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 21h18M5 21V7l8-4v18m6 0V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm text-gray-500">Empresas cadastradas</p>
                        <p class="text-2xl font-bold text-gray-800">{{ $empresas->count() }}</p>
                    </div>
                </div>

                {{-- LICENÇA ATIVA (empresa única) --}}
                @if($empresas->count() == 1 && $temLicencaValida && $license)
                    <div class="flex items-center p-5 bg-white border border-gray-200 rounded-xl">
                        <div class="flex items-center justify-center flex-shrink-0 w-12 h-12 mr-4 text-green-600 rounded-lg bg-green-50">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 12l2 2 4-4m6 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm text-gray-500">Licença ativa até</p>
                            <p class="text-2xl font-bold text-gray-800">{{ $license->validate_pt_br }}</p>
                        </div>
                    </div>
                @endif

                {{-- CRÉDITO EM CONTA --}}
                @if(auth()->user()->can_insert_credit == 1)
                    <div class="flex items-center p-5 bg-white border border-gray-200 rounded-xl">
                        <div class="flex items-center justify-center flex-shrink-0 w-12 h-12 mr-4 text-teal-600 rounded-lg bg-teal-50">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 2v8m0 0v2m8-6a8 8 0 11-16 0 8 8 0 0116 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm text-gray-500">Crédito em conta</p>
                            <p class="text-2xl font-bold text-gray-800">
                                R$ {{ number_format(optional($credito)->credito ?? 0, 2, ',', '.') }}
                            </p>
                        </div>
                    </div>
                @endif

                {{-- SOLICITAÇÕES DE ACESSO PENDENTES --}}
                @if($quantCompartilhamentosSolicitados > 0)
                    <a href="{{ route('empresas.list-solicitar-acesso-empresa') }}"
                       class="flex items-center p-5 transition duration-150 bg-white border border-gray-200 rounded-xl hover:border-orange-300">
                        <div class="flex items-center justify-center flex-shrink-0 w-12 h-12 mr-4 text-orange-600 rounded-lg bg-orange-50">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M17 20h5v-2a3 3 0 00-5.196-2.045M17 20H7m10 0v-2c0-.728-.195-1.411-.536-2M7 20H2v-2a3 3 0 015.196-2.045M7 20v-2c0-.728.195-1.411.536-2m0 0a5.002 5.002 0 019.928 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm text-gray-500">Solicitações de acesso</p>
                            <p class="text-2xl font-bold text-gray-800">{{ $quantCompartilhamentosSolicitados }}</p>
                            <p class="text-xs font-semibold text-orange-600">Ver solicitações &rarr;</p>
                        </div>
                    </a>
                @endif
            </div>

            {{-- PROMOÇÃO: RENOVAÇÃO DE CERTIFICADO DIGITAL --}}
            @if($certificadoRenovacao)
                <div class="mb-6 overflow-hidden text-white shadow-md rounded-xl bg-gradient-to-r from-teal-700 to-blue-800">
                    <div class="flex flex-col gap-6 p-6 lg:flex-row lg:items-center sm:p-8">

                        {{-- Texto --}}
                        <div class="flex-1 min-w-0">
                            <span class="inline-flex items-center px-3 py-1 text-xs font-semibold tracking-wide text-teal-100 uppercase rounded-full"
                                  style="background-color: rgba(255, 255, 255, .12);">
                                Renovação de Certificado Digital
                            </span>

                            <h2 class="mt-3 text-2xl font-bold leading-tight">
                                Renove seu certificado e
                                <span class="text-teal-300">ganhe 1 ano de licença grátis</span>
                            </h2>

                            <p class="mt-2 text-sm text-teal-100">
                                Renove com a gente e receba 12 meses de licença do Portal Nota Fácil,
                                sem parar de emitir suas notas.
                            </p>

                            <div class="inline-flex items-center px-3 py-2 mt-4 text-white text-sm font-semibold rounded-lg"
                                 style="background-color: rgba(255, 255, 255, .12);">
                                <svg class="flex-shrink-0 w-5 h-5 mr-2 text-teal-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                @if($diasVencimentoCertificado < 0)
                                    Seu certificado venceu em {{ \Carbon\Carbon::parse($certificadoRenovacao->data_validade)->format('d/m/Y') }}
                                @elseif($diasVencimentoCertificado == 0)
                                    Seu certificado vence hoje
                                @else
                                    Seu certificado vence em {{ $diasVencimentoCertificado }} {{ $diasVencimentoCertificado == 1 ? 'dia' : 'dias' }}
                                @endif
                            </div>

                            <div class="mt-2">
                                <a href="{{ route('empresas-certificados.vencimentos') }}"
                                   class="inline-flex items-center text-sm font-semibold text-teal-100 underline hover:text-white">
                                    Ver vencimentos dos certificados
                                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </a>
                            </div>

                            <ul class="flex flex-wrap mt-4 text-sm text-teal-100">
                                <li class="mb-1 mr-5">&#10003; Renovação 100% online</li>
                                <li class="mb-1 mr-5">&#10003; Por videoconferência</li>
                                <li class="mb-1">&#10003; Bônus liberado após a emissão</li>
                            </ul>
                        </div>

                        {{-- Oferta --}}
                        <div class="flex-shrink-0 w-full p-5 text-center text-gray-800 bg-white rounded-xl lg:w-80">
                            <p class="text-xs font-semibold tracking-wide text-gray-500 uppercase">
                                Certificado A1 CNPJ
                            </p>

                            <p class="mt-1 text-4xl font-bold text-gray-800">
                                <span class="text-xl text-teal-600">R$</span> 149<span class="text-xl">,90</span>
                            </p>

                            <span class="inline-block px-3 py-1 mt-2 text-xs font-semibold text-green-700 rounded-full bg-green-50">
                                + 12 meses de licença grátis
                            </span>

                            <a href="https://wa.me/{{ config('suporte.whatsapp') }}?text=Ol%C3%A1%21%20Quero%20renovar%20meu%20Certificado%20Digital%20por%20R%24%20149%2C90%20e%20ganhar%201%20ano%20de%20licen%C3%A7a."
                               target="_blank"
                               rel="noopener noreferrer"
                               class="flex items-center justify-center w-full px-5 py-3 mt-4 text-sm font-semibold text-white transition duration-150 bg-teal-600 rounded-lg hover:bg-teal-700">
                                <svg class="w-5 h-5 mr-2" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M20.52 3.48A11.8 11.8 0 0012.12 0C5.58 0 .25 5.33.25 11.87c0 2.09.55 4.13 1.59 5.94L.15 24l6.34-1.66a11.88 11.88 0 005.63 1.43h.01c6.54 0 11.87-5.33 11.87-11.87a11.8 11.8 0 00-3.48-8.42z"/>
                                </svg>
                                Renovar pelo WhatsApp
                            </a>
                        </div>

                    </div>
                </div>
            @endif

            {{-- SUPORTE --}}
            <div class="flex flex-col gap-4 p-5 bg-white border border-gray-200 rounded-xl sm:flex-row sm:items-center">
                <div class="flex items-center justify-center flex-shrink-0 w-12 h-12 text-green-600 rounded-lg bg-green-50">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M18 10a6 6 0 00-12 0v4a2 2 0 002 2h1v-5H8a4 4 0 018 0h-1v5h1a2 2 0 002-2v-4zM18 16v1a3 3 0 01-3 3h-3"/>
                    </svg>
                </div>

                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-gray-800">Precisa de ajuda?</p>
                    <p class="text-sm text-gray-500">
                        Suporte técnico de segunda a sexta, das 08h às 17h
                        @if(config('suporte.telefone_exibicao'))
                            &middot; <span class="font-semibold text-gray-700">{{ config('suporte.telefone_exibicao') }}</span>
                        @endif
                    </p>
                </div>

                <a href="https://wa.me/{{ config('suporte.whatsapp') }}?text=Ol%C3%A1%2C%20preciso%20de%20suporte%20t%C3%A9cnico"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="inline-flex items-center justify-center flex-shrink-0 px-5 py-2 text-sm font-semibold text-green-700 transition duration-150 border border-green-600 rounded-lg hover:bg-green-50">
                    Falar com o suporte
                </a>
            </div>

            <p class="mt-8 text-xs text-center text-gray-400">
                Área do Cliente &middot; Gestão de Notas Fiscais de Serviços
            </p>

            {{-- Espaço para o botão flutuante não cobrir o conteúdo final --}}
            <div style="height: 5rem;" aria-hidden="true"></div>

        </div>
    </div>

    {{-- BOTÃO FLUTUANTE DE SUPORTE (WHATSAPP) --}}
    <style>
        /* Tailwind 1.x compilado não possui hover:bg-orange/yellow */
        .dash-btn-aviso { background-color: #d97706; }
        .dash-btn-aviso:hover, .dash-btn-aviso:focus { background-color: #b45309; }

        .suporte-fab {
            position: fixed;
            right: 1.5rem;
            bottom: 1.5rem;
            z-index: 5; /* abaixo do overlay do menu mobile (z-10) e dos modais */
            display: inline-flex;
            align-items: center;
            gap: .625rem;
            padding: .875rem;
            border-radius: 9999px;
            background-color: #16a34a;
            color: #ffffff;
            font-weight: 800;
            font-size: .95rem;
            box-shadow: 0 10px 25px -5px rgba(22, 163, 74, .45), 0 8px 10px -6px rgba(0, 0, 0, .15);
            transition: transform .2s ease, background-color .2s ease, box-shadow .2s ease;
        }
        .suporte-fab:hover,
        .suporte-fab:focus {
            background-color: #15803d;
            transform: translateY(-3px);
            box-shadow: 0 14px 30px -5px rgba(22, 163, 74, .55), 0 8px 10px -6px rgba(0, 0, 0, .2);
            outline: none;
        }
        .suporte-fab:focus-visible {
            box-shadow: 0 0 0 4px rgba(22, 163, 74, .35);
        }
        .suporte-fab__icone {
            position: relative;
            display: flex;
            width: 2rem;
            height: 2rem;
            align-items: center;
            justify-content: center;
        }
        .suporte-fab__icone::before {
            content: "";
            position: absolute;
            inset: -.6rem;
            border-radius: 9999px;
            background-color: rgba(255, 255, 255, .35);
            animation: suporte-fab-pulso 2s cubic-bezier(0, 0, .2, 1) infinite;
        }
        .suporte-fab__texto {
            display: none;
            padding-right: .5rem;
            line-height: 1.1;
        }
        .suporte-fab__texto small {
            display: block;
            font-size: .7rem;
            font-weight: 600;
            opacity: .9;
        }
        @media (min-width: 640px) {
            .suporte-fab { padding: .75rem 1.25rem .75rem .875rem; }
            .suporte-fab__texto { display: block; }
        }
        @media (prefers-reduced-motion: reduce) {
            .suporte-fab, .suporte-fab:hover { transition: none; transform: none; }
            .suporte-fab__icone::before { animation: none; }
        }
        @keyframes suporte-fab-pulso {
            0%   { transform: scale(.6); opacity: .9; }
            80%, 100% { transform: scale(1.4); opacity: 0; }
        }
    </style>

    <a href="https://wa.me/{{ config('suporte.whatsapp') }}?text=Ol%C3%A1%2C%20preciso%20de%20suporte%20t%C3%A9cnico"
       target="_blank"
       rel="noopener noreferrer"
       class="suporte-fab"
       aria-label="Falar com o suporte técnico pelo WhatsApp"
       title="Suporte técnico · Seg a Sex, 08h às 17h">

        <span class="suporte-fab__icone">
            <svg style="position: relative; width: 1.75rem; height: 1.75rem;" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20.52 3.48A11.8 11.8 0 0012.12 0C5.58 0 .25 5.33.25 11.87c0 2.09.55 4.13 1.59 5.94L.15 24l6.34-1.66a11.88 11.88 0 005.63 1.43h.01c6.54 0 11.87-5.33 11.87-11.87a11.8 11.8 0 00-3.48-8.42zM12.13 21.75a9.9 9.9 0 01-5.04-1.38l-.36-.21-3.76.98 1-3.66-.24-.38a9.84 9.84 0 01-1.51-5.23c0-5.45 4.44-9.89 9.9-9.89a9.82 9.82 0 016.99 2.9 9.82 9.82 0 012.89 6.99c0 5.45-4.44 9.88-9.87 9.88z"/>
            </svg>
        </span>

        <span class="suporte-fab__texto">
            Suporte
            <small>Fale pelo WhatsApp</small>
        </span>
    </a>
</x-app-layout>

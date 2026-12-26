<x-area-cliente-layout title="Edição de certificado">
@php
    $empresaCert = $certificado->empresa;
    $nome = optional($empresaCert)->razao_social ?: $certificado->razao_social;
    $dias = $certificado->data_validade ? \Carbon\Carbon::today()->diffInDays($certificado->data_validade, false) : null;
    $vencido = !is_null($dias) && $dias < 0;
    $vencendo = !is_null($dias) && $dias >= 0 && $dias <= 30;
@endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <a href="{{ route('empresas-certificados.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                Voltar para certificados
            </a>
            <div class="flex flex-wrap items-center mt-2">
                <h1 class="text-2xl font-bold text-gray-800 mr-3">{{ $nome }}</h1>
                @if ($vencido)
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">
                        <span class="w-2 h-2 mr-1 rounded-full bg-red-500"></span>Vencido
                    </span>
                @elseif ($vencendo)
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">
                        <span class="w-2 h-2 mr-1 rounded-full bg-orange-500"></span>Vence em breve
                    </span>
                @elseif (!is_null($dias))
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                        <span class="w-2 h-2 mr-1 rounded-full bg-green-500"></span>Válido
                    </span>
                @endif
            </div>
            <p class="mt-1 text-sm text-gray-500">
                #{{ $certificado->id }}
                @if ($empresaCert)
                    · {{ $empresaCert->cpf_cnpj_fmt }}
                @endif
                @if ($certificado->data_validade)
                    · {{ $vencido ? 'venceu em' : 'válido até' }} {{ $certificado->data_validade->format('d/m/Y') }}
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center">
            <a href="{{ route('empresas-certificados.vencimentos') }}"
               class="inline-flex items-center px-4 py-2 mb-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
                Vencimentos
            </a>
        </div>
    </div>

    {{-- Alerta de validade --}}
    @if ($vencido || $vencendo)
        <div class="p-4 {{ $vencido ? 'bg-red-50 border-red-500' : 'bg-yellow-50 border-yellow-500' }} border-l-4 rounded-lg shadow-xs" role="alert">
            <div class="flex items-start">
                <svg class="flex-shrink-0 w-5 h-5 mt-1 mr-3 {{ $vencido ? 'text-red-600' : 'text-yellow-600' }}" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                <div>
                    <p class="font-semibold {{ $vencido ? 'text-red-800' : 'text-yellow-900' }}">
                        @if ($vencido)
                            Este certificado está vencido: a empresa não consegue emitir notas fiscais.
                        @elseif ($dias == 0)
                            Este certificado vence hoje.
                        @else
                            Este certificado vence em {{ $dias }} {{ $dias == 1 ? 'dia' : 'dias' }}.
                        @endif
                    </p>
                    <p class="mt-1 text-sm {{ $vencido ? 'text-red-700' : 'text-yellow-800' }}">Envie abaixo o arquivo do certificado renovado com a senha dele.</p>
                </div>
            </div>
        </div>
    @endif

    {!! Form::model($certificado, [
        'route' => ['empresas-certificados.update', $certificado->id],
        'method' => 'post',
        'enctype' => 'multipart/form-data',
        'class' => 'w-full',
    ]) !!}
        @method('PUT')
        @include('certificados._form')
    {!! Form::close() !!}
</div>
</x-area-cliente-layout>

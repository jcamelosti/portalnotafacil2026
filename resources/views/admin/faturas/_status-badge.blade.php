{{--
    Selo de status da fatura.
    Uso: @include('admin.faturas._status-badge', ['statusId' => $id, 'nome' => $nome])
    Classes literais (Tailwind 1.x pré-compilado em public/css/app.css).
--}}
@php
    $estilosStatus = [
        1 => ['badge' => 'bg-yellow-100 text-yellow-800', 'dot' => 'bg-yellow-400'], // Aguardando Pagamento
        2 => ['badge' => 'bg-blue-100 text-blue-700',     'dot' => 'bg-blue-500'],    // Em Análise
        3 => ['badge' => 'bg-green-100 text-green-700',   'dot' => 'bg-green-500'],   // Paga
        4 => ['badge' => 'bg-teal-100 text-teal-700',     'dot' => 'bg-teal-500'],    // Disponível
        5 => ['badge' => 'bg-orange-100 text-orange-700', 'dot' => 'bg-orange-500'],  // Em Disputa
        6 => ['badge' => 'bg-purple-100 text-purple-700', 'dot' => 'bg-purple-500'],  // Devolvida
        7 => ['badge' => 'bg-red-100 text-red-700',       'dot' => 'bg-red-500'],     // Cancelada
    ];
    $estiloStatus = $estilosStatus[(int) ($statusId ?? 0)] ?? ['badge' => 'bg-gray-200 text-gray-700', 'dot' => 'bg-gray-500'];
@endphp
<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold whitespace-no-wrap {{ $estiloStatus['badge'] }}">
    <span class="w-2 h-2 rounded-full mr-1 {{ $estiloStatus['dot'] }}"></span>
    {{ trim((string) ($nome ?? '—')) }}
</span>

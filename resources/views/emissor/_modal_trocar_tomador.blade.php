{{--
    Modal "Trocar tomador" das telas de emissão e duplicação.
    Fica FORA do Form1 (form aninhado é HTML inválido). É aberto pelo botão do _form
    via evento window 'abrir-troca-tomador'.
    POST em tomadores.selecionar-tomador: grava o tomador na sessão e recarrega a tela
    (emissão) ou a mesma duplicação com ?tomador_id= (quando $duplicarId é informado).
    Parâmetros: $duplicarId (opcional) — id da nota em base64, como na rota notas.duplicar.
--}}
@php $duplicarId = $duplicarId ?? null; @endphp
<div x-data="{ aberto: false, enviando: false }"
     x-on:abrir-troca-tomador.window="aberto = true; $nextTick(() => { const ts = document.getElementById('tomador_troca').tomselect; if (ts) ts.focus(); })"
     x-on:keydown.escape.window="if (!enviando) aberto = false"
     x-show="aberto" style="display: none;"
     class="fixed inset-0 z-30 flex items-center justify-center px-4 bg-black bg-opacity-50">

    <div class="w-full max-w-lg bg-white rounded-lg shadow-xl" x-on:click.away="if (!enviando) aberto = false">
        {!! Form::open(['route' => 'tomadores.selecionar-tomador', 'method' => 'POST', 'x-on:submit' => 'enviando = true']) !!}
            @if ($duplicarId)
                <input type="hidden" name="duplicar" value="{{ $duplicarId }}">
            @endif

            <div class="flex items-center justify-between px-5 py-4 border-b">
                <h2 class="text-lg font-semibold text-gray-800">Trocar tomador</h2>
                <button type="button" x-on:click="aberto = false" :disabled="enviando"
                        class="p-1 rounded-md text-gray-500 hover:bg-gray-100" aria-label="Fechar">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>

            <div class="px-5 py-5">
                <label class="block text-sm" for="tomador_troca">
                    <span class="font-medium text-gray-700">Novo tomador <span class="text-red-600">*</span></span>
                </label>
                <select id="tomador_troca" name="tomador_id" required placeholder="Digite o CNPJ/CPF ou a razão social" class="mt-1 w-full text-sm"></select>
                <p class="mt-2 text-xs text-gray-500">Digite ao menos uma letra ou número para buscar.</p>

                <div class="flex mt-4 p-3 rounded-lg bg-yellow-50 border-l-4 border-yellow-500 text-xs text-yellow-800">
                    <svg class="flex-shrink-0 w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                    @if ($duplicarId)
                        <span>A tela será recarregada com o novo tomador. Os dados da nota original continuam preenchidos, mas o que você alterou nesta tela será descartado.</span>
                    @else
                        <span>A tela será recarregada com o novo tomador e os dados já preenchidos serão descartados.</span>
                    @endif
                </div>
            </div>

            <div class="flex items-center justify-end px-5 py-4 bg-gray-50 border-t rounded-b-lg">
                <button type="button" x-on:click="aberto = false" :disabled="enviando"
                        class="inline-flex items-center px-4 py-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Cancelar
                </button>
                <button type="submit" :disabled="enviando"
                        class="inline-flex items-center px-4 py-2 rounded-lg bg-blue-600 text-sm font-semibold text-white shadow-md hover:bg-blue-700">
                    <span x-show="!enviando">Trocar tomador</span>
                    <span x-show="enviando" style="display: none;">Carregando...</span>
                </button>
            </div>
        {!! Form::close() !!}
    </div>
</div>

<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
<script>
    // Mesmo TomSelect de tomadores/selecionar_tomador (busca restrita à empresa em tomadores.buscar)
    (function () {
        if (typeof TomSelect === 'undefined' || !document.getElementById('tomador_troca')) return;
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        new TomSelect('#tomador_troca', {
            loadThrottle: 300,
            valueField: 'id',
            labelField: 'razao_social',
            searchField: ['razao_social', 'cpf_cnpj'],
            preload: false,
            dropdownParent: 'body',
            load: function (query, callback) {
                if (!query.length) return callback();
                fetch(`{{ route('tomadores.buscar') }}?q=${encodeURIComponent(query)}`, {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                })
                    .then(response => response.json())
                    .then(json => callback(json))
                    .catch(() => callback());
            },
            render: {
                option: function (item, escape) {
                    return `<div>
                        <div class="font-medium">${escape(item.razao_social)}</div>
                        ${item.cpf_cnpj ? `<div class="text-xs text-gray-500">${escape(item.cpf_cnpj)}</div>` : ''}
                    </div>`;
                },
                item: function (item, escape) {
                    return `<div>${escape(item.razao_social)}${item.cpf_cnpj ? ' - ' + escape(item.cpf_cnpj) : ''}</div>`;
                },
                no_results: function () {
                    return '<div class="no-results">Nenhum tomador encontrado</div>';
                }
            }
        });
    })();
</script>
<style>
    #tomador_troca + .ts-wrapper, .ts-wrapper#tomador_troca-ts-wrapper { margin-top: .25rem; }
    .ts-dropdown { z-index: 40; }
    .ts-wrapper .ts-control { border-radius: .375rem; padding: .6rem .75rem; border-color: #d2d6dc; min-height: 44px; }
    .ts-wrapper.focus .ts-control { border-color: #76a9fa; box-shadow: 0 0 0 3px rgba(118, 169, 250, .45); }
</style>

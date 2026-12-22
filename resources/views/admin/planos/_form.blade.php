{{-- Formulário do plano (admin). Recursos (plano_detalhes): um por linha aqui, gravados separados por ";". --}}
@php
    $modoEdicao = $plano->exists;
    $inp = 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
    $txt = 'block w-full mt-1 text-sm form-textarea focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
    $chk = 'form-checkbox h-4 w-4 text-blue-600';
    $detalhesLinhas = str_replace(';', "\n", (string) $plano->plano_detalhes);
@endphp

@include('components.mensagens')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Dados do plano</h2>
                    <p class="text-xs text-gray-500">Nome e textos apresentados ao cliente</p>
                </div>
            </header>
            <div class="px-5 py-4 space-y-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Nome do plano <span class="text-red-600">*</span></span>
                    {!! Form::text('plano_nome', null, ['maxlength' => '255', 'required', 'class' => $inp, 'placeholder' => 'Ex.: Plano Atual 2026']) !!}
                    @error('plano_nome')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Descrição</span>
                    {!! Form::textarea('plano_descricao', null, ['rows' => 3, 'maxlength' => '5000', 'class' => $txt, 'placeholder' => 'Ex.: Mensal / Trimestral / Semestral / Anual - Pagamento via PIX']) !!}
                    @error('plano_descricao')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Recursos do plano</span>
                    <span class="block text-xs text-gray-500">Um recurso por linha. Exibidos como lista na tela de licença.</span>
                    {!! Form::textarea('plano_detalhes', old('plano_detalhes', $detalhesLinhas), ['rows' => 8, 'maxlength' => '5000', 'class' => $txt, 'placeholder' => "Emissão Ilimitada\nConsulta de Notas\nSuporte por WhatsApp"]) !!}
                    @error('plano_detalhes')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">2</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Funcionalidades e visibilidade</h2>
                    <p class="text-xs text-gray-500">O que as empresas deste plano podem usar</p>
                </div>
            </header>
            <div class="px-5 py-4 space-y-4">
                <label class="flex items-start text-sm">
                    {!! Form::checkbox('emitir_nfse', 1, null, ['class' => $chk . ' mt-1']) !!}
                    <span class="ml-3">
                        <span class="block font-medium text-gray-700">Emitir NFS-e</span>
                        <span class="block text-xs text-gray-500">Permite a emissão de notas fiscais de serviço.</span>
                    </span>
                </label>
                <label class="flex items-start text-sm">
                    {!! Form::checkbox('consulta_dfe', 1, null, ['class' => $chk . ' mt-1']) !!}
                    <span class="ml-3">
                        <span class="block font-medium text-gray-700">Consulta DF-e (notas tomadas)</span>
                        <span class="block text-xs text-gray-500">Libera a consulta de documentos fiscais recebidos em Serviços Tomados.</span>
                    </span>
                </label>
                <label class="flex items-start text-sm">
                    {!! Form::checkbox('exibir_site', 1, null, ['class' => $chk . ' mt-1']) !!}
                    <span class="ml-3">
                        <span class="block font-medium text-gray-700">Exibir no site</span>
                        <span class="block text-xs text-gray-500">Indica que o plano pode ser apresentado publicamente.</span>
                    </span>
                </label>
            </div>
        </section>
    </div>

    <div class="space-y-5">
        @if ($modoEdicao)
            <div class="bg-white rounded-lg shadow-xs px-5 py-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Plano nº</p>
                <p class="mt-1 text-2xl font-bold text-gray-800">{{ $plano->id }}</p>
            </div>
        @endif

        <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
            <button type="submit" :disabled="enviando"
                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                <span x-show="!enviando">{{ $modoEdicao ? 'Salvar alterações' : 'Cadastrar plano' }}</span>
                <span x-show="enviando" style="display: none;">Salvando...</span>
            </button>
            <a href="{{ route('admin.planos.index') }}"
               class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancelar
            </a>
            <p class="mt-4 text-xs text-gray-500 leading-relaxed">
                {{ $modoEdicao ? 'As alterações valem para as próximas renovações; faturas já emitidas não mudam.' : 'Após salvar, cadastre as variações (períodos e valores) do plano.' }}
            </p>
        </section>
    </div>
</div>

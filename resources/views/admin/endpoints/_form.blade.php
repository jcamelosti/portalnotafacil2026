{{--
    Formulário do endpoint (admin). O município só é escolhido no cadastro: na edição fica somente leitura,
    pois trocá-lo equivale a excluir o endpoint da cidade anterior.
    URLs obrigatórias só para provedores com webservice próprio (EndPoint::PROVEDORES_WEBSERVICE).
--}}
@php
    $modoEdicao = $endpoint->exists;
    $inp = 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
    $sel = 'block w-full mt-1 text-sm form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
    $chk = 'form-checkbox h-4 w-4 text-blue-600';
    $placeholder = \App\Models\EndPoint::URL_NAO_UTILIZADA;
    // Não exibe o marcador "https://localhost" como se fosse URL real
    $urlProducao = old('url_endpoint', $endpoint->url_endpoint === $placeholder ? '' : $endpoint->url_endpoint);
    $urlHomologacao = old('url_endpoint2', $endpoint->url_endpoint2 === $placeholder ? '' : $endpoint->url_endpoint2);
    $provedorAtual = old('provedor', $endpoint->provedor ?: 'outros');
    // Estado inicial renderizado no servidor (o Alpine assume ao carregar)
    $exigeUrl = in_array($provedorAtual, \App\Models\EndPoint::PROVEDORES_WEBSERVICE, true);
    // Checkbox desmarcado não é enviado: havendo old input, ele prevalece sobre o model
    $ativo = count(old()) ? (string) old('status') === '1' : (int) $endpoint->status === 1;
@endphp

@include('components.mensagens')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5"
     x-data="{ provedor: @json($provedorAtual), webservices: @json(\App\Models\EndPoint::PROVEDORES_WEBSERVICE) }">
    <div class="lg:col-span-2 space-y-5">
        {{-- 1. Município --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Município</h2>
                    <p class="text-xs text-gray-500">{{ $modoEdicao ? 'Definido no cadastro; não pode ser alterado' : 'Cidade que passa a ficar disponível no cadastro de empresa' }}</p>
                </div>
            </header>
            @if ($modoEdicao)
                <dl class="px-5 py-4 grid md:grid-cols-3 gap-4">
                    <div class="md:col-span-2">
                        <dt class="text-xs font-semibold uppercase text-gray-500">Município</dt>
                        <dd class="mt-1 text-sm text-gray-800">
                            @if ($endpoint->municipio)
                                {{ $endpoint->municipio->municipio }} / {{ optional($endpoint->municipio->estado)->sigla }}
                            @else
                                <span class="text-red-600">Código não encontrado na tabela de municípios do IBGE</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase text-gray-500">Código IBGE</dt>
                        <dd class="mt-1 text-sm text-gray-800">{{ $endpoint->codigo_municipio }}</dd>
                    </div>
                </dl>
            @else
                <div class="px-5 py-4 grid md:grid-cols-3 gap-4">
                    {{-- div + label for (e não select dentro de label), como em empresas._form: evita conflito de clique com o Tom Select --}}
                    <div class="block text-sm">
                        <label for="uf_id" class="font-medium text-gray-700">UF <span class="text-red-600">*</span></label>
                        {!! Form::select('uf_id', ['' => 'Selecione'] + $ufs, old('uf_id'), ['id' => 'uf_id', 'class' => $sel]) !!}
                    </div>
                    <div class="block text-sm md:col-span-2">
                        <label for="codigo_municipio" class="font-medium text-gray-700">Município <span class="text-red-600">*</span></label>
                        <select name="codigo_municipio" id="codigo_municipio" required class="{{ $sel }}">
                            <option value="">Selecione a UF primeiro</option>
                        </select>
                        <span class="mt-1 block text-xs text-gray-500">Municípios que já têm endpoint são recusados ao salvar; pesquise-os na listagem para editar.</span>
                        @error('codigo_municipio')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    </div>
                </div>
            @endif
        </section>

        {{-- 2. Provedor --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">2</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Provedor e situação</h2>
                    <p class="text-xs text-gray-500">Como a nota deste município é transmitida</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-2 gap-4">
                <label class="block text-sm" for="provedor">
                    <span class="font-medium text-gray-700">Provedor <span class="text-red-600">*</span></span>
                    {!! Form::select('provedor', \App\Models\EndPoint::PROVEDORES, $provedorAtual, ['id' => 'provedor', 'required', 'class' => $sel, 'x-model' => 'provedor']) !!}
                    @error('provedor')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    <span class="mt-1 block text-xs text-gray-500" x-show="webservices.indexOf(provedor) !== -1" {!! $exigeUrl ? '' : 'style="display: none;"' !!}>Emissão via webservice SOAP do provedor: informe as URLs abaixo.</span>
                    <span class="mt-1 block text-xs text-gray-500" x-show="webservices.indexOf(provedor) === -1" {!! $exigeUrl ? 'style="display: none;"' : '' !!}>Este provedor não usa as URLs abaixo; podem ficar em branco.</span>
                </label>
                <label class="flex items-start text-sm md:mt-6">
                    {!! Form::checkbox('status', 1, $ativo, ['class' => $chk . ' mt-1']) !!}
                    <span class="ml-3">
                        <span class="block font-medium text-gray-700">Ativo</span>
                        <span class="block text-xs text-gray-500">Informativo: hoje o município continua disponível no cadastro de empresa mesmo inativo.</span>
                    </span>
                </label>
            </div>
        </section>

        {{-- 3. URLs --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">3</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">URLs do webservice</h2>
                    <p class="text-xs text-gray-500">Usadas conforme o ambiente de emissão da empresa</p>
                </div>
            </header>
            <div class="px-5 py-4 space-y-4">
                <label class="block text-sm" for="url_endpoint">
                    <span class="font-medium text-gray-700">URL de produção <span class="text-red-600" x-show="webservices.indexOf(provedor) !== -1" {!! $exigeUrl ? '' : 'style="display: none;"' !!}>*</span></span>
                    <input type="url" name="url_endpoint" id="url_endpoint" value="{{ $urlProducao }}" maxlength="2000"
                           class="{{ $inp }}" placeholder="https://nfse.issnetonline.com.br/wsnfsenacional/cidade/nfse.asmx"
                           :required="webservices.indexOf(provedor) !== -1" {{ $exigeUrl ? 'required' : '' }}>
                    @error('url_endpoint')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm" for="url_endpoint2">
                    <span class="font-medium text-gray-700">URL de homologação <span class="text-red-600" x-show="webservices.indexOf(provedor) !== -1" {!! $exigeUrl ? '' : 'style="display: none;"' !!}>*</span></span>
                    <input type="url" name="url_endpoint2" id="url_endpoint2" value="{{ $urlHomologacao }}" maxlength="2000"
                           class="{{ $inp }}" placeholder="https://..."
                           :required="webservices.indexOf(provedor) !== -1" {{ $exigeUrl ? 'required' : '' }}>
                    @error('url_endpoint2')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>
    </div>

    <div class="space-y-5">
        @if ($modoEdicao)
            <div class="bg-white rounded-lg shadow-xs px-5 py-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Endpoint nº</p>
                <p class="mt-1 text-2xl font-bold text-gray-800">{{ $endpoint->id }}</p>
            </div>
        @endif

        <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
            <button type="submit" :disabled="enviando"
                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                <span x-show="!enviando">{{ $modoEdicao ? 'Salvar alterações' : 'Cadastrar endpoint' }}</span>
                <span x-show="enviando" style="display: none;">Salvando...</span>
            </button>
            <a href="{{ route('admin.endpoints.index') }}"
               class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancelar
            </a>
            <p class="mt-4 text-xs text-gray-500 leading-relaxed">
                {{ $modoEdicao ? 'As URLs passam a valer na próxima transmissão das empresas deste município.' : 'Após salvar, o município fica disponível no cadastro de empresa.' }}
            </p>
        </section>
    </div>
</div>

@unless ($modoEdicao)
    @include('empresas._tom-select', ['seletores' => []])
    <script>
        (function () {
            var baseUrl = @json(url('/'));
            var cidadeAntiga = @json((string) old('codigo_municipio', ''));
            var tsUf = new TomSelect('#uf_id', { create: false, maxOptions: 50 });
            var tsCidade = new TomSelect('#codigo_municipio', { create: false, maxOptions: 1000, sortField: { field: 'text' } });

            // Lista todos os municípios da UF (sem o filtro com_endpoint); duplicidade é barrada no servidor
            function carregarCidades(ufId) {
                tsCidade.clear(true);
                tsCidade.clearOptions();
                if (!ufId) return Promise.resolve();

                tsCidade.disable();
                return fetch(baseUrl + '/consultar/cidades/' + encodeURIComponent(ufId) + '/json', { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (lista) {
                        tsCidade.addOptions(lista.map(function (c) { return { value: String(c.codigo), text: c.municipio }; }));
                        tsCidade.refreshOptions(false);
                    })
                    .catch(function () { alert('Não foi possível carregar os municípios. Verifique a conexão e tente novamente.'); })
                    .finally(function () { tsCidade.enable(); });
            }

            tsUf.on('change', function (valor) { carregarCidades(valor); });

            // Reapresenta a seleção após erro de validação
            if (tsUf.getValue()) {
                carregarCidades(tsUf.getValue()).then(function () {
                    if (cidadeAntiga) tsCidade.setValue(cidadeAntiga, true);
                });
            }
        })();
    </script>
@endunless

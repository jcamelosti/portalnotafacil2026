{{--
    Formulário de criação/edição de certificado A1 (área do cliente).
    Campos enviados (mesmos de antes; store/update leem $request): empresa_id, certificado (.pfx),
    password e password_confirmation (regra "confirmed").
    Na edição a empresa não muda (o update usa a empresa do próprio certificado): ela é exibida
    e vai em campo oculto, que a validação exige.
--}}
@php
    $modoEdicao = isset($certificado) && $certificado->exists;
    $empresaCert = $modoEdicao ? $certificado->empresa : null;

    $inp = 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
    $sel = 'block w-full mt-1 text-sm form-select focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
@endphp

@include('components.mensagens')

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

    {{-- COLUNA PRINCIPAL --}}
    <div class="lg:col-span-2 space-y-5">

        {{-- 1. EMPRESA --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Empresa</h2>
                    <p class="text-xs text-gray-500">Empresa dona do certificado</p>
                </div>
            </header>
            <div class="px-5 py-4">
                @if ($modoEdicao)
                    <input type="hidden" name="empresa_id" value="{{ $certificado->empresa_id }}">
                    <div class="flex items-center p-3 rounded-lg border border-gray-200 bg-gray-50">
                        <span class="flex-shrink-0 flex items-center justify-center w-10 h-10 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">
                            {{ mb_strtoupper(mb_substr(optional($empresaCert)->razao_social ?: $certificado->razao_social ?: '?', 0, 1)) }}
                        </span>
                        <div>
                            <p class="font-semibold text-gray-800">{{ optional($empresaCert)->razao_social ?: $certificado->razao_social }}</p>
                            @if ($empresaCert)
                                <p class="text-xs text-gray-500">{{ $empresaCert->cpf_cnpj_fmt }}</p>
                            @endif
                        </div>
                    </div>
                    <span class="mt-2 block text-xs text-gray-500">Para usar o certificado em outra empresa, cadastre um novo certificado para ela.</span>
                @else
                    <label class="block text-sm">
                        <span class="font-medium text-gray-700">Empresa <span class="text-red-600">*</span></span>
                        {!! Form::select('empresa_id', $empresas, null, ['required', 'class' => $sel, 'id' => 'empresa_id']) !!}
                        @error('empresa_id')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <span class="mt-2 block text-xs text-gray-500">Cada empresa tem um único certificado. Para trocar o atual, edite o certificado já cadastrado.</span>
                @endif
            </div>
        </section>

        {{-- 2. ARQUIVO --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">2</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Arquivo do certificado</h2>
                    <p class="text-xs text-gray-500">{{ $modoEdicao ? 'Envie o novo arquivo para substituir o atual' : 'Certificado digital A1 no formato .pfx' }}</p>
                </div>
            </header>
            <div class="px-5 py-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Arquivo .pfx <span class="text-red-600">*</span></span>
                    {!! Form::file('certificado', [
                        'accept' => '.pfx', 'required',
                        'class' => 'block w-full mt-1 p-2 text-sm text-gray-700 bg-white border border-gray-300 rounded-md focus:border-blue-400 focus:outline-none focus:shadow-outline-blue',
                    ]) !!}
                    @error('certificado')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <span class="mt-2 block text-xs text-gray-500">A validade e a razão social são lidas do próprio certificado no envio.</span>
            </div>
        </section>

        {{-- 3. SENHA --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">3</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Senha do certificado</h2>
                    <p class="text-xs text-gray-500">A senha definida na emissão do certificado (4 a 100 caracteres)</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-2 gap-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Senha <span class="text-red-600">*</span></span>
                    <input type="password" autocomplete="off" required name="password" class="{{ $inp }}" id="nova-senha">
                    @error('password')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>

                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Confirmação da senha <span class="text-red-600">*</span></span>
                    <input type="password" autocomplete="off" required name="password_confirmation" class="{{ $inp }}" id="repetir-senha">
                </label>
            </div>
        </section>
    </div>

    {{-- COLUNA LATERAL --}}
    <div class="space-y-5">
        @if ($modoEdicao)
            <div class="bg-white rounded-lg shadow-xs px-5 py-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Certificado nº</p>
                <p class="mt-1 text-2xl font-bold text-gray-800">{{ $certificado->id }}</p>
                @if ($certificado->data_validade)
                    <p class="mt-1 text-xs text-gray-500">Validade atual: {{ $certificado->data_validade->format('d/m/Y') }}</p>
                @endif
            </div>
        @endif

        <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
            <button type="submit" :disabled="enviando"
                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                <span x-show="!enviando">{{ $modoEdicao ? 'Salvar alterações' : 'Cadastrar certificado' }}</span>
                <span x-show="enviando" style="display: none;">Enviando...</span>
            </button>
            <a href="{{ route('empresas-certificados.index') }}"
               class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancelar
            </a>
            <p class="mt-4 text-xs text-gray-500 leading-relaxed">Campos com <span class="text-red-600">*</span> são obrigatórios.</p>
        </section>

        <div class="bg-blue-50 rounded-lg px-5 py-4 text-sm text-blue-800">
            <p class="font-semibold">Para que serve</p>
            <p class="mt-1 text-xs leading-relaxed">O certificado A1 e a senha são usados para assinar as notas fiscais da empresa. Sem um certificado válido, a emissão fica bloqueada.</p>
        </div>
    </div>
</div>

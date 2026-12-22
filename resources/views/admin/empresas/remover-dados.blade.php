<x-area-admin-layout title="Excluir Empresa">
@php $cnpjDigitos = preg_replace('/\D/', '', (string) $empresa->cpf_cnpj); @endphp
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">

    <div>
        <a href="{{ route('admin.empresas.edit', $empresa->id) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para a empresa
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Excluir empresa</h1>
        <p class="mt-1 text-sm text-gray-500">Remoção definitiva da empresa e de todos os registros ligados a ela.</p>
    </div>

    @include('components.mensagens')

    <div class="max-w-2xl bg-white rounded-lg shadow-xs border border-red-200">
        <div class="px-5 py-5 border-b border-gray-100">
            <p class="text-xs font-semibold uppercase text-gray-500">Empresa</p>
            <p class="mt-1 text-lg font-bold text-gray-800">{{ $empresa->razao_social ?: $empresa->nome_fantasia }}</p>
            <p class="text-sm text-gray-500">#{{ $empresa->id }} · {{ $empresa->cpf_cnpj_fmt }}</p>
        </div>

        <div class="flex items-start px-5 py-4 bg-red-50 text-sm text-red-800">
            <svg class="flex-shrink-0 w-5 h-5 mr-3 text-red-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
            <p>
                São apagados os registros de <strong>todas as tabelas com <code>empresa_id</code></strong> (notas, tomadores, licenças, certificados, atividades...)
                e, por último, a própria empresa. <strong>Esta ação não pode ser desfeita.</strong>
            </p>
        </div>

        <form method="POST" action="{{ route('admin.empresas.destroy', $empresa->id) }}" class="px-5 py-5"
              x-data="{ confirmacao: '', enviando: false, cnpj: '{{ $cnpjDigitos }}' }"
              x-on:submit="enviando = true">
            @csrf
            @method('DELETE')

            <label class="block text-sm">
                <span class="font-medium text-gray-700">Para confirmar, digite o CPF/CNPJ da empresa (somente números)</span>
                <input type="text" name="confirmacao" x-model="confirmacao" required inputmode="numeric" autocomplete="off" placeholder="{{ $cnpjDigitos }}"
                       class="block w-full mt-1 text-sm form-input focus:border-red-400 focus:outline-none focus:shadow-outline-red">
            </label>

            <div class="flex flex-wrap items-center mt-5">
                <button type="submit"
                        x-bind:disabled="enviando || confirmacao.replace(/\D/g, '') !== cnpj"
                        x-bind:class="{ 'opacity-50 cursor-not-allowed': enviando || confirmacao.replace(/\D/g, '') !== cnpj }"
                        class="inline-flex items-center px-5 py-2 mb-2 mr-2 rounded-lg bg-red-600 text-sm font-semibold text-white shadow-md hover:bg-red-700">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                    <span x-show="!enviando">Excluir definitivamente</span>
                    <span x-show="enviando" style="display: none;">Excluindo...</span>
                </button>
                <a href="{{ route('admin.empresas.edit', $empresa->id) }}"
                   class="inline-flex items-center px-5 py-2 mb-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
</div>
</x-area-admin-layout>

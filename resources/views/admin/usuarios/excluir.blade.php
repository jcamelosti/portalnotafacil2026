<x-area-admin-layout title="Excluir Usuário">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">
    <div>
        <a href="{{ route('admin.usuarios.edit', $user->id) }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para o usuário
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Excluir usuário</h1>
        <p class="mt-1 text-sm text-gray-500">
            <span class="font-semibold text-gray-700">{{ $user->name }}</span> · {{ $user->email }}
        </p>
    </div>

    @include('components.mensagens')

    <div class="max-w-4xl bg-white rounded-lg shadow-xs border-t-4 border-red-600">
        <div class="px-5 py-4 border-b border-gray-100">
            <div class="flex items-start">
                <div class="p-2 mr-3 rounded-full bg-red-100 text-red-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                </div>
                <div class="text-sm text-gray-700">
                    <p class="font-semibold text-red-700">Exclusão definitiva</p>
                    <p class="mt-1">
                        Serão removidos permanentemente o usuário e <strong>todos os registros relacionados</strong> a ele.
                        <strong>Esta ação não pode ser desfeita.</strong>
                    </p>
                </div>
            </div>
        </div>

        <div class="px-5 py-4">
            <div class="grid grid-cols-2 md:grid-cols-3 gap-3">
                @foreach ($resumo as $rotulo => $total)
                    <div class="rounded-lg border px-3 py-2 {{ $total > 0 ? 'border-red-200 bg-red-50' : 'border-gray-200 bg-gray-50' }}">
                        <p class="text-xl font-bold {{ $total > 0 ? 'text-red-700' : 'text-gray-400' }}">{{ $total }}</p>
                        <p class="text-xs font-semibold uppercase text-gray-600">{{ $rotulo }}</p>
                    </div>
                @endforeach
            </div>

            <p class="mt-4 text-xs text-gray-500 leading-relaxed">
                Também serão removidos: atividades, CNAEs, NBS, correlações tributárias, tributações, consultas DF-e,
                logs e validações das empresas próprias; itens de fatura e serviços; créditos, tokens de API, times
                e sessões do usuário; arquivos de certificado e foto de perfil.
                Empresas de outros usuários compartilhadas com ele <strong>não</strong> são excluídas, apenas o vínculo.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.usuarios.destroy', $user->id) }}" class="px-5 py-5 border-t border-gray-100"
              x-data="{ digitado: '', email: {{ json_encode(mb_strtolower($user->email)) }}, enviando: false }"
              x-on:submit="enviando = true">
            @csrf
            @method('DELETE')

            <label class="block text-sm">
                <span class="font-medium text-gray-700">
                    Para confirmar, digite o e-mail do usuário: <strong class="select-all">{{ $user->email }}</strong>
                </span>
                <input type="text" name="confirmacao" x-model="digitado" autocomplete="off" required
                       class="block w-full md:w-1/2 mt-1 text-sm form-input focus:border-red-400 focus:outline-none focus:shadow-outline-red">
                @error('confirmacao')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
            </label>

            <div class="flex flex-wrap items-center mt-5">
                <button type="submit"
                        x-bind:disabled="enviando || digitado.trim().toLowerCase() !== email"
                        x-bind:class="{ 'opacity-50 cursor-not-allowed': enviando || digitado.trim().toLowerCase() !== email }"
                        onclick="return confirm('Excluir definitivamente o usuário e todos os seus registros?');"
                        class="inline-flex items-center px-5 py-2 mb-2 mr-2 rounded-lg bg-red-600 text-sm font-semibold text-white shadow-md hover:bg-red-700">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>
                    <span x-show="!enviando">Excluir definitivamente</span>
                    <span x-show="enviando" style="display: none;">Excluindo...</span>
                </button>
                <a href="{{ route('admin.usuarios.index') }}"
                   class="inline-flex items-center px-5 py-2 mb-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    Cancelar
                </a>
            </div>
        </form>
    </div>
</div>
</x-area-admin-layout>

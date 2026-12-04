{{-- Formulário de usuário (admin). Campos: name, email, password, password_confirmation, is_admin, email_verificado. --}}
@php
    $editando = $user->exists;
    $inp = 'block w-full mt-1 text-sm form-input focus:border-blue-400 focus:outline-none focus:shadow-outline-blue';
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 space-y-5">

        {{-- 1. Identificação --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">1</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Identificação</h2>
                    <p class="text-xs text-gray-500">Nome exibido no portal e e-mail de acesso</p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-2 gap-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Nome <span class="text-red-600">*</span></span>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" class="{{ $inp }}">
                    @error('name')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">E-mail <span class="text-red-600">*</span></span>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" class="{{ $inp }}">
                    @error('email')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        {{-- 2. Senha --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">2</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Senha</h2>
                    <p class="text-xs text-gray-500">
                        {{ $editando ? 'Deixe em branco para manter a senha atual.' : 'Senha inicial de acesso do usuário.' }}
                    </p>
                </div>
            </header>
            <div class="px-5 py-4 grid md:grid-cols-2 gap-4">
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Senha @unless($editando)<span class="text-red-600">*</span>@endunless</span>
                    <input type="password" name="password" autocomplete="new-password" @unless($editando) required @endunless class="{{ $inp }}">
                    @error('password')<span class="mt-1 block text-xs text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="block text-sm">
                    <span class="font-medium text-gray-700">Confirmar senha @unless($editando)<span class="text-red-600">*</span>@endunless</span>
                    <input type="password" name="password_confirmation" autocomplete="new-password" @unless($editando) required @endunless class="{{ $inp }}">
                </label>
            </div>
        </section>

        {{-- 3. Acesso --}}
        <section class="bg-white rounded-lg shadow-xs">
            <header class="flex items-center px-5 py-4 border-b border-gray-100">
                <span class="flex items-center justify-center w-8 h-8 mr-3 rounded-full bg-blue-100 text-blue-700 text-sm font-bold">3</span>
                <div>
                    <h2 class="text-base font-semibold text-gray-800">Acesso</h2>
                    <p class="text-xs text-gray-500">Perfil e situação do e-mail</p>
                </div>
            </header>
            <div class="px-5 py-4 space-y-4">
                <label class="flex items-start text-sm">
                    <input type="hidden" name="is_admin" value="0">
                    <input type="checkbox" name="is_admin" value="1" class="mt-1 form-checkbox text-purple-600"
                           {{ old('is_admin', $user->is_admin) == '1' ? 'checked' : '' }}>
                    <span class="ml-3">
                        <span class="font-medium text-gray-700">Administrador</span>
                        <span class="block text-xs text-gray-500">Acesso à área administrativa (empresas, usuários, faturas e configurações).</span>
                    </span>
                </label>
                @error('is_admin')<span class="block text-xs text-red-600">{{ $message }}</span>@enderror

                <label class="flex items-start text-sm">
                    <input type="hidden" name="email_verificado" value="0">
                    <input type="checkbox" name="email_verificado" value="1" class="mt-1 form-checkbox text-purple-600"
                           {{ old('email_verificado', $editando ? !is_null($user->email_verified_at) : true) ? 'checked' : '' }}>
                    <span class="ml-3">
                        <span class="font-medium text-gray-700">E-mail verificado</span>
                        <span class="block text-xs text-gray-500">
                            @if ($editando && $user->email_verified_at)
                                Verificado em {{ $user->email_verified_at->format('d/m/Y H:i') }}.
                            @else
                                Marque para liberar o acesso sem a confirmação por e-mail.
                            @endif
                        </span>
                    </span>
                </label>
            </div>
        </section>
    </div>

    {{-- Coluna lateral --}}
    <div class="space-y-5">
        @if ($editando)
            <div class="bg-white rounded-lg shadow-xs px-5 py-4">
                <p class="text-xs font-semibold uppercase text-gray-500">Usuário nº</p>
                <p class="mt-1 text-2xl font-bold text-gray-800">{{ $user->id }}</p>
                <p class="mt-2 text-xs text-gray-500">Cadastrado em {{ optional($user->created_at)->format('d/m/Y H:i') }}</p>
            </div>
        @endif

        <section class="bg-white rounded-lg shadow-xs px-5 py-5" x-data="{ enviando: false }" x-init="$el.closest('form').addEventListener('submit', () => enviando = true)">
            <button type="submit" :disabled="enviando"
                    class="w-full inline-flex items-center justify-center px-5 py-3 rounded-lg bg-green-600 text-white text-sm font-semibold shadow-md hover:bg-green-700 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><path d="M17 21v-8H7v8"/><path d="M7 3v5h8"/></svg>
                <span x-show="!enviando">{{ $editando ? 'Salvar alterações' : 'Cadastrar usuário' }}</span>
                <span x-show="enviando" style="display: none;">Salvando...</span>
            </button>
            <a href="{{ route('admin.usuarios.index') }}"
               class="w-full mt-3 inline-flex items-center justify-center px-5 py-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Cancelar
            </a>
        </section>
    </div>
</div>

<x-area-admin-layout title="Novo Usuário">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">
    <div>
        <a href="{{ route('admin.usuarios.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
            Voltar para usuários
        </a>
        <h1 class="mt-2 text-2xl font-bold text-gray-800">Novo usuário</h1>
        <p class="mt-1 text-sm text-gray-500">Cadastro de conta de acesso ao portal.</p>
    </div>

    @include('components.mensagens')

    <form method="POST" action="{{ route('admin.usuarios.store') }}" class="w-full">
        @csrf
        @include('admin.usuarios._form')
    </form>
</div>
</x-area-admin-layout>

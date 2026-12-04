<x-area-admin-layout title="Edição de Usuário">
<div class="w-full px-4 py-6 sm:px-6 lg:px-8 space-y-5">
    <div class="flex flex-wrap items-start justify-between">
        <div class="mb-3 mr-4">
            <a href="{{ route('admin.usuarios.index') }}" class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                Voltar para usuários
            </a>
            <div class="flex flex-wrap items-center mt-2">
                <h1 class="mr-3 text-2xl font-bold text-gray-800">{{ $user->name }}</h1>
                @if ($user->is_admin == '1')
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-purple-100 text-purple-700">
                        <span class="w-2 h-2 mr-1 rounded-full bg-purple-500"></span>Administrador
                    </span>
                @else
                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                        <span class="w-2 h-2 mr-1 rounded-full bg-gray-400"></span>Cliente
                    </span>
                @endif
            </div>
            <p class="mt-1 text-sm text-gray-500">{{ $user->email }}</p>
        </div>
        <div class="flex flex-wrap items-center">
            <a href="{{ route('admin.usuarios.show', $user->id) }}"
               class="inline-flex items-center px-4 py-2 mb-2 mr-2 rounded-lg border border-gray-300 bg-white text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Ver empresas
            </a>
            @if ($user->id !== auth()->id())
                <a href="{{ route('admin.usuarios.excluir', $user->id) }}"
                   class="inline-flex items-center px-4 py-2 mb-2 rounded-lg border border-red-200 bg-white text-sm font-semibold text-red-600 hover:bg-red-50">
                    Excluir usuário
                </a>
            @endif
        </div>
    </div>

    @include('components.mensagens')

    <form method="POST" action="{{ route('admin.usuarios.update', $user->id) }}" class="w-full">
        @csrf
        @method('PUT')
        @include('admin.usuarios._form')
    </form>
</div>
</x-area-admin-layout>

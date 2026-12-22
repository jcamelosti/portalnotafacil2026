<div class="mt-6 bg-white overflow-hidden shadow-xl sm:rounded-lg py-1">
    <h2 class="px-4 py-3">
        Certificados vinculados
        <p class="mt-1 text-sm text-gray-500">
            Quem tiver um destes certificados entra na sua conta sem a senha. Se a sua conta tiver acesso a mais de uma empresa, a senha volta a ser exigida.
        </p>
    </h2>

    @foreach ($certificadosVinculados as $certificado)
        <div class="flex flex-wrap items-center justify-between px-4 py-3 border-t border-gray-100">
            <div class="text-sm">
                <span class="block font-medium text-gray-800">CNPJ {{ \App\Utilitarios\Utilitarios::formatar('cnpj', $certificado->cnpj) }}</span>
                <span class="block text-xs text-gray-500">
                    Vinculado em {{ $certificado->created_at->format('d/m/Y H:i') }} ·
                    {{ $certificado->ultimo_acesso_em ? 'último acesso em ' . $certificado->ultimo_acesso_em->format('d/m/Y H:i') : 'nunca utilizado' }}
                </span>
            </div>
            <form method="POST" action="{{ route('meu-cadastro.certificados.destroy', $certificado->id) }}" onsubmit="return confirm('Remover o vínculo deste certificado?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-lg border border-red-300 bg-white text-sm font-semibold text-red-700 hover:bg-red-50">Remover</button>
            </form>
        </div>
    @endforeach
</div>

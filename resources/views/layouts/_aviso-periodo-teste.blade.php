{{--
    Aviso do período de teste: usuário sem empresa e sem solicitação de compartilhamento
    é excluído automaticamente após User::PERIODO_TESTE_HORAS (job usuarios:excluir-sem-empresa).
    Exibido em todas as páginas da área logada enquanto a condição existir.
--}}
@auth
    @php $prazoExclusao = auth()->user()->prazoExclusaoPeriodoTeste(); @endphp
    @if ($prazoExclusao)
        <div class="px-4 pt-4 sm:px-6 lg:px-8">
            <div class="p-4 bg-yellow-50 border-l-4 border-yellow-500 rounded-lg shadow-xs" role="alert">
                <div class="flex items-start">
                    <svg class="flex-shrink-0 w-5 h-5 mt-1 mr-3 text-yellow-600" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                    <div>
                        @if ($prazoExclusao->isFuture())
                            <p class="font-semibold text-yellow-900">
                                Você tem até {{ $prazoExclusao->format('d/m/Y \à\s H:i') }} para cadastrar sua empresa.
                            </p>
                            <p class="mt-1 text-sm text-yellow-800">
                                Seu período de teste é de {{ \App\Models\User::PERIODO_TESTE_HORAS }} horas a partir do cadastro.
                                Se nenhuma empresa for cadastrada ou compartilhada com você até lá, sua conta será removida automaticamente.
                            </p>
                        @else
                            <p class="font-semibold text-yellow-900">Seu período de teste terminou.</p>
                            <p class="mt-1 text-sm text-yellow-800">
                                Nenhuma empresa foi cadastrada ou compartilhada com você, e sua conta será removida automaticamente em breve.
                                Cadastre sua empresa agora para manter o acesso.
                            </p>
                        @endif
                        @unless (request()->routeIs('empresas.adicionar', 'empresas.create', 'empresas.store'))
                            <a href="{{ route('empresas.adicionar') }}"
                               class="inline-flex items-center mt-3 px-4 py-2 rounded-lg bg-yellow-600 text-sm font-semibold text-white shadow-md hover:bg-yellow-700">
                                Cadastrar empresa
                            </a>
                        @endunless
                    </div>
                </div>
            </div>
        </div>
    @endif
@endauth

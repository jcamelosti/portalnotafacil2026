@php
    $usuarioMenu = Auth::user();

    // Cada item: rota de destino, padrão(ões) de rota que marcam o item como ativo,
    // rótulo, título opcional (tooltip) e o conteúdo interno do SVG (ícone 24x24, stroke).
    $secoesMenu = [
        'Geral' => [
            ['route' => 'dashboard', 'active' => 'dashboard', 'label' => 'Início',
             'icon' => '<path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>'],
            ['route' => 'meu-cadastro.edit', 'active' => 'meu-cadastro.*', 'label' => 'Meu Cadastro',
             'icon' => '<path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>'],
        ],
        'Certificados' => [
            ['route' => 'empresas-certificados.index', 'active' => 'empresas-certificados.index', 'label' => 'Certificados Digitais',
             'icon' => '<path d="M7 3h7l5 5v6"/><path d="M14 3v5h5"/><path d="M7 3a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5"/><path d="M9 12h6"/><path d="M9 16h3"/><circle cx="17" cy="17" r="4"/><path d="m15.5 17 1 1 2-2"/>'],
            ['route' => 'empresas-certificados.vencimentos', 'active' => 'empresas-certificados.vencimentos', 'label' => 'Vencimento Certificados',
             'icon' => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M5 3 2 6"/><path d="m22 6-3-3"/>'],
        ],
        'Empresas' => [
            ['route' => 'empresas.index', 'active' => 'empresas.index', 'label' => 'Empresas',
             'icon' => '<path d="M3 21h18"/><path d="M5 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/><path d="M15 9h2a2 2 0 0 1 2 2v10"/><path d="M8 7h2"/><path d="M8 11h2"/><path d="M8 15h2"/><path d="M16 13h1"/><path d="M16 17h1"/>'],
            ['route' => 'empresas.list-solicitar-acesso-empresa', 'active' => 'empresas.list-solicitar-acesso-empresa', 'label' => 'Empresas Compartilhadas',
             'icon' => '<path d="M3 21h18"/><path d="M5 21V7l7-4v18"/><path d="M12 10h7v11"/><path d="M8 9v.01"/><path d="M8 13v.01"/><path d="M8 17v.01"/><path d="M16 14v.01"/><path d="M16 17v.01"/>'],
        ],
        'Notas Fiscais' => [
            ['route' => 'empresas.selecionar-empresa', 'active' => 'empresas.selecionar-empresa', 'label' => 'Emissor',
             'title' => 'Notas Fiscais de Serviço Emitidas pelo Portal Nota Fácil para seu CNPJ',
             'icon' => '<path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>'],
            ['route' => 'creditos.emitir', 'active' => 'creditos.emitir', 'label' => 'Inserir Créditos',
             'visible' => $usuarioMenu->can_insert_credit == 1,
             'icon' => '<rect x="3" y="6" width="18" height="15" rx="2"/><path d="M3 10h18"/><path d="M7 6V4a2 2 0 0 1 2-2h9"/><path d="M16 15h.01"/>'],
            ['route' => 'licenca.index', 'active' => 'licenca.index', 'label' => 'Licenças de Uso',
             'title' => 'Consulta Licenças Vencidas/A Vencer',
             'icon' => '<path d="M7 3h7l5 5v5"/><path d="M14 3v5h5"/><path d="M19 13v-5"/><path d="M5 3h9l5 5v3"/><path d="M5 3v18h7"/><circle cx="17" cy="17" r="4"/><path d="m15.5 17 1 1 2-2"/>'],
            ['route' => 'servicos-tomados.index', 'active' => 'servicos-tomados.index', 'label' => 'Serviços Tomados/Prestados',
             'title' => 'Consulta de Notas Fiscais de Serviços Tomados ou Prestados no Ambiente de Dados (ADN)',
             'icon' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="m10 13-2 2 2 2"/><path d="m14 13 2 2-2 2"/>'],
        ],
        'Administração' => [
            ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Painel Administrativo',
             'visible' => $usuarioMenu->is_admin == 1,
             'icon' => '<path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>'],
        ],
    ];
@endphp

@include('layouts._sidebar', ['secoesMenu' => $secoesMenu, 'rotaLogo' => 'dashboard'])

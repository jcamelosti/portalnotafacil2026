@php
    $empresaMenu = session('empresa');
    // Mantém a regra original: sem empresa na sessão, is_mei (null) == 0 é tratado como não MEI.
    $empresaNaoMei = optional($empresaMenu)->is_mei == 0;

    $contextoMenu = $empresaMenu ? [
        'titulo'    => $empresaMenu->nome_fantasia ?: $empresaMenu->razao_social,
        'subtitulo' => $empresaMenu->nome_fantasia ? $empresaMenu->razao_social : $empresaMenu->cpf_cnpj,
        'badge'     => $empresaNaoMei ? null : 'MEI',
    ] : null;

    $iconeDocumento = '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>';

    $secoesMenu = [
        'Geral' => [
            ['route' => 'area-cliente', 'active' => 'area-cliente', 'label' => __('Início'),
             'icon' => '<path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>'],
        ],
        'Tomadores' => [
            ['route' => 'tomadores.adicionar', 'active' => 'tomadores.adicionar', 'label' => 'Adicionar Tomador',
             'icon' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M22 11h-6"/>'],
            ['route' => 'tomadores.index', 'active' => 'tomadores.index', 'label' => 'Tomadores',
             'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
        ],
        'Notas Fiscais' => [
            ['route' => 'tomadores.selecionar-tomador', 'active' => 'tomadores.selecionar-tomador', 'label' => 'Emitir NFS-e',
             'visible' => $empresaNaoMei,
             'icon' => $iconeDocumento . '<path d="M12 18v-6"/><path d="M9 15h6"/>'],
            ['route' => 'servicos-mei.index', 'active' => 'servicos-mei.index', 'label' => 'Emitir NFS-e (MEI)',
             'visible' => !$empresaNaoMei,
             'icon' => $iconeDocumento . '<path d="M12 18v-6"/><path d="M9 15h6"/>'],
            ['route' => 'nota.index', 'active' => 'nota.index', 'label' => 'Consultar NFS-e',
             'visible' => $empresaNaoMei,
             'icon' => $iconeDocumento . '<circle cx="11.5" cy="14.5" r="2.5"/><path d="M13.3 16.3 15 18"/>'],
        ],
        null => [
            ['route' => 'dashboard', 'active' => 'dashboard', 'label' => 'Retornar',
             'title' => 'Voltar para a área do cliente',
             'icon' => '<path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/>'],
        ],
    ];
@endphp

@include('layouts._sidebar', ['secoesMenu' => $secoesMenu, 'rotaLogo' => 'area-cliente', 'contexto' => $contextoMenu])

@php
    $iconeDocumento = '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>';

    $secoesMenu = [
        'Geral' => [
            ['route' => 'area-cliente', 'active' => 'area-cliente', 'label' => __('Início'),
             'icon' => '<path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>'],
            ['route' => 'dashboard', 'active' => 'dashboard', 'label' => 'Painel Cliente',
             'icon' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>'],
            ['route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'label' => 'Dashboard BI',
             'icon' => '<path d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>'],
        ],
        'Cadastros' => [
            ['route' => 'admin.empresas.index', 'active' => 'admin.empresas.index', 'label' => 'Empresas',
             'icon' => '<path d="M3 21h18"/><path d="M5 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16"/><path d="M15 9h2a2 2 0 0 1 2 2v10"/><path d="M8 7h2"/><path d="M8 11h2"/><path d="M8 15h2"/><path d="M16 13h1"/><path d="M16 17h1"/>'],
            ['route' => 'admin.usuarios.index', 'active' => 'admin.usuarios.index', 'label' => 'Usuários',
             'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>'],
            ['route' => 'admin.empresas.por-estado', 'active' => 'admin.empresas.por-estado', 'label' => 'Empresas por Estado',
             'title' => 'Relação Empresas por Estado',
             'icon' => '<path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>'],
            ['route' => 'admin.planos.index', 'active' => 'admin.planos.*', 'label' => 'Planos',
             'title' => 'Planos e variações (períodos e valores)',
             'icon' => '<path d="M12 2 2 7l10 5 10-5-10-5z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/>'],
            ['route' => 'admin.endpoints.index', 'active' => 'admin.endpoints.*', 'label' => 'Endpoints de Emissão',
             'title' => 'Endpoints de emissão por município',
             'icon' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>'],
        ],
        'Financeiro' => [
            ['route' => 'admin.faturas.index', 'active' => 'admin.faturas.index', 'label' => 'Faturas',
             'icon' => '<path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 1 .7V2l-1 .7-3-2-3 2-3-2-3 2-3-2z"/><path d="M8 8h8"/><path d="M8 12h8"/><path d="M8 16h5"/>'],
            ['route' => 'admin.notas.index', 'active' => 'admin.notas.index', 'label' => 'Notas Emitidas',
             'icon' => $iconeDocumento . '<path d="M9 13h6"/><path d="M9 17h4"/>'],
        ],
        'Licenças e Certificados' => [
            ['route' => 'admin.licencas.index', 'active' => ['admin.licencas.index', 'admin.licencas.edit'], 'label' => 'Gestão de Licenças',
             'icon' => '<path d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>'],
            ['route' => 'admin.licencas.vencimentos', 'active' => 'admin.licencas.vencimentos', 'label' => 'Licenças a Vencer/Vencidas',
             'title' => 'Lista de Licenças A Vencer/Vencidas',
             'icon' => '<circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2"/><path d="M5 3 2 6"/><path d="m22 6-3-3"/>'],
            ['route' => 'admin.certificados.index', 'active' => 'admin.certificados.index', 'label' => 'Certificados Digitais',
             'icon' => '<path d="M7 3h7l5 5v6"/><path d="M14 3v5h5"/><path d="M7 3a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5"/><circle cx="17" cy="17" r="4"/><path d="M17 15.5V17l1 1"/>'],
            ['route' => 'admin.acessos-certificado.index', 'active' => 'admin.acessos-certificado.*', 'label' => 'Acessos por Certificado',
             'title' => 'Logins, vínculos e contestações do login com certificado',
             'visible' => filled(config('services.certificado_login.url')),
             'icon' => '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/>'],
        ],
        'Sistema' => [
            ['route' => 'admin.migracoes.index', 'active' => 'admin.migracoes.index', 'label' => 'Migrações do Banco',
             'icon' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>'],
        ],
    ];
@endphp

@include('layouts._sidebar', ['secoesMenu' => $secoesMenu, 'rotaLogo' => 'admin.dashboard'])

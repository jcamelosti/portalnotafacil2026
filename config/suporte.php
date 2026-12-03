<?php

return [

    /*
    | Número do WhatsApp do suporte, usado nos links wa.me.
    | Formato: DDI + DDD + número. Caracteres não numéricos são removidos,
    | então "+55 (62) 98401-8589" também é aceito no .env.
    */
    'whatsapp' => preg_replace('/\D/', '', (string) env('SUPORTE_WHATSAPP', '5562984018589')),

    /*
    | Telefone exibido para o usuário (formatado).
    */
    'telefone_exibicao' => env('SUPORTE_TELEFONE_EXIBICAO', '(62) 98401-8589'),

];

<?php

return [

    'titulo' => 'Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR)',

    'version' => env('APP_VERSION', '1.0.0'),

    /*
    | Ticket firmado que emite el CORE (PLAN §8.1). `firma_binaria` replica cómo el CORE calcula el HMAC:
    | binario, confirmado en CoreContextIssuer.php:51 (docs/NOTAS_CORE.md).
    */
    'core' => [
        'issuer' => env('CORE_CONTEXT_ISSUER', 'cumplio-core'),
        'key' => env('CORE_CONTEXT_KEY_DJIBR'),
        'firma_binaria' => true,
        'portal_url' => env('DJIBR_CORE_PORTAL_URL', 'https://cumplio.pe/entidad/mis-sistemas'),
    ],

    // Sincronización de catálogos independiente del SSO y de la BD CORE.
    'modelo_sync' => [
        'enabled' => (bool) env('DJIBR_CORE_MODEL_SYNC_ENABLED', false),
        'url' => env('DJIBR_CORE_MODEL_SYNC_URL', ''),
        'key' => env('DJIBR_CORE_MODEL_SYNC_KEY', ''),
        'host' => env('DJIBR_CORE_MODEL_SYNC_HOST', ''),
    ],

    'anios_defecto' => env('DJIBR_ANIOS_DEFECTO', '2024-2026'),

    'isci_desde' => (int) env('DJIBR_ISCI_DESDE', 2025),

    // true: sin cabecera ni riel (DJIBR dentro de un iframe del CORE).
    'embebido' => (bool) env('DJIBR_EMBEBIDO', false),

    'frame_ancestors' => env('DJIBR_FRAME_ANCESTORS', "'self'"),

    // "demo" inyecta el ctx de desarrollo; solo funciona con APP_ENV=local.
    'dev_ctx' => env('DJIBR_DEV_CTX'),

    // NIVEL_1 (opera), NIVEL_2 (reporta) o NIVEL_3 (consulta); solo con dev_ctx = demo.
    'dev_nivel' => env('DJIBR_DEV_NIVEL', 'NIVEL_1'),

    'gotenberg_url' => env('GOTENBERG_URL', 'http://127.0.0.1:3000'),

];

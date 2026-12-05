<?php

return [
    'enabled' => (bool) env('CORE_SSO_SESSION_ENABLED', false),
    'system' => 'djibr',
    'key_config' => 'djibr.core.key',
    'url' => env('CORE_SSO_AUTHORITY_URL', ''),
    'ca_bundle' => env('CORE_SSO_CA_BUNDLE', ''),
];

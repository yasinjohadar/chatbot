<?php

return [
    /*
    |--------------------------------------------------------------------------
    | WhatsApp / Evolution API Configuration
    |--------------------------------------------------------------------------
    |
    | Runtime credentials live in system_settings (group: whatsapp).
    | Env values below are fallbacks / timeouts only.
    |
    */

    'provider' => 'evolution',

    'auto_reply' => env('WHATSAPP_AUTO_REPLY', false),

    'auto_reply_message' => env('WHATSAPP_AUTO_REPLY_MESSAGE', 'شكراً لك، تم استلام رسالتك. سنرد عليك قريباً.'),

    'timeout' => env('WHATSAPP_TIMEOUT', 30),

    'retry_attempts' => env('WHATSAPP_RETRY_ATTEMPTS', 3),

    'evolution_connect_timeout' => env('EVOLUTION_API_CONNECT_TIMEOUT', 30),
];

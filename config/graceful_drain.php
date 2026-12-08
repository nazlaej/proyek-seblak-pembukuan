<?php

return [
    'handler_deadline_seconds' => env('CONSUMER_HANDLER_DEADLINE_SECONDS', 25),
    'database_deadline_seconds' => env('CONSUMER_DATABASE_DEADLINE_SECONDS', 20),
    // Dicadangkan: consumer Pembukuan tidak melakukan publish sendiri saat ini.
    'publisher_confirm_deadline_seconds' => env('RABBITMQ_PUBLISH_CONFIRM_DEADLINE_SECONDS', 5),
    'cancel_deadline_seconds' => env('RABBITMQ_CANCEL_DEADLINE_SECONDS', 2),
    // Harus lebih kecil dari read_write_timeout php-amqplib (default 3 detik).
    'channel_rpc_timeout_seconds' => env('RABBITMQ_CHANNEL_RPC_TIMEOUT_SECONDS', 2),
    'connection_close_timeout_seconds' => (float) env('RABBITMQ_CONNECTION_CLOSE_TIMEOUT_SECONDS', 3),
];

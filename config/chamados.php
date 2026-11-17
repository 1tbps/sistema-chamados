<?php

// Configurações próprias da Central de Chamados.
return [
    // Backup diário (comando chamados:backup, agendado às 2h)
    'backup' => [
        'pasta' => env('BACKUP_DIR', '/backups'),
        'manter' => (int) env('BACKUP_MANTER', 14),
    ],

    // Hospedagem sem Docker (só PHP + cron): o agendador também processa a fila de
    // e-mails a cada minuto, já que não há o serviço "fila" rodando o tempo todo.
    'fila_pelo_agendador' => (bool) env('FILA_PELO_AGENDADOR', false),
];

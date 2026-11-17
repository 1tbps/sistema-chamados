<?php

// Configurações próprias da Central de Chamados.
return [
    // Backup diário (comando chamados:backup, agendado às 2h)
    'backup' => [
        'pasta' => env('BACKUP_DIR', '/backups'),
        'manter' => (int) env('BACKUP_MANTER', 14),
    ],
];

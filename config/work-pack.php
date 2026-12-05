<?php

declare(strict_types=1);

use App\Models\User;

return [
    'user_model' => env('AUTH_MODEL', User::class),
    'storage_disk' => env('WORK_PACK_DISK', 'public'),
    'storage_directory' => 'work-pack',
    'enforce_permissions' => true,
    'document_prefixes' => [
        'operations' => 'WI-OPS',
        'technical' => 'WI-TEC',
        'administrative' => 'WI-ADM',
    ],
];

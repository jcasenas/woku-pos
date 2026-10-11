<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Backup Storage Disk
    |--------------------------------------------------------------------------
    |
    | Which filesystem disk to write backups to. Defaults to 'local'
    | (storage/app/private). On Clever Cloud, set BACKUP_DISK=backups
    | in the environment and configure a 'backups' disk pointing at
    | the FS Bucket mount so dumps survive deploys.
    |
    */

    'disk' => env('BACKUP_DISK', 'local'),
];
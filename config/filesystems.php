<?php

/*
|--------------------------------------------------------------------------
| Cloudflare R2
|--------------------------------------------------------------------------
|
| O bucket é compartilhado entre vários sites: cada site fica dentro de
| uma "pasta" (R2_ROOT). Usamos o "root" do disco S3 para que essa pasta
| seja aplicada de forma transparente — no banco gravamos apenas
| "slides/abc.webp" e o arquivo vai para "pasta-do-site/slides/abc.webp".
|
| A URL pública é só a base do bucket: o Laravel acrescenta o "root"
| sozinho ao gerar o link (Storage::url() → base + pasta + caminho).
|
*/
$r2Root = trim((string) env('R2_ROOT', ''), '/');
$r2Url = rtrim((string) env('R2_URL', ''), '/');
$r2Enabled = filled(env('R2_BUCKET')) && filled(env('R2_ACCESS_KEY_ID'));

$r2 = [
    'driver' => 's3',
    'key' => env('R2_ACCESS_KEY_ID'),
    'secret' => env('R2_SECRET_ACCESS_KEY'),
    'region' => env('R2_REGION', 'auto'),
    'bucket' => env('R2_BUCKET'),
    'endpoint' => env('R2_ENDPOINT') ?: 'https://'.env('R2_ACCOUNT_ID').'.r2.cloudflarestorage.com',
    'use_path_style_endpoint' => (bool) env('R2_USE_PATH_STYLE_ENDPOINT', false),
    'root' => $r2Root,
    'throw' => false,
];

if ($r2Url !== '') {
    $r2['url'] = $r2Url;
}

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application. Just store away!
    |
    */

    'default' => env('FILESYSTEM_DISK', env('FILESYSTEM_DRIVER', 'public')),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Here you may configure as many filesystem "disks" as you wish, and you
    | may even configure multiple disks of the same driver. Defaults have
    | been setup for each driver as an example of the required options.
    |
    | Supported Drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app'),
        ],

        // Disco de uploads público. Quando o R2 está configurado ele aponta
        // para o bucket (é o mesmo disco "r2" abaixo), então tanto
        // Storage::disk() quanto Storage::disk('public') leem e gravam no
        // mesmo lugar. Sem R2 configurado, cai no disco local (dev).
        'public' => $r2Enabled
            ? $r2
            : [
                'driver' => 'local',
                'root' => storage_path('app/public'),
                'url' => env('APP_URL').'/storage',
                'visibility' => 'public',
            ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
        ],

        'r2' => $r2,

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];

<?php
declare(strict_types=1);

return [
    'root' => dirname(__DIR__),
    'upload_root' => dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads',
    'max_upload_bytes' => 5 * 1024 * 1024,
    'max_documentation_upload_bytes' => 10 * 1024 * 1024,
    'max_documentation_photos' => 25,
    'session_name' => 'portal_kua_session',
    'timezone' => 'Asia/Jakarta',
    'base_url' => getenv('APP_BASE_URL') ?: '/portal-kua-cigeulis',
];

<?php
declare(strict_types=1);

// Set SCHOOL_ENV=production and supply database credentials in the host environment.
$production = getenv('SCHOOL_ENV') === 'production';
return [
    'production' => $production,
    'db_host' => getenv('SCHOOL_DB_HOST') ?: '127.0.0.1',
    'db_port' => (int) (getenv('SCHOOL_DB_PORT') ?: 3306),
    'db_name' => getenv('SCHOOL_DB_NAME') ?: 'shahid_school',
    'db_user' => getenv('SCHOOL_DB_USER') ?: ($production ? '' : 'root'),
    'db_password' => getenv('SCHOOL_DB_PASSWORD') === false ? '' : getenv('SCHOOL_DB_PASSWORD'),
    // Parent registry and child school databases live on this MySQL server.
    // These separate credentials let production runtime use read-only registry access.
    'parent_db_name' => getenv('SCHOOL_PARENT_DB_NAME') ?: 'school_parent',
    'parent_db_user' => getenv('SCHOOL_PARENT_DB_USER') ?: (getenv('SCHOOL_DB_USER') ?: ($production ? '' : 'root')),
    'parent_db_password' => getenv('SCHOOL_PARENT_DB_PASSWORD') === false
        ? (getenv('SCHOOL_DB_PASSWORD') === false ? '' : getenv('SCHOOL_DB_PASSWORD'))
        : getenv('SCHOOL_PARENT_DB_PASSWORD'),
    'parent_admin_hosts' => getenv('SCHOOL_PARENT_ADMIN_HOSTS') ?: ($production ? '' : 'localhost,127.0.0.1,[::1]'),
    // Optional legacy master database on the same server and base URL for its public media.
    'web_master_db' => getenv('SCHOOL_WEB_MASTER_DB') ?: '',
    'web_asset_base' => getenv('SCHOOL_WEB_ASSET_BASE') ?: '',
    'token_hours' => 8,
    'max_upload_bytes' => 10 * 1024 * 1024,
    'timezone' => 'Asia/Dhaka',
];

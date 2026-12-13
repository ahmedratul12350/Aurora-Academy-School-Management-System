<?php
declare(strict_types=1);

// ONE-TIME migration input for installing the parent database.
// After migration, edit schools and domains in parent.php or the parent registry.
// Runtime requests never use this file for routing.
return [
    'shahid' => [
        'label' => 'Shahid High School & College',
        'local_hosts' => ['localhost', '127.0.0.1', '[::1]', 'shahid.localhost'],
        'domains' => getenv('SCHOOL_SHAHID_DOMAINS') ?: 'shahid-school.edu.bd,www.shahid-school.edu.bd',
        'database' => config('db_name'),
        'seed' => 'seed.sql',
        'branding_seed' => 'shahid-branding.sql',
        'campus_seed' => 'shahid-campus.sql',
        'storage' => 'storage', // Existing Shahid uploads stay at their original paths.
    ],
    'aurora' => [
        'label' => 'Aurora Academy',
        'local_hosts' => ['aurora.localhost'],
        'domains' => getenv('SCHOOL_AURORA_DOMAINS') ?: '',
        'database' => getenv('SCHOOL_AURORA_DB_NAME') ?: 'aurora_school',
        'seed' => 'aurora.sql',
        'branding_seed' => 'aurora-branding.sql',
        'campus_seed' => 'aurora-campus.sql',
        'storage' => 'storage/aurora',
    ],
];

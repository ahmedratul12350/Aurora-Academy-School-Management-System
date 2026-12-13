<?php
declare(strict_types=1);

function resolveSchool(): array
{
    $select = 'SELECT s.*, r.database_name,r.storage_path,r.seed_file,r.branding_seed,r.campus_seed
        FROM schools s JOIN parents p ON p.id=s.parent_id
        JOIN school_database_registry r ON r.school_id=s.id ';
    if (PHP_SAPI === 'cli') {
        $row = registryQuery($select.'WHERE s.school_key=? AND s.active=1 AND p.active=1',
            [getenv('SCHOOL_KEY') ?: 'shahid'])->fetch();
    } else {
        $host = requestSchoolHost();
        if ($host === null) { fail(404, 'No school is configured for this hostname.'); }
        $row = registryQuery($select.'JOIN school_domains d ON d.school_id=s.id
            WHERE d.hostname=? AND d.active=1 AND s.active=1 AND p.active=1'
            .(config('production') ? ' AND d.local_only=0' : ''), [$host])->fetch();
    }
    if (!$row) {
        if (PHP_SAPI === 'cli') { throw new RuntimeException('School key is unknown or suspended in the parent registry.'); }
        fail(404, 'No active school is configured for this hostname.');
    }
    return registrySchool($row);
}

function schoolStorage(): string
{
    return ROOT.'/'.config('school')['storage'];
}

function schoolSettings(): array
{
    $school = one('SELECT s.*, b.logo_url, b.motto, b.admission_copy
        FROM settings s JOIN branding b ON b.id=s.id WHERE s.id=1');
    if (!$school) { fail(503, 'Complete setup for this school.'); }
    return $school;
}

<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
require ROOT.'/app/resources.php';
require ROOT.'/app/sample-data.php';
try {
    db()->beginTransaction();
    populateSchoolSamples();
    db()->commit();
    fwrite(STDOUT,"School sample dataset installed. Existing sample runs are skipped.\n");
} catch (Throwable $error) {
    if (db()->inTransaction()) {db()->rollBack();}
    fwrite(STDERR,"Population failed: ".$error->getMessage()."\n");
    exit(1);
}

<?php
$exclude = ['migrations', 'failed_jobs', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks', 'job_batches', 'jobs'];

$tables = DB::select('SHOW TABLES');
$tables = array_map('current', $tables);

$outputDir = __DIR__ . '/table_exports';
if (!is_dir($outputDir)) mkdir($outputDir, 0755, true);

foreach ($tables as $table) {
    if (in_array($table, $exclude)) continue;
    $rows = DB::table($table)->get()->toArray();
    $data = json_encode($rows, JSON_PRETTY_PRINT);
    file_put_contents("{$outputDir}/{$table}.json", $data);
    echo "{$table}: " . count($rows) . " rows\n";
}
echo "\nExported to: {$outputDir}\n";

<?php
// run-migrations.php

require_once 'bootstrap/app.php';

$app = require_once __DIR__.'/bootstrap/app.php';

// Set the console kernel
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

// Run migrations
$statusCode = $kernel->call('migrate', [
    '--force' => true // Skip confirmation prompts
]);

echo "Migration Status Code: " . $statusCode . "\n";
echo "Migration Output:\n";
echo $kernel->output();

// Optional: Run seeders as well
$statusCode = $kernel->call('db:seed', [
    '--force' => true
]);

echo "\nSeeding Status Code: " . $statusCode . "\n";
echo "Seeding Output:\n";
echo $kernel->output();

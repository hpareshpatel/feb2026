<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

use App\ManagedContentPptGenerator;

$inputFile = __DIR__ . '/data/managed-content.json';
$outputFile = __DIR__ . '/output/managed-content-demo.pptx';

if (!file_exists($inputFile)) {
    fwrite(STDERR, "Input file not found: {$inputFile}\n");
    exit(1);
}

$json = file_get_contents($inputFile);
if ($json === false) {
    fwrite(STDERR, "Unable to read managed content file.\n");
    exit(1);
}

$managedContent = json_decode($json, true);
if (!is_array($managedContent)) {
    fwrite(STDERR, "Invalid JSON in managed content file.\n");
    exit(1);
}

$generator = new ManagedContentPptGenerator();
$generator->generate($managedContent, $outputFile);

echo "PPT generated at: {$outputFile}\n";

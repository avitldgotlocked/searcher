<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$autoload = $root . '/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Run composer install first.\n");
    exit(1);
}

require $autoload;

$templatePath = $root . '/opensearch.xml.example';
$outputPath = $root . '/public/opensearch.xml';
$template = file_get_contents($templatePath);
if ($template === false || $template === '') {
    fwrite(STDERR, "Missing opensearch.xml.example\n");
    exit(1);
}

$host = (string) (getenv('SEARCHER_HOST') ?: \Searcher\OpenSearch::PLACEHOLDER);
$written = file_put_contents($outputPath, \Searcher\OpenSearch::document($host, $template));
if ($written === false) {
    fwrite(STDERR, "Could not write public/opensearch.xml\n");
    exit(1);
}

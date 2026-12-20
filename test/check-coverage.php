<?php

declare(strict_types=1);

const MINIMUM_COVERAGE = 80;

$metrics = simplexml_load_file(dirname(__DIR__) . '/runtime/coverage.xml')->project->metrics;
$coverage = 100 * (int) $metrics['coveredstatements'] / (int) $metrics['statements'];

printf("Unit coverage: %.2f%% (minimum: %d%%)\n", $coverage, MINIMUM_COVERAGE);

exit($coverage < MINIMUM_COVERAGE ? 1 : 0);

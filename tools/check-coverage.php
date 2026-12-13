<?php

declare(strict_types=1);

const MINIMUM_PERCENT = 80.0;

$report = $argv[1] ?? 'coverage/clover.xml';
$xml = simplexml_load_file($report);
if ($xml === false) {
    fwrite(STDERR, "Cannot read {$report}\n");
    exit(2);
}

$metrics = $xml->project->metrics;
$statements = (int) $metrics['statements'];
$covered = (int) $metrics['coveredstatements'];
$percent = $statements === 0 ? 100.0 : $covered * 100 / $statements;

printf("Domain + Application coverage: %.1f%% (minimum %.1f%%)\n", $percent, MINIMUM_PERCENT);
exit($percent >= MINIMUM_PERCENT ? 0 : 1);

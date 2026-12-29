<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

interface TimeReportWriter
{
    public function contentType(): string;

    public function extension(): string;

    public function render(TimeReport $report): string;
}

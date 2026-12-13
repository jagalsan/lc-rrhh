<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

final class ExportedFile
{
    public function __construct(public readonly string $filename, public readonly string $contentType, public readonly string $content)
    {
    }
}

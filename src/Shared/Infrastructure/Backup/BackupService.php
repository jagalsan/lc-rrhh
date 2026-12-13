<?php

declare(strict_types=1);

namespace LaCochera\Shared\Infrastructure\Backup;

use DateTimeImmutable;
use RuntimeException;

final class BackupService
{
    public const KEEP_LATEST = 14;
    private const FILE_PREFIX = 'lc-horarios-';
    private const FILE_SUFFIX = '.sql.gz';

    public function __construct(private readonly DatabaseDumper $dumper, private readonly string $directory)
    {
    }

    /** @return string path of the new backup */
    public function run(DateTimeImmutable $now): string
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new RuntimeException("Cannot create backup directory {$this->directory}.");
        }
        $path = $this->directory . '/' . self::FILE_PREFIX . $now->format('Ymd-His') . self::FILE_SUFFIX;
        $out = gzopen($path, 'wb9');
        if ($out === false) {
            throw new RuntimeException("Cannot write {$path}.");
        }
        $this->dumper->dump($out);
        gzclose($out);
        chmod($path, 0600);
        $this->prune();

        return $path;
    }

    private function prune(): void
    {
        $files = glob($this->directory . '/' . self::FILE_PREFIX . '*' . self::FILE_SUFFIX) ?: [];
        sort($files);
        foreach (array_slice($files, 0, max(0, count($files) - self::KEEP_LATEST)) as $old) {
            unlink($old);
        }
    }
}

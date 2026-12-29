<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserRepository;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\TimeTracking\Domain\TimeEntryQueries;
use LaCochera\TimeTracking\Domain\TimeReportBuilder;
use LaCochera\TimeTracking\Domain\TimeReportWriter;

final class ExportTimeReport
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly TimeEntryQueries $queries,
        private readonly Clock $clock,
    ) {
    }

    /** @throws NotAuthorizedException */
    public function execute(User $viewer, int $userId, LocalDate $from, LocalDate $to, TimeReportWriter $writer): ExportedFile
    {
        if ($viewer->id !== $userId && !$viewer->isAdmin()) {
            throw new NotAuthorizedException();
        }
        $person = $viewer->id === $userId ? $viewer : $this->users->get($userId);
        $report = TimeReportBuilder::build($person->name, $this->queries->betweenDates([$userId], $from, $to), $from, $to, $this->clock->now());
        $filename = sprintf('registro-jornada-%s-%s-%s.%s', $person->username, $from->toString(), $to->toString(), $writer->extension());

        return new ExportedFile($filename, $writer->contentType(), $writer->render($report));
    }
}

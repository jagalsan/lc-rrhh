<?php

declare(strict_types=1);

namespace LaCochera\Bootstrap;

use LaCochera\Absences\Application\AbsencePlanner;
use LaCochera\Absences\Application\BuildAnnualAbsenceReport;
use LaCochera\Absences\Application\CancelAbsence;
use LaCochera\Absences\Application\CloseOpenAbsence;
use LaCochera\Absences\Application\DecideAbsence;
use LaCochera\Absences\Application\GetVacationBalance;
use LaCochera\Absences\Application\ListAbsences;
use LaCochera\Absences\Application\ManageAbsenceTypes;
use LaCochera\Absences\Application\ManageHolidays;
use LaCochera\Absences\Application\RecordAbsenceForUser;
use LaCochera\Absences\Application\RequestAbsence;
use LaCochera\Absences\Application\ResolveAbsenceCancellation;
use LaCochera\Absences\Infrastructure\MailAbsenceNotifier;
use LaCochera\Absences\Infrastructure\PdoAbsenceRepository;
use LaCochera\Absences\Infrastructure\PdoAbsenceTypeRepository;
use LaCochera\Absences\Infrastructure\PdoHolidayRepository;
use LaCochera\Absences\Presentation\AbsenceController;
use LaCochera\Absences\Presentation\AdminAbsenceController;
use LaCochera\Calendar\Application\GetTeamCalendar;
use LaCochera\Calendar\Infrastructure\PdoCalendarQueries;
use LaCochera\Calendar\Presentation\CalendarController;
use LaCochera\Identity\Application\AcceptPrivacyNotice;
use LaCochera\Identity\Application\ChangePassword;
use LaCochera\Identity\Application\ListUsers;
use LaCochera\Identity\Application\LogIn;
use LaCochera\Identity\Application\RequestPasswordReset;
use LaCochera\Identity\Application\SaveUser;
use LaCochera\Identity\Application\SendAccessLink;
use LaCochera\Identity\Application\SetPasswordFromToken;
use LaCochera\Identity\Infrastructure\InitialUsersSeeder;
use LaCochera\Identity\Infrastructure\MailAccessLinkNotifier;
use LaCochera\Identity\Infrastructure\NativePasswordHasher;
use LaCochera\Identity\Infrastructure\PdoAuthTokens;
use LaCochera\Identity\Infrastructure\PdoLoginAttemptLog;
use LaCochera\Identity\Infrastructure\PdoUserRepository;
use LaCochera\Identity\Infrastructure\RandomTokenGenerator;
use LaCochera\Identity\Presentation\AccessController;
use LaCochera\Identity\Presentation\AuthController;
use LaCochera\Identity\Presentation\PeopleController;
use LaCochera\Identity\Presentation\SessionAuthenticator;
use LaCochera\Notifications\Application\ListNotifications;
use LaCochera\Notifications\Application\MarkNotificationsRead;
use LaCochera\Notifications\Application\RunNotificationChecks;
use LaCochera\Notifications\Application\SaveNotificationSettings;
use LaCochera\Notifications\Infrastructure\PdoNotificationRepository;
use LaCochera\Notifications\Infrastructure\PdoSettingsRepository;
use LaCochera\Notifications\Infrastructure\PdoWorkdayChecks;
use LaCochera\Notifications\Presentation\NotificationController;
use LaCochera\Projects\Application\BuildCapacityReport;
use LaCochera\Projects\Application\BuildProjectReport;
use LaCochera\Projects\Application\ListAllocations;
use LaCochera\Projects\Application\ManageProjects;
use LaCochera\Projects\Application\ManageServices;
use LaCochera\Projects\Application\SaveAllocation;
use LaCochera\Projects\Infrastructure\PdoAllocationRepository;
use LaCochera\Projects\Infrastructure\PdoProjectRepository;
use LaCochera\Projects\Infrastructure\PdoServiceRepository;
use LaCochera\Projects\Presentation\AdminProjectController;
use LaCochera\Projects\Presentation\AllocationController;
use LaCochera\Shared\Domain\Mailer;
use LaCochera\Shared\Infrastructure\Config;
use LaCochera\Shared\Infrastructure\DatabaseConnection;
use LaCochera\Shared\Infrastructure\Mail\FileMailer;
use LaCochera\Shared\Infrastructure\Mail\LoggingMailer;
use LaCochera\Shared\Infrastructure\Mail\PhpMailerMailer;
use LaCochera\Shared\Infrastructure\Migration\MigrationRunner;
use LaCochera\Shared\Infrastructure\PdoTransaction;
use LaCochera\Shared\Infrastructure\SystemClock;
use LaCochera\Shared\Presentation\AdminRequestsController;
use LaCochera\Shared\Presentation\HomeController;
use LaCochera\Shared\Presentation\Http\Csrf;
use LaCochera\Shared\Presentation\Http\FormResponder;
use LaCochera\Shared\Presentation\Http\Session;
use LaCochera\Shared\Presentation\Http\View;
use LaCochera\Shared\Presentation\MigrateController;
use LaCochera\TimeTracking\Application\AuditedEntryWriter;
use LaCochera\TimeTracking\Application\ClockIn;
use LaCochera\TimeTracking\Application\ClockOut;
use LaCochera\TimeTracking\Application\CorrectionRequests;
use LaCochera\TimeTracking\Application\CorrectTimeEntry;
use LaCochera\TimeTracking\Application\DecideTimeEntry;
use LaCochera\TimeTracking\Application\EndBreak;
use LaCochera\TimeTracking\Application\ExportTimeReport;
use LaCochera\TimeTracking\Application\GetClockStatus;
use LaCochera\TimeTracking\Application\GetTimeSummary;
use LaCochera\TimeTracking\Application\ListTimeIncidents;
use LaCochera\TimeTracking\Application\RegisterPastWorkday;
use LaCochera\TimeTracking\Application\ReviewTimeEntries;
use LaCochera\TimeTracking\Application\SaveWeekEntry;
use LaCochera\TimeTracking\Application\StartBreak;
use LaCochera\TimeTracking\Infrastructure\PdoAuditLog;
use LaCochera\TimeTracking\Infrastructure\PdoCorrectionRepository;
use LaCochera\TimeTracking\Infrastructure\PdoTimeEntryRepository;
use LaCochera\TimeTracking\Presentation\AdminTimeController;
use LaCochera\TimeTracking\Presentation\TimeController;
use PDO;

/** Composition root: the only place that knows which implementation backs each interface. */
final class Application
{
    private readonly PDO $pdo;
    private readonly SystemClock $clock;
    private readonly NativePasswordHasher $hasher;
    private readonly PdoUserRepository $users;
    private readonly PdoTimeEntryRepository $timeEntries;
    private readonly PdoAuditLog $audit;
    private readonly PdoCorrectionRepository $correctionRepository;
    private readonly PdoAbsenceRepository $absences;
    private readonly PdoAbsenceTypeRepository $absenceTypes;
    private readonly PdoHolidayRepository $holidays;
    private readonly MailAbsenceNotifier $absenceNotifier;
    private readonly Mailer $mailer;
    private readonly PdoAuthTokens $authTokens;
    private readonly PdoProjectRepository $projects;
    private readonly PdoServiceRepository $services;
    private readonly PdoAllocationRepository $allocations;
    private readonly PdoNotificationRepository $notifications;
    private readonly PdoSettingsRepository $settings;
    private readonly PdoWorkdayChecks $workdayChecks;
    private readonly AbsenceBackedNonWorkingDays $nonWorkingDays;
    private readonly Session $session;
    private readonly Csrf $csrf;
    private readonly View $view;
    private readonly FormResponder $forms;
    private readonly SessionAuthenticator $authenticator;

    public function __construct(private readonly string $rootDir, private readonly Config $config)
    {
        $this->pdo = DatabaseConnection::create($config);
        $this->clock = new SystemClock();
        $this->hasher = new NativePasswordHasher();
        $this->users = new PdoUserRepository($this->pdo, $this->clock);
        $this->timeEntries = new PdoTimeEntryRepository($this->pdo);
        $this->audit = new PdoAuditLog($this->pdo);
        $this->correctionRepository = new PdoCorrectionRepository($this->pdo);
        $this->absences = new PdoAbsenceRepository($this->pdo);
        $this->absenceTypes = new PdoAbsenceTypeRepository($this->pdo);
        $this->holidays = new PdoHolidayRepository($this->pdo);
        $this->mailer = $this->createMailer();
        $this->authTokens = new PdoAuthTokens($this->pdo);
        $this->projects = new PdoProjectRepository($this->pdo);
        $this->services = new PdoServiceRepository($this->pdo);
        $this->allocations = new PdoAllocationRepository($this->pdo);
        $this->notifications = new PdoNotificationRepository($this->pdo);
        $this->settings = new PdoSettingsRepository($this->pdo);
        $this->workdayChecks = new PdoWorkdayChecks($this->pdo);
        $this->absenceNotifier = new MailAbsenceNotifier($this->mailer, $this->users, $this->users, $this->absenceTypes, $this->baseUrl());
        $this->nonWorkingDays = new AbsenceBackedNonWorkingDays($this->holidays, $this->absences);
        $this->session = new Session();
        $this->csrf = new Csrf($this->session);
        $this->view = new View($rootDir . '/templates', $rootDir . '/public', $this->csrf, $this->session);
        $this->forms = new FormResponder($this->session);
        $this->authenticator = new SessionAuthenticator($this->session, $this->users);
    }

    public function view(): View
    {
        return $this->view;
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function session(): Session
    {
        return $this->session;
    }

    public function csrf(): Csrf
    {
        return $this->csrf;
    }

    public function authenticator(): SessionAuthenticator
    {
        return $this->authenticator;
    }

    public function migrationRunner(): MigrationRunner
    {
        return new MigrationRunner($this->pdo, $this->rootDir . '/database/migrations', $this->rootDir . '/database/seed.sql');
    }

    public function initialUsersSeeder(): InitialUsersSeeder
    {
        return new InitialUsersSeeder($this->pdo, $this->hasher, $this->clock, $this->config);
    }

    public function authController(): AuthController
    {
        return new AuthController(
            new LogIn($this->users, $this->hasher, new PdoLoginAttemptLog($this->pdo), $this->clock),
            new ChangePassword($this->users, $this->users, $this->hasher),
            $this->authenticator,
            $this->session,
            $this->view,
        );
    }

    public function accessController(): AccessController
    {
        return new AccessController(
            new RequestPasswordReset($this->users, $this->authTokens, new RandomTokenGenerator(), $this->accessLinkNotifier(), new PdoLoginAttemptLog($this->pdo), $this->clock),
            new SetPasswordFromToken($this->authTokens, $this->users, $this->hasher, $this->clock),
            new AcceptPrivacyNotice($this->users, $this->clock),
            $this->view,
            $this->forms,
            $this->session,
        );
    }

    public function homeController(): HomeController
    {
        return new HomeController(
            $this->getClockStatus(),
            $this->getTimeSummary(),
            new GetVacationBalance($this->absenceTypes, $this->absences),
            $this->listAbsences(),
            $this->reviewTimeEntries(),
            $this->correctionRequests(),
            $this->timeEntries,
            $this->clock,
            $this->view,
        );
    }

    public function timeController(): TimeController
    {
        $writer = $this->entryWriter();

        return new TimeController(
            new ClockIn($this->timeEntries, $writer, $this->clock),
            new ClockOut($this->timeEntries, $writer, $this->clock),
            new StartBreak($this->timeEntries, $writer, $this->clock),
            new EndBreak($this->timeEntries, $writer, $this->clock),
            new RegisterPastWorkday($this->timeEntries, $writer, $this->clock),
            $this->getTimeSummary(),
            $this->reviewTimeEntries(),
            new ExportTimeReport($this->users, $this->timeEntries, $this->clock),
            $this->correctionRequests(),
            $this->timeEntries,
            new SaveWeekEntry($this->timeEntries, $this->correctionRepository, $writer, $this->clock),
            $this->clock,
            $this->view,
            $this->forms,
        );
    }

    public function adminTimeController(): AdminTimeController
    {
        $writer = $this->entryWriter();

        return new AdminTimeController(
            new DecideTimeEntry($this->timeEntries, $writer, $this->clock),
            new CorrectTimeEntry($this->timeEntries, $writer, $this->clock),
            $this->correctionRequests(),
            $this->getTimeSummary(),
            new ListTimeIncidents($this->users, $this->timeEntries, $this->nonWorkingDays, $this->clock),
            new ListUsers($this->users),
            $this->clock,
            $this->view,
            $this->forms,
        );
    }

    public function absenceController(): AbsenceController
    {
        return new AbsenceController(
            new RequestAbsence($this->absencePlanner(), $this->absences, $this->absenceNotifier),
            new CancelAbsence($this->absences, $this->absenceNotifier, $this->clock),
            $this->listAbsences(),
            new GetVacationBalance($this->absenceTypes, $this->absences),
            $this->clock,
            $this->view,
            $this->forms,
            $this->session,
        );
    }

    public function adminAbsenceController(): AdminAbsenceController
    {
        return new AdminAbsenceController(
            new DecideAbsence($this->absences, $this->absenceNotifier, $this->clock),
            new ResolveAbsenceCancellation($this->absences, $this->absenceNotifier, $this->clock),
            new RecordAbsenceForUser($this->users, $this->absencePlanner(), $this->absences, $this->absenceNotifier),
            new CloseOpenAbsence($this->absences, $this->absenceTypes, $this->holidays),
            new ManageAbsenceTypes($this->absenceTypes),
            new ManageHolidays($this->holidays),
            new BuildAnnualAbsenceReport($this->users, $this->absences),
            new ListUsers($this->users),
            $this->clock,
            $this->view,
            $this->forms,
            $this->session,
        );
    }

    public function calendarController(): CalendarController
    {
        return new CalendarController(
            new GetTeamCalendar(new PdoCalendarQueries($this->pdo), $this->holidays),
            new ListUsers($this->users),
            $this->listAbsences(),
            $this->view,
        );
    }

    public function peopleController(): PeopleController
    {
        $links = new SendAccessLink($this->users, $this->authTokens, new RandomTokenGenerator(), $this->accessLinkNotifier(), $this->users, $this->clock);

        return new PeopleController(new ListUsers($this->users), new SaveUser($this->users), $links, $this->view, $this->forms);
    }

    public function adminRequestsController(): AdminRequestsController
    {
        return new AdminRequestsController($this->listAbsences(), $this->reviewTimeEntries(), $this->correctionRequests(), new ListUsers($this->users), $this->view);
    }

    public function allocationController(): AllocationController
    {
        return new AllocationController(
            new SaveAllocation($this->allocations, $this->projects, $this->services, $this->clock),
            new ListAllocations($this->allocations),
            new ManageProjects($this->projects),
            new ManageServices($this->services),
            $this->clock,
            $this->view,
            $this->forms,
        );
    }

    public function adminProjectController(): AdminProjectController
    {
        return new AdminProjectController(
            new ManageProjects($this->projects),
            new ManageServices($this->services),
            new BuildProjectReport($this->allocations, $this->projects),
            new BuildCapacityReport($this->users, $this->allocations, $this->absences),
            $this->clock,
            $this->view,
            $this->forms,
        );
    }

    public function notificationController(): NotificationController
    {
        return new NotificationController(
            new ListNotifications($this->notifications),
            new MarkNotificationsRead($this->notifications, $this->clock),
            new SaveNotificationSettings($this->settings),
            $this->view,
            $this->forms,
        );
    }

    public function notificationChecks(): RunNotificationChecks
    {
        return new RunNotificationChecks(
            $this->workdayChecks,
            $this->notifications,
            $this->settings,
            $this->mailer,
            $this->clock,
            $this->baseUrl(),
        );
    }

    public function migrateController(): MigrateController
    {
        $seeder = $this->initialUsersSeeder();

        return new MigrateController(
            $this->migrationRunner(),
            static function (?string $initialPassword) use ($seeder): void {
                $seeder->seed($initialPassword);
            },
            $this->config->get('MIGRATE_TOKEN'),
        );
    }

    private function accessLinkNotifier(): MailAccessLinkNotifier
    {
        return new MailAccessLinkNotifier($this->mailer, $this->baseUrl());
    }

    private function baseUrl(): string
    {
        return rtrim($this->config->get('APP_URL'), '/');
    }

    private function createMailer(): Mailer
    {
        if ($this->config->isLocal() && $this->config->get('MAIL_HOST') === '') {
            return new FileMailer($this->rootDir . '/storage/logs/mail.log');
        }

        return new LoggingMailer(new PhpMailerMailer($this->config), $this->pdo, $this->clock);
    }

    private function entryWriter(): AuditedEntryWriter
    {
        return new AuditedEntryWriter($this->timeEntries, $this->audit, new PdoTransaction($this->pdo));
    }

    private function correctionRequests(): CorrectionRequests
    {
        return new CorrectionRequests($this->timeEntries, $this->correctionRepository, $this->entryWriter(), $this->audit, $this->clock);
    }

    private function getClockStatus(): GetClockStatus
    {
        return new GetClockStatus($this->timeEntries, $this->clock);
    }

    private function getTimeSummary(): GetTimeSummary
    {
        return new GetTimeSummary($this->users, $this->timeEntries, $this->nonWorkingDays, $this->clock);
    }

    private function reviewTimeEntries(): ReviewTimeEntries
    {
        return new ReviewTimeEntries($this->timeEntries, $this->timeEntries, $this->audit, $this->users, $this->correctionRepository);
    }

    private function listAbsences(): ListAbsences
    {
        return new ListAbsences($this->absences, $this->absenceTypes);
    }

    private function absencePlanner(): AbsencePlanner
    {
        return new AbsencePlanner($this->absenceTypes, $this->absences, $this->absences, $this->holidays, $this->clock);
    }
}

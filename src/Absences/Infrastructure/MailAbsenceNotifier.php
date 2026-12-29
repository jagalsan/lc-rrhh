<?php

declare(strict_types=1);

namespace LaCochera\Absences\Infrastructure;

use LaCochera\Absences\Domain\Absence;
use LaCochera\Absences\Domain\AbsenceNotifier;
use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Absences\Domain\AbsenceTypeRepository;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserAdministration;
use LaCochera\Identity\Domain\UserRepository;
use LaCochera\Shared\Domain\EmailMessage;
use LaCochera\Shared\Domain\Mailer;

final class MailAbsenceNotifier implements AbsenceNotifier
{
    public function __construct(
        private readonly Mailer $mailer,
        private readonly UserRepository $users,
        private readonly UserAdministration $administration,
        private readonly AbsenceTypeRepository $types,
        private readonly string $baseUrl,
    ) {
    }

    public function requested(Absence $absence): void
    {
        $this->toAdmins($absence, 'absence_requested', 'Nueva solicitud de ausencia', 'ha pedido una ausencia');
    }

    public function cancellationRequested(Absence $absence): void
    {
        $this->toAdmins($absence, 'absence_cancellation', 'Petición de cancelación de ausencia', 'pide cancelar una ausencia ya aprobada');
    }

    public function decided(Absence $absence): void
    {
        $person = $this->users->get($absence->userId);
        $outcome = match ($absence->status) {
            AbsenceStatus::Approved => 'aprobada',
            AbsenceStatus::Rejected => 'rechazada',
            AbsenceStatus::Cancelled => 'cancelada',
            AbsenceStatus::Pending => 'pendiente',
        };
        $note = $absence->decisionNote === '' ? '' : "\nNota: {$absence->decisionNote}";
        $body = "Hola {$person->name},\n\nTu ausencia ({$this->describe($absence)}) ha quedado {$outcome}.{$note}\n\nPuedes verla en {$this->baseUrl}/absences\n\nLa Cochera Horarios";
        $this->mailer->send(new EmailMessage($person->email, "Tu ausencia ha sido {$outcome}", $body, 'absence_decided', $person->id));
    }

    private function toAdmins(Absence $absence, string $template, string $subject, string $verb): void
    {
        $person = $this->users->get($absence->userId);
        foreach ($this->administration->all() as $admin) {
            if (!$admin->isAdmin() || !$admin->active || $admin->id === $person->id) {
                continue;
            }
            $this->mailer->send(new EmailMessage($admin->email, $subject, $this->adminBody($admin, $person, $absence, $verb), $template, $admin->id));
        }
    }

    private function adminBody(User $admin, User $person, Absence $absence, string $verb): string
    {
        return "Hola {$admin->name},\n\n{$person->name} {$verb}: {$this->describe($absence)}.\n\nRevísala en {$this->baseUrl}/admin/requests\n\nLa Cochera Horarios";
    }

    private function describe(Absence $absence): string
    {
        $end = $absence->range->end === null ? 'sin fecha de fin' : $absence->range->end->display();

        return $this->types->get($absence->typeId)->name . ', del ' . $absence->range->start->display() . ' al ' . $end;
    }
}

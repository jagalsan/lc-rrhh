<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation\Http;

use DateTimeImmutable;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\TimeTracking\Domain\Duration;

final class View
{
    private const LAYOUT = 'layout/main';

    private string $currentPath = '/';

    /** @var array<string, string>|null */
    private ?array $oldInput = null;

    public function __construct(
        private readonly string $templatesDir,
        private readonly string $publicDir,
        private readonly Csrf $csrf,
        private readonly Session $session,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], ?User $user = null, string $title = 'La Cochera Horarios'): Response
    {
        $this->oldInput ??= $this->pullOldInput();
        $content = $this->capture($template, $data + ['user' => $user]);
        $page = $this->capture(self::LAYOUT, [
            'content' => $content,
            'user' => $user,
            'title' => $title,
            'flashes' => $this->session->pullFlashes(),
        ]);

        return new Response($page, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function csrfField(): string
    {
        return '<input type="hidden" name="' . Csrf::FIELD . '" value="' . $this->e($this->csrf->token()) . '">';
    }

    public function old(string $key, string $default = ''): string
    {
        return $this->oldInput[$key] ?? $default;
    }

    /** @return string short weekday name, e.g. "mar" */
    public function weekday(LocalDate $date): string
    {
        return ['lun', 'mar', 'mié', 'jue', 'vie', 'sáb', 'dom'][$date->isoWeekday() - 1];
    }

    public function date(?LocalDate $date): string
    {
        return $date === null ? '' : $date->display();
    }

    public function dateTime(?DateTimeImmutable $moment): string
    {
        return $moment === null ? '' : $moment->format('d/m/Y H:i');
    }

    public function time(?DateTimeImmutable $moment): string
    {
        return $moment === null ? '' : $moment->format('H:i');
    }

    public function icon(string $name): string
    {
        return '<svg class="icon" aria-hidden="true" focusable="false"><use href="' . $this->e($this->asset('/assets/icons.svg')) . '#' . $this->e($name) . '"/></svg>';
    }

    /** Appends a content hash so a CDN or browser can never serve a stale copy after a deploy. */
    public function asset(string $path): string
    {
        $file = $this->publicDir . $path;

        return is_file($file) ? $path . '?v=' . substr((string) md5_file($file), 0, 10) : $path;
    }

    public function isCurrent(string $path): bool
    {
        return $path === '/' ? $this->currentPath === '/' : str_starts_with($this->currentPath, $path);
    }

    public function isCurrentExact(string $path): bool
    {
        return $this->currentPath === $path;
    }

    public function setCurrentPath(string $path): void
    {
        $this->currentPath = $path;
    }

    /** Status pill; the colour carries meaning but the text always says it too. */
    public function badge(\UnitEnum $status): string
    {
        $tone = match ($status->name) {
            'Approved', 'Closed' => 'ok',
            'Pending', 'PendingApproval', 'Open' => 'warn',
            'Rejected', 'Cancelled' => 'bad',
            default => 'neutral',
        };

        return '<span class="badge badge--' . $tone . '">' . $this->e($this->label($status)) . '</span>';
    }

    public function initials(string $name): string
    {
        return mb_strtoupper(mb_substr(trim($name), 0, 1));
    }

    public function label(\UnitEnum $value): string
    {
        return \LaCochera\Shared\Presentation\Labels::of($value);
    }

    public function minutes(int $minutes): string
    {
        return Duration::format($minutes);
    }

    public function euros(int $cents): string
    {
        return number_format($cents / 100, 2, ',', '.') . ' €';
    }

    public function days(float $days): string
    {
        return rtrim(rtrim(number_format($days, 1, ',', ''), '0'), ',');
    }

    public function flag(bool $condition, string $attribute): string
    {
        return $condition ? $attribute : '';
    }

    /** @param array<string, scalar|null> $query */
    public function url(string $path, array $query = []): string
    {
        $query = array_filter($query, static fn ($value): bool => $value !== null && $value !== '');

        return $path . ($query === [] ? '' : '?' . http_build_query($query));
    }

    /** @param array<string, mixed> $data */
    public function partial(string $template, array $data = []): string
    {
        return $this->capture($template, $data);
    }

    /** @return array<string, string> */
    private function pullOldInput(): array
    {
        $old = $this->session->pull(FormResponder::OLD_INPUT_KEY);

        return is_array($old) ? array_filter($old, 'is_string') : [];
    }

    /** @param array<string, mixed> $data */
    private function capture(string $template, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $this->templatesDir . '/' . $template . '.php';

        return (string) ob_get_clean();
    }
}

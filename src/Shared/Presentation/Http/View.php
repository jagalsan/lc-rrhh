<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation\Http;

use LaCochera\Identity\Domain\User;

final class View
{
    private const LAYOUT = 'layout/main';

    public function __construct(
        private readonly string $templatesDir,
        private readonly Csrf $csrf,
        private readonly Session $session,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], ?User $user = null, string $title = 'La Cochera Horarios'): Response
    {
        $content = $this->capture($template, $data);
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

    /** @param array<string, mixed> $data */
    private function capture(string $template, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require $this->templatesDir . '/' . $template . '.php';

        return (string) ob_get_clean();
    }
}

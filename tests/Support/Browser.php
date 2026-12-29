<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use CurlHandle;
use RuntimeException;

/** A tiny cookie-keeping HTTP client for end-to-end tests. */
final class Browser
{
    private CurlHandle $curl;
    private string $cookies;
    public int $status = 0;
    public string $body = '';
    public string $path = '';

    public function __construct(private readonly string $baseUrl)
    {
        $this->cookies = tempnam(sys_get_temp_dir(), 'lc-cookies-') ?: throw new RuntimeException('No temp file.');
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_COOKIEJAR => $this->cookies,
            CURLOPT_COOKIEFILE => $this->cookies,
            CURLOPT_TIMEOUT => 20,
        ]);
    }

    public function __destruct()
    {
        unlink($this->cookies);
    }

    public function get(string $path): self
    {
        curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        curl_setopt($this->curl, CURLOPT_URL, $this->url($path));

        return $this->run();
    }

    /** @param array<string, string> $fields */
    public function post(string $path, array $fields = []): self
    {
        curl_setopt($this->curl, CURLOPT_POST, true);
        curl_setopt($this->curl, CURLOPT_URL, $this->url($path));
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, http_build_query($fields));

        return $this->run();
    }

    /**
     * Loads a page and submits a form on it, adding the CSRF token the page carries.
     *
     * @param array<string, string> $fields
     */
    public function submit(string $formPage, string $action, array $fields = []): self
    {
        $this->get($formPage);
        preg_match('/name="_csrf" value="([0-9a-f]+)"/', $this->body, $match);

        return $this->post($action, ['_csrf' => $match[1] ?? ''] + $fields);
    }

    public function sees(string $text): bool
    {
        return str_contains(html_entity_decode($this->body, ENT_QUOTES), $text);
    }

    /** @return non-empty-string */
    private function url(string $path): string
    {
        $url = $this->baseUrl . $path;

        return $url !== '' ? $url : throw new RuntimeException('Empty URL.');
    }

    private function run(): self
    {
        $body = curl_exec($this->curl);
        $this->body = is_string($body) ? $body : '';
        $this->status = (int) curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        $this->path = (string) parse_url((string) curl_getinfo($this->curl, CURLINFO_EFFECTIVE_URL), PHP_URL_PATH);

        return $this;
    }
}

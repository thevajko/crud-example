<?php

namespace Tests\Support;

/**
 * A simple browser for the tests: it sends HTTP requests to the application, keeps the cookies (the session) and
 * remembers the CSRF token from the last page. It does not follow redirects, so the tests can check them.
 */
class Browser
{
    private \CurlHandle $curl;
    private ?string $csrfToken = null;

    public function __construct(private readonly string $baseUrl)
    {
        $this->curl = curl_init();
        curl_setopt_array($this->curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEFILE => '',       // cookies only in memory, each Browser has its own session
            CURLOPT_TIMEOUT => 10,
        ]);
    }

    /**
     * Sends a GET request, e.g. get('?c=post&a=edit&id=5').
     */
    public function get(string $query): HttpResult
    {
        return $this->send('GET', $query);
    }

    /**
     * Sends a form by POST. The CSRF token from the last page is added, unless the fields contain their own _token
     * (a test of a wrong token) or $withToken is false (a test of a missing token).
     *
     * @param array<string, mixed> $fields
     */
    public function post(string $query, array $fields = [], bool $withToken = true): HttpResult
    {
        if ($withToken && !array_key_exists('_token', $fields)) {
            if ($this->csrfToken === null) {
                throw new \LogicException('No CSRF token yet: open a page with a form first.');
            }
            $fields['_token'] = $this->csrfToken;
        }
        return $this->send('POST', $query, $fields);
    }

    /**
     * Logs in like a user: opens the login form, sends it and opens the list of posts (the CSRF token changes after
     * the login).
     */
    public function login(string $login, string $password): void
    {
        $this->get('?c=auth&a=login');
        $result = $this->post('?c=auth&a=login', ['username' => $login, 'password' => $password, 'submit' => '']);
        if ($result->status !== 302) {
            throw new \RuntimeException("Login of '$login' failed (status {$result->status}).");
        }
        $this->get('?c=post');
    }

    /**
     * @param array<string, mixed>|null $fields
     */
    private function send(string $method, string $query, ?array $fields = null): HttpResult
    {
        curl_setopt($this->curl, CURLOPT_URL, $this->baseUrl . $query);
        if ($method === 'POST') {
            curl_setopt($this->curl, CURLOPT_POST, true);
            curl_setopt($this->curl, CURLOPT_POSTFIELDS, http_build_query($fields ?? []));
        } else {
            curl_setopt($this->curl, CURLOPT_HTTPGET, true);
        }

        $response = curl_exec($this->curl);
        if ($response === false) {
            throw new \RuntimeException("$method $query failed: " . curl_error($this->curl));
        }
        $headerSize = curl_getinfo($this->curl, CURLINFO_HEADER_SIZE);
        $headers = substr($response, 0, $headerSize);
        $body = substr($response, $headerSize);
        $location = preg_match('/^Location:\s*(.+)$/mi', $headers, $match) ? trim($match[1]) : null;

        // The CSRF token of the session (every page of a logged-in user contains it in the logout form)
        if (preg_match('/name="_token" value="([0-9a-f]+)"/', $body, $match)) {
            $this->csrfToken = $match[1];
        }
        return new HttpResult(curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE), $body, $location);
    }
}

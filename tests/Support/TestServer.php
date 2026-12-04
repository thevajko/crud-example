<?php

namespace Tests\Support;

/**
 * The application running in the built-in web server of PHP (php -S), so the tests can send real HTTP requests
 * to it, the same as a browser. The whole application runs: the router, authorize(), the check of the HTTP method
 * and the CSRF token, the controllers, the views and the error handler.
 */
class TestServer
{
    /** @var resource|null */
    private $process = null;
    private string $logFile;
    private string $baseUrl;

    /**
     * Starts the server on a free port.
     *
     * @param array<string, string> $environment Variables of the environment for the application (e.g. the database).
     */
    public function __construct(array $environment)
    {
        $port = self::freePort();
        $this->baseUrl = "http://127.0.0.1:$port/";
        $this->logFile = tempnam(sys_get_temp_dir(), 'vaiicko-server-');
        $root = dirname(__DIR__, 2);

        // The real environment is kept (PATH...), the given variables are added. APP_DEBUG=false: the application
        // runs as on a public server, an error must not show any details.
        $env = array_merge(getenv(), ['APP_DEBUG' => 'false'], $environment);
        // xdebug.mode=off: Xdebug (if installed) would slow down every request by trying to connect to a debugger
        $command = [PHP_BINARY, '-d', 'xdebug.mode=off', '-S', "127.0.0.1:$port", '-t', $root . '/public'];
        $this->process = proc_open(
            $command,
            [0 => ['pipe', 'r'], 1 => ['file', $this->logFile, 'a'], 2 => ['file', $this->logFile, 'a']],
            $pipes,
            $root . '/public',
            $env
        );
        if (!is_resource($this->process)) {
            throw new \RuntimeException('The built-in PHP server cannot be started.');
        }
        fclose($pipes[0]);
        $this->waitUntilReady($port);
    }

    /**
     * The URL of the application, e.g. "http://127.0.0.1:8123/".
     */
    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * The output of the server (requests and PHP errors), useful when a test fails.
     */
    public function getLog(): string
    {
        return (string)file_get_contents($this->logFile);
    }

    /**
     * Stops the server.
     */
    public function stop(): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process);
            proc_close($this->process);
        }
        $this->process = null;
        @unlink($this->logFile);
    }

    public function __destruct()
    {
        $this->stop();
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int)substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        return $port;
    }

    private function waitUntilReady(int $port): void
    {
        for ($i = 0; $i < 100; $i++) {
            $connection = @fsockopen('127.0.0.1', $port, $errorCode, $errorMessage, 0.1);
            if ($connection !== false) {
                fclose($connection);
                return;
            }
            usleep(50_000);
        }
        $log = $this->getLog();
        $this->stop();
        throw new \RuntimeException("The built-in PHP server did not start:\n" . $log);
    }
}

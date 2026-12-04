<?php

namespace Tests\Support;

/**
 * The response of the application to a request of Browser.
 */
class HttpResult
{
    /**
     * @param int $status The HTTP status code, e.g. 200, 302, 403.
     * @param string $body The body of the response (HTML).
     * @param string|null $location The target of a redirect (the Location header), null if it is not a redirect.
     */
    public function __construct(
        public readonly int $status,
        public readonly string $body,
        public readonly ?string $location = null,
    ) {
    }
}

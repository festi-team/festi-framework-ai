<?php

namespace AI\Services\OpenAI\Transport;

use AI\Exceptions\AIServiceException;

/**
 * Interface for HTTP transport layer.
 * Handles sending HTTP requests to the API.
 */
interface IHttpTransport
{
    /**
     * Build a full URL for the API endpoint.
     *
     * @param string $endpoint API endpoint path
     * @return string Full URL
     */
    public function buildUrl(string $endpoint): string;

    /**
     * Send an HTTP request.
     *
     * @param string $endpoint API endpoint path
     * @param array $headers HTTP headers
     * @param array|null $data Request data (for POST requests)
     * @param string $method HTTP method (GET, POST, etc.)
     * @return array Decoded JSON response
     * @throws AIServiceException If request fails
     */
    public function send(string $endpoint, array $headers, ?array $data = null, string $method = 'GET'): array;
}

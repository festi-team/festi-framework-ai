<?php

namespace AI\Utils\Transport;

use AI\Config\IAIConfig;
use AI\Exceptions\AIServiceException;

/**
 * cURL-based HTTP transport implementation.
 */
class CurlTransport implements IHttpTransport
{
    private const HTTP_STATUS_OK       = 200;
    private const HTTP_STATUS_REDIRECT = 300;

    private IAIConfig $_config;
    private ?string $_baseUrl;

    /**
     * Initialize cURL transport with configuration.
     *
     * @param IAIConfig $config
     * @param string|null $baseUrl Optional base URL override (used when config endpoint is null)
     */
    public function __construct(IAIConfig $config, ?string $baseUrl = null)
    {
        $this->_config = $config;
        $this->_baseUrl = $baseUrl;
    }

    /**
     * Build a full URL for the API endpoint.
     *
     * @param string $endpoint
     * @return string
     */
    public function buildUrl(string $endpoint): string
    {
        $base = $this->_config->getEndpoint() ?? $this->_baseUrl;

        if (empty($base)) {
            throw new AIServiceException('No API endpoint configured', '');
        }

        return rtrim($base, '/').'/'.ltrim($endpoint, '/');
    }

    /**
     * Send an HTTP request using cURL.
     *
     * @param string $endpoint
     * @param array $headers
     * @param array|null $data
     * @param string $method
     * @return array
     * @throws AIServiceException
     */
    public function send(string $endpoint, array $headers, ?array $data = null, string $method = 'GET'): array
    {
        $url = $this->buildUrl($endpoint);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->_config->getTimeout());

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            $json = json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);

            if ($json === false) {
                throw new AIServiceException(
                    sprintf('Failed to encode request data to JSON: %s', json_last_error_msg()),
                    $url
                );
            }

            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new AIServiceException(sprintf('cURL error during request: %s', $url), $url, 0, $error);
        }

        curl_close($ch);

        if ($httpCode < static::HTTP_STATUS_OK || $httpCode >= static::HTTP_STATUS_REDIRECT || !$response) {
            $decodedResponse = json_decode($response, true);
            $responseMessage = $decodedResponse['error']['message'] ?? 'Unknown error';
            throw new AIServiceException(
                sprintf('Failed to process request: %s', $url),
                $url,
                $httpCode,
                $responseMessage
            );
        }

        $decoded = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new AIServiceException(
                sprintf('Failed to decode JSON response: %s', json_last_error_msg()),
                $url,
                $httpCode
            );
        }

        return $decoded;
    }
}

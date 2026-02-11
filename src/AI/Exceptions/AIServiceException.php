<?php

namespace AI\Exceptions;

use Exception;
use Throwable;

class AIServiceException extends Exception
{
    private int $httpCode;
    private ?string $apiError;
    private string $endpoint;

    public function __construct(
        string $message,
        string $endpoint,
        int $httpCode = 0,
        ?string $apiError = null,
        ?Throwable $previous = null
    )
    {
        $this->httpCode = $httpCode;
        $this->apiError = $apiError;
        $this->endpoint = $endpoint;

        $detailedMessage = $message;
        $detailedMessage .= " [Endpoint: $endpoint]";
        if ($httpCode) {
            $detailedMessage .= " [HTTP Code: $httpCode]";
        }
        if ($apiError) {
            $detailedMessage .= " [API Error: $apiError]";
        }

        parent::__construct($detailedMessage, $httpCode, $previous);
    }

    public function getHttpCode(): int
    {
        return $this->httpCode;
    }

    public function getApiError(): ?string
    {
        return $this->apiError;
    }

    public function getEndpoint(): string
    {
        return $this->endpoint;
    }
}

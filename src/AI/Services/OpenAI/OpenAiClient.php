<?php


namespace AI\Services\OpenAI;

use AI\Config\IAIConfig;
use AI\Exceptions\AIServiceException;
use AI\Response\AIAnswer;
use AI\Response\AiResponse;
use AI\Response\Metadata;
use AI\Response\Usage;
use AI\Services\OpenAI\Extractor\IDocumentExtractor;
use AI\Services\OpenAI\Extractor\SimpleTextExtractor;
use Throwable;

class OpenAiClient implements IOpenAiClient
{
    private IAIConfig $config;
    private array $_documentExtractors = [];
    private bool $_useDefaultExtractor = true;

    public function __construct(IAIConfig $config)
    {
        $this->config = $config;
        $this->registerDocumentExtractor(new SimpleTextExtractor());
    }

    public function buildUrl(string $endpoint): string
    {
        return rtrim($this->config->getEndpoint(), '/').'/'.ltrim($endpoint, '/');
    }

    public function request(string $endpoint, array $headers, ?array $data = null, string $method = 'GET'): array
    {
        $url = $this->buildUrl($endpoint);

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->config->getTimeout());

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            throw new AIServiceException("cURL error during request", $url, 0, $error);
        }

        curl_close($ch);

        if ($httpCode !== 200 || !$response) {
            $decodedResponse = json_decode($response, true);
            $responseMessage = $decodedResponse['error']['message'] ?? 'Unknown error';
            throw new AIServiceException("Failed to process request", $url, $httpCode, $responseMessage);
        }

        return json_decode($response, true);
    }

    private function _isImageFile(string $mimeType, string $extension): bool
    {
        $extension = strtolower($extension);
        $imageMimeTypes = ['image/jpeg','image/jpg','image/png','image/gif','image/webp','image/bmp'];
        $imageExtensions = ['jpeg','jpg','png','gif','webp','bmp'];
        return in_array($mimeType, $imageMimeTypes) || in_array($extension, $imageExtensions);
    }

    private function _isDocumentFile(string $mimeType, string $extension): bool
    {
        $extension = strtolower($extension);
        $documentMimeTypes = [
            'application/pdf',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/msword',
            'text/plain',
            'text/csv',
            'text/xml',
            'application/xml',
            'application/json',
            'text/markdown',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];
        $documentExtensions = ['pdf','docx','doc','txt','csv','json','xml','md','markdown','log','ini','conf','yaml','yml','xls','xlsx'];
        return in_array($mimeType, $documentMimeTypes) || in_array($extension, $documentExtensions);
    }

    /**
     * Register a document extractor.
     *
     * @param IDocumentExtractor $extractor The extractor to register
     * @return self For method chaining
     */
    public function registerDocumentExtractor(IDocumentExtractor $extractor): self
    {
        $this->_documentExtractors[] = $extractor;
        return $this;
    }

    /**
     * Register multiple document extractors.
     *
     * @param array $extractors Array of IDocumentExtractor instances
     * @return self For method chaining
     */
    public function registerDocumentExtractors(array $extractors): self
    {
        foreach ($extractors as $extractor) {
            if ($extractor instanceof IDocumentExtractor) {
                $this->registerDocumentExtractor($extractor);
            }
        }
        return $this;
    }

    /**
     * Disable the default extractor and remove it from registered extractors.
     *
     * @return self For method chaining
     */
    public function disableDefaultExtractor(): self
    {
        $this->_useDefaultExtractor = false;
        $this->_documentExtractors = array_filter(
            $this->_documentExtractors,
            function ($extractor)
            {
                return !($extractor instanceof SimpleTextExtractor);
            }
        );
        return $this;
    }

    /**
     * Enable the default extractor and add it if not present.
     *
     * @return self For method chaining
     */
    public function enableDefaultExtractor(): self
    {
        $this->_useDefaultExtractor = true;
        if (!$this->_hasExtractorOfType(SimpleTextExtractor::class)) {
            $this->registerDocumentExtractor(new SimpleTextExtractor());
        }
        return $this;
    }

    /**
     * Clear all registered document extractors and disable default extractor.
     *
     * @return self For method chaining
     */
    public function clearDocumentExtractors(): self
    {
        $this->_documentExtractors = [];
        $this->_useDefaultExtractor = false;
        return $this;
    }

    /**
     * Find an extractor that supports the given file type.
     *
     * @param string $mimeType MIME type of the file
     * @param string $extension File extension
     * @return IDocumentExtractor|null The first matching extractor, or null if none found
     */
    private function _findExtractorFor(string $mimeType, string $extension): ?IDocumentExtractor
    {
        foreach ($this->_documentExtractors as $extractor) {
            if ($extractor->supports($mimeType, $extension)) {
                return $extractor;
            }
        }
        return null;
    }

    /**
     * Check if an extractor of the given class is already registered.
     *
     * @param string $className Fully qualified class name
     * @return bool True if an extractor of this type is registered
     */
    private function _hasExtractorOfType(string $className): bool
    {
        foreach ($this->_documentExtractors as $extractor) {
            if (get_class($extractor) === $className) {
                return true;
            }
        }
        return false;
    }

    public function getModels(): array
    {
        $endpoint = "models";
        $headers = [
            "Authorization: Bearer ".$this->config->getApiKey(),
            "Content-Type: application/json",
        ];

        return $this->request($endpoint, $headers);
    }

    public function chatCompletions(array $messages, string $model, array $files = []): AIResponse
    {
        $endpoint = "chat/completions";
        $headers = [
            "Authorization: Bearer ".$this->config->getApiKey(),
            "Content-Type: application/json",
        ];

        if (!empty($files)) {
            $enhancedMessages = array_map(function ($message) use ($files) {
                $contentParts = [['type' => 'text', 'text' => $message['content']]];

                foreach ($files as $filePath) {
                    if (!file_exists($filePath)) {
                        throw new AIServiceException("File not found", $filePath);
                    }

                    $fileData = base64_encode(file_get_contents($filePath));
                    $mimeType = mime_content_type($filePath);
                    $extension = pathinfo($filePath, PATHINFO_EXTENSION);
                    $extension = strtolower($extension);

                    if ($this->_isImageFile($mimeType, $extension)) {
                        $contentParts[] = [
                            'type' => 'image_url',
                            'image_url' => [
                                'url' => "data:{$mimeType};base64,{$fileData}"
                            ]
                        ];
                    } elseif ($this->_isDocumentFile($mimeType, $extension)) {
                        $extractor = $this->_findExtractorFor($mimeType, $extension);

                        if ($extractor === null) {
                            $errorMessage = $this->_useDefaultExtractor
                                ? "No document extractor registered for this file type. The default extractor supports: txt, csv, json, xml, md. For PDF/DOCX, please register appropriate extractors."
                                : "Please register a DocumentExtractor that supports {$extension} files.";
                            throw new AIServiceException($errorMessage, $filePath, 0, "File type: {$mimeType}, Extension: {$extension}");
                        }

                        try {
                            $extractedText = $extractor->extract($filePath, $mimeType, $extension);
                            $basename = basename($filePath);
                            $contentParts[0]['text'] .= "\n\n--- Content from {$basename} ---\n{$extractedText}";
                        } catch (Throwable $e) {
                            $extractorClass = get_class($extractor);
                            throw new AIServiceException(
                                "Document text extraction failed: {$e->getMessage()}",
                                $filePath,
                                0,
                                "File type: {$mimeType}, Extension: {$extension}, Extractor: {$extractorClass}"
                            );
                        }
                    } else {
                        throw new AIServiceException("Unsupported file type: {$mimeType}", $filePath);
                    }
                }

                return [
                    'role' => $message['role'],
                    'content' => $contentParts,
                ];
            }, $messages);
        } else {
            $enhancedMessages = $messages;
        }

        $data = [
            'model' => $model,
            'messages' => $enhancedMessages,
        ];

        $response = $this->request($endpoint, $headers, $data, 'POST');

        $answers = array_map(
            fn($choice) => new AIAnswer(
                $choice['index'],
                $choice['message']['content'] ?? '',
                $choice['message']['role'] ?? '',
                $choice['finish_reason'] ?? null
            ),
            $response['choices'] ?? []
        );

        $usage = isset($response['usage']) ? new Usage(
            $response['usage']['prompt_tokens'] ?? 0,
            $response['usage']['completion_tokens'] ?? 0,
            $response['usage']['total_tokens'] ?? 0
        ) : null;

        $metadata = new Metadata(
            $response['created'] ?? null,
            $response['system_fingerprint'] ?? null
        );

        return new AIResponse(
            $response['id'] ?? '',
            $response['model'] ?? '',
            $answers,
            $usage,
            $metadata
        );
    }
}

## 1.1.0 — 2026-03-19

### Changes

#### Open Source Release
- Add MIT license (VARTEQ, Inc.), CONTRIBUTING.md, and update README with license metadata
- Remove internal `.skills` submodule before open-source publish

#### Features
- Add support for document file processing (TXT, CSV, JSON, XML, Markdown, PDF, images)
- Add extensible `DocumentTextExtractorRegistry` with `SimpleTextExtractor` and `PdfExtractor`
- Add `IDocumentExtraction` interface and `registerDocumentExtractors` method for type-safe extractor registration
- Add support for structured output
- Add support for `max_tokens` parameter across providers
- Add cost/usage tracking in AI responses
- Add `ClaudeService` with `ClaudeClient` and Messages API support
- Add `OpenAIClient` chat completions with file attachment support
- Add secure PDF sending as base64 fallback for complex PDFs

#### Improvements
- Refactor transport layer into dedicated `CurlTransport` class
- Refactor request/response into dedicated classes per provider
- Add error logging for PDF extraction failure
- Enforce private method/field naming convention (underscore prefix)
- Code style and static analysis fixes (PHPCS, Phan)

#### Testing
- Add PHPUnit test suite with full coverage for Claude and OpenAI services

### Test results
- PHPUnit: 43/43 passed

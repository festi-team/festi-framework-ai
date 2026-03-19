# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

PHP 8.0+ library (`festi-team/festi-framework-ai`) providing a unified interface for multiple AI providers: OpenAI, Claude/Anthropic, and Ollama. Package is installed via `composer require festi-team/festi-framework-ai`.

## Common Commands

```bash
# Install dependencies
composer install

# Run all tests
./vendor/bin/phpunit -c tests/phpunit.xml

# Run a single test file
./vendor/bin/phpunit -c tests/phpunit.xml tests/AI/Services/ClaudeServiceTest.php

# Run a single test method
./vendor/bin/phpunit -c tests/phpunit.xml --filter testMethodName

# Code style check (PHPCS)
./vendor/bin/phpcs --standard=./.phan/ruleset.xml -d memory_limit=1024M --extensions=php ./src/

# Static analysis (Phan)
./vendor/bin/phan
```

## Architecture

### Core Pattern: IAIConnection

All AI services implement `IAIConnection` with three methods: `connect()`, `ask(IPrompt $prompt)`, `disconnect()`. Each service delegates to a provider-specific client.

```
IAIConnection (interface)
├── OpenAIService  → OpenAIClient
├── ClaudeService  → ClaudeClient
└── OllamaService  → OllamaClient
```

### Key Namespaces (PSR-4: `AI\` → `src/AI/`)

- **`AI\Config\`** — `AIConfig` (implements `IAIConfig`) holds model, apiKey, endpoint, timeout, maxTokens
- **`AI\Prompt\`** — `Prompt` (implements `IPrompt`) with fluent API: `addCondition()`, `setTemplate()`, `setRole()`, `addSnippet()`, `setResultFormat()`, `addFile()`
- **`AI\Response\`** — Unified response: `AIResponse` → `AIAnswer[]` + `Usage` + `Metadata`
- **`AI\Services\{Provider}\`** — Provider-specific clients, messages, requests, responses
- **`AI\Utils\Transport\`** — `CurlTransport` (implements `IHttpTransport`)
- **`AI\Utils\Extractor\`** — Registry-based document extraction (`IDocumentExtractor` interface, `DocumentTextExtractorRegistry`, `IDocumentExtraction`)

### Document Processing

Extensible extractor system registered in `DocumentTextExtractorRegistry`. Default extractors: `SimpleTextExtractor` (txt, csv, json, xml, md, etc.) and `PdfExtractor` (requires `smalot/pdfparser`).

**Custom Extractors:**
- Implement `IDocumentExtractor` interface
- Register with client via `registerDocumentExtractor()` method
- Clients supporting document extraction implement `IDocumentExtraction` interface for type-safe capability checking

**Example:**
```php
if ($client instanceof IDocumentExtraction) {
    $client->registerDocumentExtractor(new CustomDocxExtractor());
}
```

## Code Conventions

- **Interfaces prefixed with `I`**: `IAIConnection`, `IPrompt`, `IHttpTransport`
- **Private fields prefixed with underscore**: `$_config`, `$_client`
- **Brace style**: BSD/Allman (opening brace on new line)
- **Indentation**: Spaces only (no tabs)
- **Line length**: Max 120 characters
- **Full type declarations**: Parameter types, return types, nullable (`?string`), union types (`string|array`)
- **One class per file**, matching filename

## Validation

After making changes, always run PHPCS and Phan to catch code style and type errors before committing:

```bash
./vendor/bin/phpcs --standard=./.phan/ruleset.xml -d memory_limit=1024M --extensions=php ./src/
./vendor/bin/phan
```

## CI Pipeline (GitLab)

Three jobs run on `php8` runners after `composer install`:
1. `code_style_check` — PHPCS with `.phan/ruleset.xml`
2. `static_code_analysis` — Phan
3. `unit_tests` — PHPUnit

## Custom Skills (`.skills/`)

The `.skills/` directory is a git submodule containing reusable Claude Code skills. Each subdirectory has a `SKILL.md` with frontmatter and instructions. Available skills:

- **festi-validate** — Run phpcs, phan, and phpunit quality checklist
- **festi-code-review** — RAG-powered code review against Festi standards
- **festi-rag-search** — Search the Festi RAG knowledge base by natural language query
- **festi-send-to-review** — Prepare and create a GitLab MR for review
- **make-release** — Create a release: merge, tag, and push

When a task matches a skill, read the corresponding `.skills/<skill-name>/SKILL.md` and follow its instructions.

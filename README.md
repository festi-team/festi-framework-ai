# Festi AI


## TODO

- [ ] Add support [Function Calling](https://platform.openai.com/docs/guides/function-calling)


## Usage

```php
$prompt = (new Prompt())
    ->addCondition("What is the capital of France?")
    ->addCondition("Please provide a brief explanation.");


$modelId = "gpt-3.5-turbo";
$apiKey = "sk-proj-XXX";
$orgId = "org-XXX";

$config = new AIConfig($modelId, $apiKey, $orgId);

var_dump($config);

$connector = new OpenAIService($config, new OpenAIClient($config));

$connector->connect();

$response = $connector->ask($prompt);
var_dump($response->getAnswer()->getContent());

$config = new AiConfig(
    modelId: 'phi3:latest',
    apiKey: null, // No API key for local setup
    endpoint: 'http://localhost:11434/v1/'
);


$connector = new OllamaService($config, new OllamaClient($config));

$connector->connect();

$response = $connector->ask($prompt);
var_dump($response->getAnswer()->getContent());

```

### Load and save a prompt to a JSON file

```php
$prompt = new Prompt();
$prompt->addCondition("Fix the following code style issues:")
    ->addCondition("- Do not change business logic.")
    ->setTemplate("Here are the conditions:\n{conditions}\n{snippets}")
    ->setRole("Developer")
    ->setResultFormat("Code output only");

// Save to file
$prompt->saveToFile('prompt.json');

// Load from file
$loadedPrompt = Prompt::loadFromFile('prompt.json');
echo $loadedPrompt;
```

### Image Recognition with AI

Example of using AI to extract data from an image.

```php
class BillProcessor
{
    private string $imagesDir;
    private string $processedDir;
    private string $dataDir;
    private OpenAIService $aiService;
    private ImageManager $imageManager;
    private Writer $csvWriter;

    public function __construct(
        private string $projectRoot,
        private array $config
    ) {
        $this->imagesDir = $projectRoot . 'bills/images/';
        $this->processedDir = $projectRoot . 'bills/processed/';
        $this->dataDir = $projectRoot . 'bills/data/';
        
        $this->initializeServices();
    }

    private function initializeServices(): void
    {
        // Initialize AI Service
        $aiConfig = new AIConfig(
            $this->config['ai']['model_id'] ?? 'gpt-4-vision-preview',
            $this->config['ai']['api_key'],
            $this->config['ai']['org_id']
        );
        $this->aiService = new OpenAIService($aiConfig, new OpenAIClient($aiConfig));
        $this->aiService->connect();

        // Initialize Image Manager
        $this->imageManager = new ImageManager(['driver' => 'gd']);

        // Initialize CSV Writer
        $this->csvWriter = Writer::createFromPath($this->dataDir . 'bills.csv', 'a+');
        $this->csvWriter->insertOne(['id', 'date', 'amount', 'category', 'image_path', 'processed_date']);
    }

    public function processBill(string $imagePath): array
    {
        // Generate unique ID
        $id = uniqid('bill_');
        
        // Process image
        $image = $this->imageManager->make($imagePath);
        $processedPath = $this->processedDir . $id . '.jpg';
        $image->save($processedPath);

        // Extract data using AI
        $extractedData = $this->extractDataFromImage($imagePath);

        // Save to CSV
        $this->saveToCsv([
            'id' => $id,
            'date' => $extractedData['date'],
            'amount' => $extractedData['amount'],
            'category' => $extractedData['category'],
            'image_path' => $processedPath,
            'processed_date' => date('Y-m-d H:i:s')
        ]);

        return $extractedData;
    }

    private function extractDataFromImage(string $imagePath): array
    {
        $prompt = (new Prompt())
            ->addCondition("Extract the following information from this bill image:")
            ->addCondition("1. Date of the bill")
            ->addCondition("2. Total amount")
            ->addCondition("3. Category (from the following list: " . implode(', ', $GLOBALS['categories']) . ")")
            ->setResultFormat("Return the data in JSON format with keys: date, amount, category")
            ->addFile($imagePath);

        $response = $this->aiService->ask($prompt);
        return json_decode($response->getAnswer()->getContent(), true);
    }

    public function processAllBills(): array
    {
        $results = [];
        $files = glob($this->imagesDir . '*.{jpg,jpeg,png}', GLOB_BRACE);
        
        foreach ($files as $file) {
            try {
                $result = $this->processBill($file);
                $results[] = [
                    'file' => basename($file),
                    'status' => 'success',
                    'data' => $result
                ];
            } catch (\Exception $e) {
                $results[] = [
                    'file' => basename($file),
                    'status' => 'error',
                    'error' => $e->getMessage()
                ];
            }
        }
        
        return $results;
    }
}
```

Usage:
```php
// Initialize processor
$processor = new BillProcessor(
    PROJECT_ROOT,
    [
        'ai' => [
            'model_id' => 'gpt-4-vision-preview',
            'api_key' => $GLOBALS['config']['ai']['api_key'],
            'org_id' => $GLOBALS['config']['ai']['org_id']
        ]
    ]
);

// Process a single bill
$result = $processor->processBill('bills/images/example_bill.jpg');

// Process all bills in directory
$results = $processor->processAllBills();
```

### Document File Processing

The `OpenAIClient` supports processing various document file types through an extensible extractor system. By default, text-based files (TXT, CSV, JSON, XML, Markdown, etc.) are automatically supported. For PDF and DOCX files, you can register optional extractors.

#### Default Text Extractor

The `SimpleTextExtractor` is automatically registered and supports common text file formats:

- **Extensions**: `txt`, `csv`, `json`, `xml`, `md`, `markdown`, `log`, `ini`, `conf`, `yaml`, `yml`
- **MIME Types**: `text/plain`, `text/csv`, `application/json`, `text/xml`, `application/xml`, `text/markdown`, `text/x-log`

Text files work immediately without any configuration:

```php
use AI\Config\AIConfig;
use AI\Services\OpenAIService;
use AI\Services\OpenAI\OpenAIClient;
use AI\Prompt\Prompt;

$config = new AIConfig($modelId, $apiKey, $orgId);
$client = new OpenAIClient($config);
$service = new OpenAIService($config, $client);
$service->connect();

// Process a text file - works automatically!
$prompt = (new Prompt())
    ->addCondition("Summarize the content of this file:")
    ->addFile('document.txt'); // or .csv, .json, .xml, .md, etc.

$response = $service->ask($prompt);
echo $response->getAnswer()->getContent();
```

#### Custom Extractors for PDF and DOCX

For PDF and DOCX files, you need to install optional dependencies and register extractors:

**1. Install optional dependencies:**

```bash
# For PDF files
composer require smalot/pdfparser

# For DOCX files
composer require phpoffice/phpword
```

**2. Register extractors:**

```php
use AI\Services\OpenAI\Extractor\PdfExtractor;
use AI\Services\OpenAI\Extractor\DocxExtractor;

$client = new OpenAIClient($config);

// Register PDF extractor
$client->registerDocumentExtractor(new PdfExtractor());

// Register DOCX extractor
$client->registerDocumentExtractor(new DocxExtractor());

// Or register both at once
$client->registerDocumentExtractors([
    new PdfExtractor(),
    new DocxExtractor()
]);

$service = new OpenAIService($config, $client);
$service->connect();

// Now PDF and DOCX files work!
$prompt = (new Prompt())
    ->addCondition("Extract key points from this document:")
    ->addFile('report.pdf'); // or .docx

$response = $service->ask($prompt);
```

#### Mixing Images and Documents

You can mix images and document files in the same request:

```php
$prompt = (new Prompt())
    ->addCondition("Compare the information in the image with the document:")
    ->addFile('screenshot.png')  // Image file
    ->addFile('report.pdf');     // Document file

$response = $service->ask($prompt);
```

#### Advanced Usage

**Disable default extractor:**

```php
$client = new OpenAIClient($config);
$client->disableDefaultExtractor();

// Now only custom extractors will be used
$client->registerDocumentExtractor(new PdfExtractor());
```

**Re-enable default extractor:**

```php
$client->enableDefaultExtractor();
```

**Clear all extractors:**

```php
$client->clearDocumentExtractors();
```

**Create custom extractors:**

Implement the `IDocumentExtractor` interface:

```php
use AI\Services\OpenAI\Extractor\IDocumentExtractor;

class CustomExtractor implements IDocumentExtractor
{
    public function extract(string $filePath, string $mimeType, string $extension): string
    {
        // Your extraction logic here
        return $extractedText;
    }

    public function isSupportFileType(string $mimeType, string $extension): bool
    {
        // Return true if this extractor handles the file type
        return $extension === 'custom' || $mimeType === 'application/custom';
    }
}

// Register it
$client->registerDocumentExtractor(new CustomExtractor());
```

**Custom extractors with new extensions:**

Custom extractors automatically work with any file extension, even if it's not in the default `FileTypeChecker` list. The system checks for registered extractors first before validating against the default document types.

**Extractor priority:**

Extractors are checked in registration order. The first extractor that returns `true` from `isSupportFileType()` will be used. Register more specific extractors before general ones.

#### Error Handling

If no extractor is found for a document file, you'll get a clear error message:

- If default extractor is enabled: "No document extractor registered for this file type. The default extractor supports: txt, csv, json, xml, md."
- If default extractor is disabled: "Please register a DocumentExtractor that supports {extension} files."

If extraction fails, the error includes details about the file type, MIME type, and extractor class used.

#### Supported File Types

**Images** (automatically supported):
- `jpeg`, `jpg`, `png`, `gif`, `webp`, `bmp`

**Documents** (default extractor supports):
- `txt`, `csv`, `json`, `xml`, `md`, `markdown`, `log`, `ini`, `conf`, `yaml`, `yml`
- `pdf`, `docx`, `doc`, `xls`, `xlsx` (require custom extractors)

**Custom file types:**
- Any file type can be supported by registering a custom extractor. The system will automatically route files to your custom extractor even if the extension is not in the default list.


### Ollama

```
ollama list

ollama restart

ollama run phi3
```


```

curl http://localhost:11434/v1/models

curl -X POST http://localhost:11434/v1/completions \
    -H "Content-Type: application/json" \
    -d '{
        "model": "phi3:latest",
        "prompt": "What is the capital of France?"
    }'

```

# Dify PHP SDK

This is the PHP SDK for the Dify API, which allows you to easily integrate Dify into your PHP applications.

## Requirements

- PHP 7.2 or later
- Guzzle HTTP client library

## Usage

If you want to try the example, you can run `composer install` in this directory.

For an existing project, copy `dify-client.php` into your project and merge the following into `composer.json`, then run `composer install` and `composer dump-autoload`. Keep the dependency requirements aligned with this directory’s `composer.json`.

```json
{
    "require": {
        "guzzlehttp/guzzle": "^7.15.2"
    },
    "autoload": {
        "files": ["path/to/dify-client.php"]
    }
}
```

After installing the SDK, you can use it in your project like this:

```php
<?php

require 'vendor/autoload.php';

$apiKey = 'your-api-key-here';
$conversation_id = null; // Start a new conversation.

$difyClient = new DifyClient($apiKey);

// Self-hosted endpoints keep their full path with or without a trailing slash.
$selfHostedClient = new DifyClient($apiKey, 'https://dify.example.com/dify/v1');

// Create a completion client
$completionClient = new CompletionClient($apiKey);
$response = $completionClient->create_completion_message(array("query" => "Who are you?"), "blocking", "user_id");

// Create a chat client
$chatClient = new ChatClient($apiKey);
$response = $chatClient->create_chat_message(array(), "Who are you?", "user_id", "blocking", $conversation_id);

$fileForVision = [
    [
        "type" => "image",
        "transfer_method" => "remote_url",
        "url" => "your_image_url"
    ]
];

// $fileForVision = [
//     [
//         "type" => "image",
//         "transfer_method" => "local_file",
//         "upload_file_id" => "your_file_id"
//     ]
// ];

// Create a completion client with a vision-capable model
$response = $completionClient->create_completion_message(array("query" => "Describe this image."), "blocking", "user_id", $fileForVision);

// Create a chat client with a vision-capable model
$response = $chatClient->create_chat_message(array(), "Describe this image.", "user_id", "blocking", $conversation_id, $fileForVision);

// File Upload
$fileForUpload = [
    [
        'tmp_name' => '/path/to/file/filename.jpg',
        'name' => 'filename.jpg'
    ]
];
$response = $difyClient->file_upload("user_id", $fileForUpload);
$result = json_decode($response->getBody(), true);
echo 'upload_file_id: ' . $result['id'];

// Fetch application parameters
$response = $difyClient->get_application_parameters("user_id");

// Provide feedback for a message
$response = $difyClient->message_feedback($message_id, $rating, "user_id");

// Other available methods:
// - get_conversation_messages()
// - get_conversations()
// - rename_conversation()
```

Replace 'your-api-key-here' with your actual Dify API key.

## Streaming responses

Pass `streaming` as the response mode to receive a Guzzle response without waiting for
all workflow events to arrive. Read its body incrementally; individual reads may split
an SSE event across chunks.

```php
$workflowClient = new WorkflowClient($apiKey);
$response = $workflowClient->run(array("query" => "hello"), "streaming", "user_id");
$body = $response->getBody();
while (!$body->eof()) {
    echo $body->read(1024);
}
```

Use `blocking` for the complete JSON response.

For text-to-audio, pass `true` to consume audio without buffering the complete response:

```php
$response = $difyClient->text_to_audio("Hello", "user_id", true);
$body = $response->getBody();
while (!$body->eof()) {
    echo $body->read(1024);
}
```

This controls client-side buffering. Whether the server produces audio incrementally
depends on the TTS provider output.

## Empty app inputs

Apps without custom input variables can be called with an empty PHP array:

```php
$response = $chatClient->create_chat_message([], "Hello", "user_id", "blocking");
```

The SDK sends the top-level `inputs` as `{}`, as required by the API, for chat,
completion and workflow requests. Nonempty input maps and nested arrays retain
their values and JSON types.

## Conversation pagination

Pass the final conversation ID from the previous page as the second argument:

```php
$page = json_decode((string) $chatClient->get_conversations("user_id", null, 20)->getBody(), true);
if ($page['has_more'] && $page['data']) {
    $lastConversation = end($page['data']);
    $nextPage = $chatClient->get_conversations("user_id", $lastConversation['id'], 20);
}
```

For compatibility, this argument retains its legacy PHP name `$first_id`, but the
conversation-list request sends the API's `last_id` field. Message history through
`get_conversation_messages()` continues to send `first_id`.

## Knowledge bases

Use `KnowledgeBaseClient` with a **Knowledge API key** from the workspace's Knowledge
API access settings. An app API key is not interchangeable with this key. The client
uses the existing classic Knowledge Service API and returns Guzzle responses, matching
the other PHP clients.

```php
$knowledge = new KnowledgeBaseClient($knowledgeApiKey);

// Optional self-hosted API directory and request timeout in seconds (default: 30).
$knowledge = new KnowledgeBaseClient($knowledgeApiKey, 'https://dify.example.com/dify/v1', 60.0);

$page = json_decode((string) $knowledge->list_datasets([
    'page' => 1,
    'limit' => 20,
    'keyword' => 'Support',
    'tag_ids' => [$firstTagId, $secondTagId],
])->getBody(), true);
```

Query options use the Service API's snake_case names. List filters are encoded as repeated
query keys; `null` options are omitted, while `false`, zero and empty strings are retained.
Request bodies use associative PHP arrays with the fields documented by the Service API.
An empty top-level request map becomes `{}`; nested arrays keep their array type.

### Available operations

| Method | Purpose |
| --- | --- |
| `list_datasets($options = [])` | List and filter knowledge bases. |
| `create_dataset($data)` | Create a knowledge base with indexing settings. |
| `get_dataset($datasetId)` | Read knowledge-base configuration. |
| `update_dataset($datasetId, $data)` | Update knowledge-base settings without overwriting omitted fields. |
| `delete_dataset($datasetId)` | Delete a knowledge base and accept empty success responses. |
| `retrieve($datasetId, $data)` | Retrieve relevant indexed chunks. |
| `create_document_by_text($datasetId, $data)` | Import text documents with chunking settings. |
| `update_document_by_text($datasetId, $documentId, $data)` | Replace or rename existing text documents. |
| `create_document_by_file($datasetId, $file, $data = [])` | Import binary documents with multipart configuration. |
| `update_document_by_file($datasetId, $documentId, $file = null, $data = [])` | Replace file documents or reprocess their settings. |
| `list_documents($datasetId, $options = [])` | Page and filter a knowledge base document inventory. |
| `get_document($datasetId, $documentId, $options = [])` | Read document details with metadata projections. |
| `delete_document($datasetId, $documentId)` | Remove a document and surface archived-document refusal. |
| `get_document_indexing_status($datasetId, $batch)` | Track asynchronous document indexing batches. |
| `update_document_status($datasetId, $action, $documentIds)` | Enable disable archive or unarchive document batches. |
| `create_segments($datasetId, $documentId, $data)` | Add indexed chunks and QA answers to a document. |
| `list_segments($datasetId, $documentId, $options = [])` | Page indexed chunks with multiple status filters. |
| `get_segment($datasetId, $documentId, $segmentId)` | Read an individual indexed chunk. |
| `update_segment($datasetId, $documentId, $segmentId, $data)` | Edit chunk content or change chunk availability. |
| `delete_segment($datasetId, $documentId, $segmentId)` | Remove an obsolete indexed chunk. |

Responses are not decoded or reshaped by the SDK. Inspect `getStatusCode()`, response
headers and `getBody()` directly. Guzzle exceptions retain the service's error response;
the client does not retry calls or automatically request the next page. A caller can
advance `page` after inspecting `has_more` in a list response.

### Create and query a knowledge base

```php
$dataset = json_decode((string) $knowledge->create_dataset([
    'name' => 'Support handbook',
    'indexing_technique' => 'economy',
])->getBody(), true);
$datasetId = $dataset['id'];

// After adding and indexing documents:
$results = json_decode((string) $knowledge->retrieve($datasetId, [
    'query' => 'What is the warranty?',
    'retrieval_model' => ['search_method' => 'keyword_search', 'top_k' => 3],
])->getBody(), true);
```

### Import document text

```php
$ingested = json_decode((string) $knowledge->create_document_by_text($datasetId, [
    'name' => 'Warranty',
    'text' => 'Our warranty lasts two years.',
    'indexing_technique' => 'economy',
    'process_rule' => ['mode' => 'automatic'],
])->getBody(), true);
$documentId = $ingested['document']['id'];
$batch = $ingested['batch'];
```

Document processing is asynchronous. Keep the returned batch identifier to inspect indexing
progress. A name-only text update preserves the service's empty batch for a rename.

### Import a local file

```php
$file = [
    'tmp_name' => '/path/to/manual.pdf',
    'name' => 'manual.pdf',
    'type' => 'application/pdf', // Optional.
];
$response = $knowledge->create_document_by_file($datasetId, $file, [
    'indexing_technique' => 'economy',
    'process_rule' => ['mode' => 'automatic'],
]);
```

Pass a single upload descriptor with `tmp_name` and `name`, as in `$_FILES['file']`.
The SDK reads the file in binary mode, sends its settings as JSON inside multipart form
data, and closes the stream it opens on both success and failure. It does not delete the
caller's file. Settings may be omitted when the service can use the knowledge-base defaults.

To replace a file document, call `update_document_by_file($datasetId, $documentId, $file, $settings)`.
To change its processing settings without replacing the source file, pass `null` as the file.
This uses the current document `PATCH` operation, rather than a deprecated update alias.

### Inspect indexing progress

```php
$progress = json_decode((string) $knowledge->get_document_indexing_status($datasetId, $batch)->getBody(), true);
foreach ($progress['data'] as $document) {
    echo $document['indexing_status'];
}
```

Each call reads one snapshot. The application decides when to poll again and when to stop;
per-document failures remain available in the response.

`update_document_status($datasetId, $action, $documentIds)` accepts `enable`, `disable`,
`archive`, or `un_archive`. It sends the document IDs as one batch and leaves eligibility
and authorization checks to the service.

### Maintain indexed chunks

```php
$response = $knowledge->create_segments($datasetId, $documentId, [
    'segments' => [['content' => 'Our warranty lasts two years.', 'keywords' => ['warranty']]],
]);
$response = $knowledge->list_segments($datasetId, $documentId, [
    'page' => 1,
    'status' => ['completed', 'error'],
]);
$response = $knowledge->update_segment($datasetId, $documentId, $segmentId, [
    'segment' => ['enabled' => false],
]);
```

Chunk updates retain the API's nested `segment` object. Disabling a chunk is a separate
update from editing its content; the service validates allowed combinations.

## License

This SDK is released under the MIT License.

## Tests

After `composer install`, run these commands from this directory:

```sh
php tests/base_url_test.php
php tests/conversation_pagination_test.php
php tests/input_object_test.php
php tests/streaming_test.php
```

The regressions use Guzzle's mock transport and do not contact an API or model provider.

Run the knowledge-client request regressions with:

```sh
for test in tests/knowledge_*_test.php; do php "$test" || exit 1; done
```

These tests retain the real Guzzle request construction and middleware. Only the HTTP
transport is replaced; no knowledge service or model provider is contacted.

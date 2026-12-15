<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

const KNOWLEDGE_DATASET = '11111111-1111-4111-8111-111111111111';
const KNOWLEDGE_DOCUMENT = '22222222-2222-4222-8222-222222222222';
const KNOWLEDGE_SEGMENT = '33333333-3333-4333-8333-333333333333';

function knowledge_same($expected, $actual, $message) {
    $GLOBALS['knowledge_assertions'] = ($GLOBALS['knowledge_assertions'] ?? 0) + 1;
    if ($expected !== $actual) {
        throw new RuntimeException($message . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function knowledge_true($actual, $message) {
    knowledge_same(true, (bool) $actual, $message);
}

/** Replace only the transport: requests still traverse the real Guzzle stack. */
function knowledge_client(array $responses, array &$wire, $base = 'https://dify.example.com/prefix/v1', $timeout = 30.0) {
    if (!class_exists('KnowledgeBaseClient')) {
        throw new RuntimeException('KnowledgeBaseClient is missing from the PHP SDK');
    }
    $wire = [];
    $queue = [];
    foreach ($responses as $response) {
        $queue[] = function ($request, $options) use (&$wire, $response) {
            $GLOBALS['knowledge_requests'] = ($GLOBALS['knowledge_requests'] ?? 0) + 1;
            // Capture bytes while uploaded files are open; the SDK must close them on return.
            $wire[] = [
                'method' => $request->getMethod(),
                'uri' => $request->getUri(),
                'authorization' => $request->getHeaderLine('Authorization'),
                'content_type' => $request->getHeaderLine('Content-Type'),
                'body' => (string) $request->getBody(),
                'timeout' => $options['timeout'],
            ];
            return $response;
        };
    }
    $client = new KnowledgeBaseClient('knowledge-test-key', $base, $timeout);
    $property = new ReflectionProperty(DifyClient::class, 'client');
    if (PHP_VERSION_ID < 80100) {
        $property->setAccessible(true);
    }
    $property->getValue($client)->getConfig('handler')->setHandler(HandlerStack::create(new MockHandler($queue)));
    return $client;
}

function knowledge_request(array $wire, $method, $path) {
    knowledge_same($method, $wire['method'], 'HTTP method');
    knowledge_same('/prefix/v1/' . $path, $wire['uri']->getPath(), 'API directory and resource');
    knowledge_same('Bearer knowledge-test-key', $wire['authorization'], 'Knowledge API authorization');
    knowledge_true($wire['timeout'] > 0 && is_finite($wire['timeout']), 'Request has a finite positive timeout');
}

function knowledge_json(array $wire, array $expected) {
    knowledge_same('application/json', $wire['content_type'], 'JSON request media type');
    $actual = json_decode($wire['body'], true);
    knowledge_same(JSON_ERROR_NONE, json_last_error(), 'Valid request JSON');
    knowledge_same($expected, $actual, 'Request fields and JSON values');
    knowledge_true(is_object(json_decode($wire['body'])), 'Top-level request is an object');
}

/** Keep repeated values visible; PHP parse_str would collapse them. */
function knowledge_query(array $wire) {
    $result = [];
    if ($wire['uri']->getQuery() === '') {
        return $result;
    }
    foreach (explode('&', $wire['uri']->getQuery()) as $pair) {
        $parts = explode('=', $pair, 2);
        $result[rawurldecode($parts[0])][] = isset($parts[1]) ? rawurldecode($parts[1]) : null;
    }
    return $result;
}

function knowledge_multipart(array $wire) {
    knowledge_true(preg_match('/^multipart\/form-data; boundary=([^;]+)$/', $wire['content_type'], $matches), 'Multipart boundary header');
    $boundary = $matches[1];
    knowledge_true(substr($wire['body'], -strlen('--' . $boundary . "--\r\n")) === '--' . $boundary . "--\r\n", 'Multipart closing boundary');
    $parts = [];
    foreach (explode('--' . $boundary, $wire['body']) as $part) {
        if (strpos($part, 'Content-Disposition: form-data;') !== false) {
            $pieces = explode("\r\n\r\n", ltrim($part, "\r\n"), 2);
            knowledge_true(preg_match('/(?:^|;\s*)name="([^"]+)"/', $pieces[0], $name), 'Multipart part name');
            knowledge_true(!isset($parts[$name[1]]), 'Exactly one part per field');
            $parts[$name[1]] = ['headers' => $pieces[0], 'body' => substr($pieces[1], 0, -2)];
        }
    }
    return $parts;
}

function knowledge_upload_streams($path) {
    $count = 0;
    foreach (get_resources('stream') as $stream) {
        $metadata = stream_get_meta_data($stream);
        if (isset($metadata['uri']) && $metadata['uri'] === $path) {
            ++$count;
        }
    }
    return $count;
}

function knowledge_error(callable $operation, $status, $body) {
    try {
        $operation();
        throw new RuntimeException('Expected the service error to propagate');
    } catch (\GuzzleHttp\Exception\RequestException $error) {
        knowledge_same($status, $error->getResponse()->getStatusCode(), 'Error status');
        knowledge_same($body, (string) $error->getResponse()->getBody(), 'Error body');
        knowledge_same('failure-request', $error->getResponse()->getHeaderLine('X-Request-Id'), 'Error request identifier');
    }
}

function knowledge_run($test) {
    $test();
    echo 'PASS ' . $test . ': ' . ($GLOBALS['knowledge_requests'] ?? 0) . ' wire requests, '
        . ($GLOBALS['knowledge_assertions'] ?? 0) . " assertions\n";
}

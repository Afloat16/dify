<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/read-asynchronous-indexing-progress
function test_get_document_indexing_status() {
    $wire = [];
    $body = '{"data":[{"id":"' . KNOWLEDGE_DOCUMENT . '","indexing_status":"error","error":"Provider unavailable","completed_segments":3,"total_segments":8}]}';
    $response = new Response(200, ['X-Request-Id' => 'index-status'], $body);
    $client = knowledge_client([$response], $wire);
    $actual = $client->get_document_indexing_status(KNOWLEDGE_DATASET, '20261215-batch');
    knowledge_same($response, $actual, 'Status and per-document errors preserved');
    knowledge_same($body, (string) $actual->getBody(), 'Indexing response body');
    knowledge_request($wire[0], 'GET', 'datasets/' . KNOWLEDGE_DATASET . '/documents/20261215-batch/indexing-status');
    knowledge_same(1, count($wire), 'No implicit polling or extra API call');
}

knowledge_run('test_get_document_indexing_status');

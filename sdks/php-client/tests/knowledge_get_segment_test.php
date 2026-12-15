<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/read-a-chunk-with-its-document-form
function test_get_segment() {
    $wire = [];
    $response = new Response(200, [], '{"data":{"id":"' . KNOWLEDGE_SEGMENT . '","content":"What is the warranty?","answer":"Two years."},"doc_form":"qa_model"}');
    $client = knowledge_client([$response], $wire);
    knowledge_same($response, $client->get_segment(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT, KNOWLEDGE_SEGMENT), 'Chunk details and QA form');
    knowledge_request($wire[0], 'GET', 'datasets/' . KNOWLEDGE_DATASET . '/documents/' . KNOWLEDGE_DOCUMENT . '/segments/' . KNOWLEDGE_SEGMENT);
    knowledge_same('', $wire[0]['body'], 'Read has no body');
    $body = '{"code":"not_found","message":"Segment not found.","status":404}';
    $client = knowledge_client([new Response(404, ['X-Request-Id' => 'failure-request'], $body)], $wire);
    knowledge_error(function () use ($client) { $client->get_segment(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT, KNOWLEDGE_SEGMENT); }, 404, $body);
    knowledge_same(1, count($wire), 'Missing chunk is not retried');
}

knowledge_run('test_get_segment');

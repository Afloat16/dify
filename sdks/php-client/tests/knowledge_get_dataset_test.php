<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/read-an-individual-knowledge-base
function test_get_dataset() {
    $wire = [];
    $response = new Response(200, ['ETag' => 'dataset-revision'], '{"id":"' . KNOWLEDGE_DATASET . '","description":null}');
    $client = knowledge_client([$response], $wire);
    knowledge_same($response, $client->get_dataset(KNOWLEDGE_DATASET), 'Preserved response and headers');
    knowledge_request($wire[0], 'GET', 'datasets/' . KNOWLEDGE_DATASET);
    knowledge_same([], knowledge_query($wire[0]), 'No unsolicited query options');
    knowledge_same('', $wire[0]['body'], 'No GET payload');
    $body = '{"code":"unauthorized","message":"Access token is invalid","status":401}';
    $client = knowledge_client([new Response(401, ['X-Request-Id' => 'failure-request'], $body)], $wire);
    knowledge_error(function () use ($client) { $client->get_dataset(KNOWLEDGE_DATASET); }, 401, $body);
    knowledge_same(1, count($wire), 'Authentication refusal is returned once');
}

knowledge_run('test_get_dataset');

<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/page-through-chunks-with-several-statuses
function test_list_segments() {
    $wire = [];
    $response = new Response(200, [], '{"data":[],"page":3,"limit":2,"total":4,"has_more":false,"doc_form":"text_model"}');
    $client = knowledge_client([$response, $response], $wire);
    knowledge_same($response, $client->list_segments(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT, ['page' => 3, 'limit' => 2, 'status' => ['completed', 'error'], 'keyword' => '']), 'Chunk page response');
    knowledge_request($wire[0], 'GET', 'datasets/' . KNOWLEDGE_DATASET . '/documents/' . KNOWLEDGE_DOCUMENT . '/segments');
    knowledge_same(['page' => ['3'], 'limit' => ['2'], 'status' => ['completed', 'error'], 'keyword' => ['']], knowledge_query($wire[0]), 'Repeated status values and empty keyword');
    $client->list_segments(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT, ['status' => [], 'keyword' => null]);
    knowledge_same([], knowledge_query($wire[1]), 'Empty optional filters are omitted');
}

knowledge_run('test_list_segments');

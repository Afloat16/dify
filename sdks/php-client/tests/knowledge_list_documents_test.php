<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/page-through-filtered-documents
function test_list_documents() {
    $wire = [];
    $first = new Response(200, [], '{"data":[{"id":"' . KNOWLEDGE_DOCUMENT . '"}],"page":1,"limit":1,"has_more":true}');
    $last = new Response(200, [], '{"data":[],"page":2,"limit":1,"has_more":false}');
    $client = knowledge_client([$first, $last], $wire);
    $data = json_decode((string) $client->list_documents(KNOWLEDGE_DATASET, ['page' => 1, 'limit' => 1, 'keyword' => 'manual', 'status' => 'available'])->getBody(), true);
    knowledge_true($data['has_more'], 'Caller can inspect pagination');
    knowledge_same($last, $client->list_documents(KNOWLEDGE_DATASET, ['page' => $data['page'] + 1, 'limit' => $data['limit'], 'keyword' => '', 'status' => 'available']), 'Next page response');
    knowledge_request($wire[1], 'GET', 'datasets/' . KNOWLEDGE_DATASET . '/documents');
    knowledge_same(['page' => ['2'], 'limit' => ['1'], 'keyword' => [''], 'status' => ['available']], knowledge_query($wire[1]), 'Requested page and empty search filter');
    knowledge_same('', $wire[1]['body'], 'Document list has no JSON body');
}

knowledge_run('test_list_documents');

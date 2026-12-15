<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/change-the-status-of-several-documents
function test_update_document_status() {
    $wire = [];
    $response = new Response(200, [], '{"result":"success"}');
    $client = knowledge_client(array_fill(0, 4, $response), $wire);
    $ids = [0 => KNOWLEDGE_DOCUMENT, 2 => KNOWLEDGE_SEGMENT];
    foreach (['enable', 'disable', 'archive', 'un_archive'] as $index => $action) {
        knowledge_same($response, $client->update_document_status(KNOWLEDGE_DATASET, $action, $ids), 'Batch status result');
        knowledge_request($wire[$index], 'PATCH', 'datasets/' . KNOWLEDGE_DATASET . '/documents/status/' . $action);
        knowledge_json($wire[$index], ['document_ids' => [KNOWLEDGE_DOCUMENT, KNOWLEDGE_SEGMENT]]);
        knowledge_true(is_array(json_decode($wire[$index]['body'])->document_ids), 'Sparse PHP list is serialized as an array');
    }
    knowledge_same([0 => KNOWLEDGE_DOCUMENT, 2 => KNOWLEDGE_SEGMENT], $ids, 'Caller list is not mutated');
    knowledge_same(4, count($wire), 'One request for each batch action');
}

knowledge_run('test_update_document_status');

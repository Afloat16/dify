<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/delete-a-document-or-inspect-its-refusal
function test_delete_document() {
    $wire = [];
    $response = new Response(204);
    $client = knowledge_client([$response], $wire);
    knowledge_same($response, $client->delete_document(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT), 'Empty document deletion response');
    knowledge_request($wire[0], 'DELETE', 'datasets/' . KNOWLEDGE_DATASET . '/documents/' . KNOWLEDGE_DOCUMENT);
    knowledge_same('', $wire[0]['body'], 'No deletion payload');
    $body = '{"code":"archived_document_immutable","message":"The archived document is not editable.","status":403}';
    $client = knowledge_client([new Response(403, ['X-Request-Id' => 'failure-request'], $body)], $wire);
    knowledge_error(function () use ($client) { $client->delete_document(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT); }, 403, $body);
    knowledge_same(1, count($wire), 'Archived document refusal is not retried');
}

knowledge_run('test_delete_document');

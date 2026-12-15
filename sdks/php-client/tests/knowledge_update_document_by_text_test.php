<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/update-text-or-rename-without-inventing-an-indexing-batch
function test_update_document_by_text() {
    $wire = [];
    $responses = [new Response(200, [], '{"document":{"name":"Manual"},"batch":"batch-2"}'), new Response(200, [], '{"document":{"name":"Renamed"},"batch":""}')];
    $client = knowledge_client($responses, $wire);
    foreach ([['name' => 'Manual', 'text' => 'Updated content', 'process_rule' => ['mode' => 'automatic']], ['name' => 'Renamed']] as $index => $data) {
        knowledge_same($responses[$index], $client->update_document_by_text(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT, $data), 'Text update or rename response');
        knowledge_request($wire[$index], 'POST', 'datasets/' . KNOWLEDGE_DATASET . '/documents/' . KNOWLEDGE_DOCUMENT . '/update-by-text');
        knowledge_json($wire[$index], $data);
    }
    knowledge_same('', json_decode((string) $responses[1]->getBody())->batch, 'Name-only update keeps empty batch');
    knowledge_true(!array_key_exists('text', json_decode($wire[1]['body'], true)), 'Rename does not replace text');
}

knowledge_run('test_update_document_by_text');

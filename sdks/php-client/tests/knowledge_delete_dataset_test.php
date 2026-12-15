<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/delete-a-knowledge-base
function test_delete_dataset() {
    $wire = [];
    $response = new Response(204, ['X-Request-Id' => 'deleted']);
    $client = knowledge_client([$response], $wire);
    $actual = $client->delete_dataset(KNOWLEDGE_DATASET);
    knowledge_same($response, $actual, 'Preserved empty success response');
    knowledge_same('', (string) $actual->getBody(), 'No invented JSON body');
    knowledge_request($wire[0], 'DELETE', 'datasets/' . KNOWLEDGE_DATASET);
    knowledge_same('', $wire[0]['body'], 'Delete has no fabricated body');
    knowledge_same(1, count($wire), 'Deletion is sent once');
}

knowledge_run('test_delete_dataset');

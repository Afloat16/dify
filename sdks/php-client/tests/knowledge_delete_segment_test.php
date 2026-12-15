<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/delete-an-obsolete-chunk
function test_delete_segment() {
    $wire = [];
    $response = new Response(204, ['X-Request-Id' => 'chunk-deleted']);
    $client = knowledge_client([$response], $wire);
    knowledge_same($response, $client->delete_segment(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT, KNOWLEDGE_SEGMENT), 'Empty chunk deletion response');
    knowledge_request($wire[0], 'DELETE', 'datasets/' . KNOWLEDGE_DATASET . '/documents/' . KNOWLEDGE_DOCUMENT . '/segments/' . KNOWLEDGE_SEGMENT);
    knowledge_same('', $wire[0]['body'], 'No fabricated chunk deletion body');
    knowledge_same(1, count($wire), 'Exactly one chunk deletion');
}

knowledge_run('test_delete_segment');

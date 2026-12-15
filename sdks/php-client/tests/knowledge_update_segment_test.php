<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/edit-or-disable-an-existing-chunk
function test_update_segment() {
    $wire = [];
    $response = new Response(200, [], '{"data":{"id":"' . KNOWLEDGE_SEGMENT . '"},"doc_form":"text_model"}');
    $client = knowledge_client([$response, $response], $wire);
    foreach ([['segment' => ['content' => 'Revised warranty', 'keywords' => [], 'enabled' => true]], ['segment' => ['enabled' => false]]] as $index => $data) {
        knowledge_same($response, $client->update_segment(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT, KNOWLEDGE_SEGMENT, $data), 'Updated segment response');
        knowledge_request($wire[$index], 'POST', 'datasets/' . KNOWLEDGE_DATASET . '/documents/' . KNOWLEDGE_DOCUMENT . '/segments/' . KNOWLEDGE_SEGMENT);
        knowledge_json($wire[$index], $data);
    }
    knowledge_same(false, json_decode($wire[1]['body'])->segment->enabled, 'Explicit disabling is retained');
    knowledge_true(!isset(json_decode($wire[1]['body'])->segment->content), 'Disable does not invent a content edit');
}

knowledge_run('test_update_segment');

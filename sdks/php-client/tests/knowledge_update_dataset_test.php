<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/update-only-supplied-knowledge-base-settings
// spec: php-knowledge-client/keep-json-objects-distinct-from-nested-lists
function test_update_dataset() {
    $wire = [];
    $response = new Response(200, [], '{"description":""}');
    $client = knowledge_client([$response, $response], $wire);
    $data = ['description' => '', 'embedding_model' => null, 'retrieval_model' => ['reranking_enable' => false, 'score_threshold' => 0], 'partial_member_list' => []];
    knowledge_same($response, $client->update_dataset(KNOWLEDGE_DATASET, $data), 'Updated dataset response');
    knowledge_request($wire[0], 'PATCH', 'datasets/' . KNOWLEDGE_DATASET);
    knowledge_json($wire[0], $data);
    knowledge_true(!array_key_exists('name', json_decode($wire[0]['body'], true)), 'Omitted name is not overwritten');
    $client->update_dataset(KNOWLEDGE_DATASET, []);
    knowledge_same('{}', $wire[1]['body'], 'Empty update is a JSON object');
    knowledge_true(is_array(json_decode($wire[0]['body'])->partial_member_list), 'Nested empty list remains a list');
}

knowledge_run('test_update_dataset');

<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/create-a-knowledge-base-with-nested-settings
// spec: php-knowledge-client/propagate-a-service-error-without-retrying
function test_create_dataset() {
    $data = ['name' => 'Support 知识', 'description' => '', 'indexing_technique' => 'high_quality', 'permission' => 'only_me', 'retrieval_model' => ['search_method' => 'hybrid_search', 'reranking_enable' => false, 'top_k' => 3, 'score_threshold' => 0, 'score_threshold_enabled' => false]];
    $wire = [];
    $created = new Response(200, ['X-Request-Id' => 'created'], '{"id":"' . KNOWLEDGE_DATASET . '"}');
    $client = knowledge_client([$created], $wire);
    knowledge_same($created, $client->create_dataset($data), 'Created dataset response');
    knowledge_request($wire[0], 'POST', 'datasets');
    knowledge_json($wire[0], $data);
    foreach ([400 => 'invalid_param', 409 => 'dataset_name_duplicate', 429 => 'too_many_requests', 500 => 'internal_server_error'] as $status => $code) {
        $body = '{"code":"' . $code . '","message":"request refused","status":' . $status . '}';
        $client = knowledge_client([new Response($status, ['X-Request-Id' => 'failure-request'], $body)], $wire);
        knowledge_error(function () use ($client, $data) { $client->create_dataset($data); }, $status, $body);
        knowledge_same(1, count($wire), 'Refused creation is not retried');
    }
}

knowledge_run('test_create_dataset');

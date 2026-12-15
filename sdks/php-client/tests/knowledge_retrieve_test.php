<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/retrieve-with-per-request-ranking-and-attachment-settings
function test_retrieve() {
    $wire = [];
    $response = new Response(200, [], '{"query":{"content":"warranty"},"records":[{"score":0.8}]}');
    $client = knowledge_client([$response, $response], $wire);
    $requests = [
        ['query' => 'warranty', 'retrieval_model' => ['search_method' => 'hybrid_search', 'top_k' => 3, 'score_threshold_enabled' => false, 'score_threshold' => 0]],
        ['query' => '', 'attachment_ids' => [KNOWLEDGE_DOCUMENT], 'external_retrieval_model' => ['top_k' => 2, 'score_threshold_enabled' => false]],
    ];
    foreach ($requests as $index => $data) {
        knowledge_same($response, $client->retrieve(KNOWLEDGE_DATASET, $data), 'Ranked records and query are returned');
        knowledge_request($wire[$index], 'POST', 'datasets/' . KNOWLEDGE_DATASET . '/retrieve');
        knowledge_json($wire[$index], $data);
    }
    $body = '{"code":"service_unavailable","message":"The knowledge index is temporarily unavailable.","status":503}';
    $client = knowledge_client([new Response(503, ['X-Request-Id' => 'failure-request'], $body)], $wire);
    knowledge_error(function () use ($client) { $client->retrieve(KNOWLEDGE_DATASET, ['query' => 'warranty']); }, 503, $body);
    knowledge_same(1, count($wire), 'No implicit retry of a failed retrieval');
}

knowledge_run('test_retrieve');

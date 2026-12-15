<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/create-a-text-document
function test_create_document_by_text() {
    $wire = [];
    $response = new Response(200, [], '{"document":{"id":"' . KNOWLEDGE_DOCUMENT . '"},"batch":"batch-1"}');
    $client = knowledge_client([$response], $wire);
    $text = str_repeat("知识\n", 2000) . 'tail';
    $data = ['name' => 'Manual', 'text' => $text, 'indexing_technique' => 'economy', 'process_rule' => ['mode' => 'custom', 'rules' => ['segmentation' => ['separator' => "\n", 'max_tokens' => 200], 'pre_processing_rules' => []]]];
    knowledge_same($response, $client->create_document_by_text(KNOWLEDGE_DATASET, $data), 'Document and batch response');
    knowledge_request($wire[0], 'POST', 'datasets/' . KNOWLEDGE_DATASET . '/document/create-by-text');
    knowledge_json($wire[0], $data);
    knowledge_same($text, json_decode($wire[0]['body'])->text, 'Complete Unicode document content');
}

knowledge_run('test_create_document_by_text');

<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/create-document-chunks-with-qa-and-attachment-values
function test_create_segments() {
    $wire = [];
    $response = new Response(200, [], '{"data":[{"id":"' . KNOWLEDGE_SEGMENT . '"}],"doc_form":"qa_model"}');
    $client = knowledge_client([$response], $wire);
    $data = ['segments' => [['content' => 'What is the warranty?', 'answer' => 'Two years.', 'keywords' => ['warranty', '支持'], 'attachment_ids' => []], ['content' => 'Contact support', 'keywords' => []]]];
    knowledge_same($response, $client->create_segments(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT, $data), 'Created chunks and document form');
    knowledge_request($wire[0], 'POST', 'datasets/' . KNOWLEDGE_DATASET . '/documents/' . KNOWLEDGE_DOCUMENT . '/segments');
    knowledge_json($wire[0], $data);
    knowledge_true(is_array(json_decode($wire[0]['body'])->segments[0]->attachment_ids), 'Empty attachment list retains array type');
}

knowledge_run('test_create_segments');

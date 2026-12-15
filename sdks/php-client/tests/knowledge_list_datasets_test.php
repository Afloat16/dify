<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/list-knowledge-bases-with-pagination-and-tags
// spec: php-knowledge-client/preserve-authentication-and-custom-api-prefixes
// spec: php-knowledge-client/bound-requests-with-a-configurable-timeout
function test_list_datasets() {
    $wire = [];
    $response = new Response(200, ['X-Request-Id' => 'page-2'], '{"data":[],"page":2,"has_more":false}');
    $client = knowledge_client([$response, $response], $wire, 'https://dify.example.com/prefix/v1', 12.5);
    $options = ['page' => 2, 'limit' => 25, 'keyword' => '知识 & docs', 'include_all' => false, 'tag_ids' => ['tag-a', 'tag-b'], 'unused' => null];
    knowledge_same($response, $client->list_datasets($options), 'Unchanged paginated response');
    knowledge_request($wire[0], 'GET', 'datasets');
    knowledge_same(['page' => ['2'], 'limit' => ['25'], 'keyword' => ['知识 & docs'], 'include_all' => ['0'], 'tag_ids' => ['tag-a', 'tag-b']], knowledge_query($wire[0]), 'Repeated tag filters and optional null omission');
    knowledge_same('', $wire[0]['body'], 'No GET body');
    knowledge_same(12.5, $wire[0]['timeout'], 'Configured timeout');
    $client->list_datasets();
    knowledge_same([], knowledge_query($wire[1]), 'Omitted options use server defaults');
    knowledge_same(2, count($wire), 'Exactly one request per list call');
    foreach ([null, 'https://dify.example.com/prefix/v1/'] as $base) {
        $client = knowledge_client([$response], $wire, $base);
        $client->list_datasets();
        knowledge_same($base === null ? 'https://api.dify.ai/v1/datasets' : $base . 'datasets', (string) $wire[0]['uri'], 'Cloud and directory bases');
        knowledge_same('Bearer knowledge-test-key', $wire[0]['authorization'], 'Configured authorization');
        knowledge_same(30.0, $wire[0]['timeout'], 'Default finite timeout');
    }
    foreach ([0.0, -1.0, INF, NAN] as $timeout) {
        try {
            new KnowledgeBaseClient('knowledge-test-key', null, $timeout);
            throw new RuntimeException('Invalid timeout was accepted');
        } catch (InvalidArgumentException $error) {
            knowledge_same('timeout must be a positive finite number', $error->getMessage(), 'Invalid timeout diagnosis');
        }
    }
}

knowledge_run('test_list_datasets');

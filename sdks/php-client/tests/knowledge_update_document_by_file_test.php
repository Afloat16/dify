<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/update-a-file-document-with-an-optional-replacement
function test_update_document_by_file() {
    $path = tempnam(sys_get_temp_dir(), 'dify-knowledge-');
    file_put_contents($path, "replacement\x00\xff");
    try {
        $wire = [];
        $response = new Response(200, [], '{"document":{"id":"' . KNOWLEDGE_DOCUMENT . '"},"batch":"replacement-batch"}');
        $client = knowledge_client([$response, $response, $response], $wire);
        $file = ['tmp_name' => $path, 'name' => 'replacement.txt'];
        $data = ['process_rule' => ['mode' => 'automatic'], 'doc_language' => 'English'];
        knowledge_same($response, $client->update_document_by_file(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT, $file, $data), 'Replacement batch response');
        knowledge_request($wire[0], 'PATCH', 'datasets/' . KNOWLEDGE_DATASET . '/documents/' . KNOWLEDGE_DOCUMENT);
        $parts = knowledge_multipart($wire[0]);
        knowledge_same("replacement\x00\xff", $parts['file']['body'], 'Replacement file bytes');
        knowledge_same($data, json_decode($parts['data']['body'], true), 'Replacement processing settings');
        knowledge_same(0, knowledge_upload_streams($path), 'Replacement file is closed');
        $client->update_document_by_file(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT, null, $data);
        $parts = knowledge_multipart($wire[1]);
        knowledge_same(['data'], array_keys($parts), 'Settings-only update omits file');
        knowledge_same($data, json_decode($parts['data']['body'], true), 'Settings-only data');
        $client->update_document_by_file(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT);
        $parts = knowledge_multipart($wire[2]);
        knowledge_same('{}', $parts['data']['body'], 'Empty file-update settings object');
        $body = '{"code":"unsupported_file_type","status":415}';
        $client = knowledge_client([new Response(415, ['X-Request-Id' => 'failure-request'], $body)], $wire);
        knowledge_error(function () use ($client, $file) { $client->update_document_by_file(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT, $file); }, 415, $body);
        knowledge_same(0, knowledge_upload_streams($path), 'Replacement stream closes on refusal');
        knowledge_same(1, count($wire), 'Refused replacement is not retried');
    } finally {
        unlink($path);
    }
}

knowledge_run('test_update_document_by_file');

<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/create-a-file-document
// spec: php-knowledge-client/release-upload-files-after-a-refused-request
// spec: php-knowledge-client/reject-an-unreadable-upload-before-transport
function test_create_document_by_file() {
    $path = tempnam(sys_get_temp_dir(), 'dify-knowledge-');
    $bytes = "binary\x00\xff\r\n知识\n";
    file_put_contents($path, $bytes);
    try {
        $wire = [];
        $response = new Response(200, [], '{"document":{"id":"' . KNOWLEDGE_DOCUMENT . '"},"batch":"file-batch"}');
        $client = knowledge_client([$response, $response], $wire);
        $file = ['tmp_name' => $path, 'name' => 'manual.txt', 'type' => 'text/plain'];
        foreach ([['indexing_technique' => 'economy', 'process_rule' => ['mode' => 'automatic']], []] as $index => $data) {
            knowledge_same($response, $client->create_document_by_file(KNOWLEDGE_DATASET, $file, $data), 'File document and batch response');
            knowledge_request($wire[$index], 'POST', 'datasets/' . KNOWLEDGE_DATASET . '/document/create-by-file');
            $parts = knowledge_multipart($wire[$index]);
            knowledge_same(['data', 'file'], array_keys($parts), 'One settings and one file part');
            knowledge_same($bytes, $parts['file']['body'], 'Unmodified binary file bytes');
            knowledge_true(strpos($parts['file']['headers'], 'filename="manual.txt"') !== false, 'Original filename');
            knowledge_true(strpos($parts['file']['headers'], 'Content-Type: text/plain') !== false, 'File media type');
            knowledge_true(is_object(json_decode($parts['data']['body'])), 'Settings are a JSON object');
            knowledge_same($data, json_decode($parts['data']['body'], true), 'Processing settings');
            knowledge_same(0, knowledge_upload_streams($path), 'Upload stream is closed after success');
        }
        $body = '{"code":"file_too_large","status":413}';
        $client = knowledge_client([new Response(413, ['X-Request-Id' => 'failure-request'], $body)], $wire);
        knowledge_error(function () use ($client, $file) { $client->create_document_by_file(KNOWLEDGE_DATASET, $file); }, 413, $body);
        knowledge_same(0, knowledge_upload_streams($path), 'Upload stream is closed after refusal');
        knowledge_same(1, count($wire), 'Refused upload is not retried');
        $client = knowledge_client([$response], $wire);
        try {
            $client->create_document_by_file(KNOWLEDGE_DATASET, ['tmp_name' => $path . '-missing', 'name' => 'missing.txt']);
            throw new LogicException('Missing file was accepted');
        } catch (RuntimeException $error) {
            knowledge_true(strpos($error->getMessage(), 'Unable to open') !== false, 'Unreadable-file diagnosis');
        }
        knowledge_same([], $wire, 'Unreadable file does not send a request');
    } finally {
        unlink($path);
    }
}

knowledge_run('test_create_document_by_file');

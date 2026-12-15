<?php

require __DIR__ . '/knowledge_test_utils.php';

use GuzzleHttp\Psr7\Response;

// spec: php-knowledge-client/read-document-details-with-a-metadata-projection
function test_get_document() {
    $wire = [];
    $responses = [
        new Response(200, [], '{"id":"' . KNOWLEDGE_DOCUMENT . '","name":"Manual","doc_type":null,"doc_metadata":[]}'),
        new Response(200, [], '{"id":"' . KNOWLEDGE_DOCUMENT . '","doc_type":null,"doc_metadata":[]}'),
        new Response(200, [], '{"id":"' . KNOWLEDGE_DOCUMENT . '","name":"Manual"}'),
    ];
    $client = knowledge_client(array_merge($responses, [$responses[0]]), $wire);
    foreach (['all', 'only', 'without'] as $index => $projection) {
        knowledge_same($responses[$index], $client->get_document(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT, ['metadata' => $projection]), 'Unmodified document response');
        knowledge_request($wire[$index], 'GET', 'datasets/' . KNOWLEDGE_DATASET . '/documents/' . KNOWLEDGE_DOCUMENT);
        knowledge_same(['metadata' => [$projection]], knowledge_query($wire[$index]), 'Metadata projection');
    }
    $client->get_document(KNOWLEDGE_DATASET, KNOWLEDGE_DOCUMENT);
    knowledge_same([], knowledge_query($wire[3]), 'Default projection remains server-owned');
}

knowledge_run('test_get_document');

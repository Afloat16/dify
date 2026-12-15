<?php

use GuzzleHttp\Client;

class DifyClient {
    protected $api_key;
    protected $base_url;
    protected $client;

    public function __construct($api_key, $base_url = null) {
        $this->api_key = $api_key;
        // Endpoints are relative to the API directory, including for custom base URLs.
        $this->base_url = rtrim($base_url ?? 'https://api.dify.ai/v1/', '/') . '/';
        $this->client = new Client([
            'base_uri' => $this->base_url,
            'headers' => [
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type' => 'application/json',
            ],
        ]);
    }

    protected function send_request($method, $endpoint, $data = null, $params = null, $stream = false) {
        $options = [
            'json' => $data,
            'query' => $params,
            'stream' => $stream,
        ];

        $response = $this->client->request($method, $endpoint, $options);
        return $response;
    }

    public function message_feedback($message_id, $rating, $user) {
        $data = [
            'rating' => $rating,
            'user' => $user,
        ];
        return $this->send_request('POST', "messages/{$message_id}/feedbacks", $data);
    }

    public function get_application_parameters($user) {
        $params = ['user' => $user];
        return $this->send_request('GET', 'parameters', null, $params);
    }

    public function file_upload($user, $files) {
        $data = ['user' => $user];
        $options = [
            'multipart' => $this->prepareMultipart($data, $files)
        ];

        return $this->client->request('POST', 'files/upload', $options);
    }

    protected function prepareMultipart($data, $files) {
        $multipart = [];
        foreach ($data as $key => $value) {
            $multipart[] = [
                'name' => $key,
                'contents' => $value
            ];
        }

        foreach ($files as $file) {
            $multipart[] = [
                'name' => 'file',
                'contents' => fopen($file['tmp_name'], 'r'),
                'filename' => $file['name']
            ];
        }

        return $multipart;
    }


    public function text_to_audio($text, $user, $streaming = false) {
        $data = [
            'text' => $text,
            'user' => $user,
            'streaming' => $streaming
        ];

        return $this->send_request('POST', 'text-to-audio', $data, null, $streaming);
    }

    public function get_meta($user) {
        $params = [
            'user' => $user
        ];

        return $this->send_request('GET', 'meta',null, $params);
    }
}

class CompletionClient extends DifyClient {
    public function create_completion_message($inputs, $response_mode, $user, $files = null) {
        $data = [
            'inputs' => $inputs === [] ? new stdClass() : $inputs,
            'response_mode' => $response_mode,
            'user' => $user,
            'files' => $files,
        ];
        return $this->send_request('POST', 'completion-messages', $data, null, $response_mode === 'streaming');
    }
}

class ChatClient extends DifyClient {
    public function create_chat_message($inputs, $query, $user, $response_mode = 'blocking', $conversation_id = null, $files = null) {
        $data = [
            'inputs' => $inputs === [] ? new stdClass() : $inputs,
            'query' => $query,
            'user' => $user,
            'response_mode' => $response_mode,
            'files' => $files,
        ];
        if ($conversation_id) {
            $data['conversation_id'] = $conversation_id;
        }

        return $this->send_request('POST', 'chat-messages', $data, null, $response_mode === 'streaming');
    }

    public function get_suggestions($message_id, $user) {
        $params = [
            'user' => $user
        ];
        return $this->send_request('GET', "messages/{$message_id}/suggested", null, $params);
    }

    public function stop_message($task_id, $user) {
        $data = ['user' => $user];
        return $this->send_request('POST', "chat-messages/{$task_id}/stop", $data);
    }

    public function get_conversations($user, $first_id = null, $limit = null, $pinned = null) {
        $params = [
            'user' => $user,
            'last_id' => $first_id,
            'limit' => $limit,
            'pinned'=> $pinned,
        ];
        return $this->send_request('GET', 'conversations', null, $params);
    }

    public function get_conversation_messages($user, $conversation_id = null, $first_id = null, $limit = null) {
        $params = ['user' => $user];

        if ($conversation_id) {
            $params['conversation_id'] = $conversation_id;
        }
        if ($first_id) {
            $params['first_id'] = $first_id;
        }
        if ($limit) {
            $params['limit'] = $limit;
        }

        return $this->send_request('GET', 'messages', null, $params);
    }

    public function rename_conversation($conversation_id, $name,$auto_generate, $user) {
        $data = [
            'name' => $name,
            'user' => $user,
            'auto_generate' => $auto_generate
        ];
        return $this->send_request('POST', "conversations/{$conversation_id}/name", $data);
    }

    public function delete_conversation($conversation_id, $user) {
        $data = [
            'user' => $user,
        ];
        return $this->send_request('DELETE', "conversations/{$conversation_id}", $data);
    }

    public function audio_to_text($audio_file, $user) {
        $data = [
            'user' => $user,
        ];
        $options = [
            'multipart' => $this->prepareMultipart($data, $audio_file)
        ];
        return $this->client->request('POST', 'audio-to-text', $options);
    }

}

class WorkflowClient extends DifyClient{
    public function run($inputs, $response_mode, $user) {
        $data = [
            'inputs' => $inputs === [] ? new stdClass() : $inputs,
            'response_mode' => $response_mode,
            'user' => $user,
        ];
        return $this->send_request('POST', 'workflows/run', $data, null, $response_mode === 'streaming');
    }

    public function stop($task_id, $user) {
        $data = [
            'user' => $user,
        ];
        return $this->send_request('POST', "workflows/tasks/{$task_id}/stop",$data);
    }

}


/**
 * Service API client for classic knowledge bases, using a knowledge API key.
 * Returns Guzzle responses and preserves Guzzle exceptions, as the app clients do.
 */
class KnowledgeBaseClient extends DifyClient {
    protected $request_timeout;

    public function __construct($api_key, $base_url = null, float $timeout = 30.0) {
        if ($timeout <= 0 || !is_finite($timeout)) {
            throw new InvalidArgumentException('timeout must be a positive finite number');
        }
        parent::__construct($api_key, $base_url);
        $this->request_timeout = $timeout;
    }

    protected function knowledge_endpoint(array $segments) {
        return implode('/', array_map('rawurlencode', $segments));
    }

    protected function send_request($method, $endpoint, $data = null, $params = null, $stream = false) {
        return $this->client->request($method, $endpoint, [
            'json' => $data === [] ? new stdClass() : $data,
            // The API reads repeated keys, not PHP's tag_ids[0] or status[0] notation.
            'query' => $params === null ? null : \GuzzleHttp\Psr7\Query::build(array_filter($params, function ($value) {
                return $value !== null;
            })),
            'stream' => $stream,
            'timeout' => $this->request_timeout,
        ]);
    }

    /** List and filter knowledge bases. */
    public function list_datasets(array $options = []) {
        return $this->send_request('GET', $this->knowledge_endpoint(['datasets']), null, $options);
    }

    /** Create a knowledge base with indexing settings. */
    public function create_dataset(array $data) {
        return $this->send_request('POST', $this->knowledge_endpoint(['datasets']), $data);
    }

    /** Read knowledge-base configuration. */
    public function get_dataset(string $dataset_id) {
        return $this->send_request('GET', $this->knowledge_endpoint(['datasets', $dataset_id]));
    }

    /** Update knowledge-base settings without overwriting omitted fields. */
    public function update_dataset(string $dataset_id, array $data) {
        return $this->send_request('PATCH', $this->knowledge_endpoint(['datasets', $dataset_id]), $data);
    }

    /** Delete a knowledge base and accept empty success responses. */
    public function delete_dataset(string $dataset_id) {
        return $this->send_request('DELETE', $this->knowledge_endpoint(['datasets', $dataset_id]));
    }

    /** Retrieve relevant indexed chunks. */
    public function retrieve(string $dataset_id, array $data) {
        return $this->send_request('POST', $this->knowledge_endpoint(['datasets', $dataset_id, 'retrieve']), $data);
    }

    /** Import text documents with chunking settings. */
    public function create_document_by_text(string $dataset_id, array $data) {
        return $this->send_request('POST', $this->knowledge_endpoint(['datasets', $dataset_id, 'document', 'create-by-text']), $data);
    }

    /** Replace or rename existing text documents. */
    public function update_document_by_text(string $dataset_id, string $document_id, array $data) {
        return $this->send_request('POST', $this->knowledge_endpoint(['datasets', $dataset_id, 'documents', $document_id, 'update-by-text']), $data);
    }

    /** Import binary documents with multipart configuration. */
    public function create_document_by_file(string $dataset_id, array $file, array $data = []) {
        return $this->send_knowledge_file('POST', $this->knowledge_endpoint(['datasets', $dataset_id, 'document', 'create-by-file']), $file, $data);
    }

    /** Send settings plus an optional file; close only the stream opened here. */
    protected function send_knowledge_file($method, $endpoint, ?array $file, array $data) {
        $multipart = [[
            'name' => 'data',
            'contents' => \GuzzleHttp\Utils::jsonEncode($data === [] ? new stdClass() : $data),
        ]];
        $stream = null;
        try {
            if ($file !== null) {
                if (!isset($file['tmp_name'], $file['name'])) {
                    throw new InvalidArgumentException('file must contain tmp_name and name');
                }
                $stream = \GuzzleHttp\Psr7\Utils::tryFopen($file['tmp_name'], 'rb');
                $part = [
                    'name' => 'file',
                    'contents' => $stream,
                    'filename' => $file['name'],
                ];
                if (isset($file['type'])) {
                    $part['headers'] = ['Content-Type' => $file['type']];
                }
                $multipart[] = $part;
            }
            $body = new \GuzzleHttp\Psr7\MultipartStream($multipart);
            return $this->client->request($method, $endpoint, [
                'headers' => ['Content-Type' => 'multipart/form-data; boundary=' . $body->getBoundary()],
                'body' => $body,
                'timeout' => $this->request_timeout,
            ]);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    /** Replace file documents or reprocess their settings. */
    public function update_document_by_file(string $dataset_id, string $document_id, ?array $file = null, array $data = []) {
        return $this->send_knowledge_file('PATCH', $this->knowledge_endpoint(['datasets', $dataset_id, 'documents', $document_id]), $file, $data);
    }

    /** Page and filter a knowledge base document inventory. */
    public function list_documents(string $dataset_id, array $options = []) {
        return $this->send_request('GET', $this->knowledge_endpoint(['datasets', $dataset_id, 'documents']), null, $options);
    }

    /** Read document details with metadata projections. */
    public function get_document(string $dataset_id, string $document_id, array $options = []) {
        return $this->send_request('GET', $this->knowledge_endpoint(['datasets', $dataset_id, 'documents', $document_id]), null, $options);
    }

    /** Remove a document and surface archived-document refusal. */
    public function delete_document(string $dataset_id, string $document_id) {
        return $this->send_request('DELETE', $this->knowledge_endpoint(['datasets', $dataset_id, 'documents', $document_id]));
    }

    /** Track asynchronous document indexing batches. */
    public function get_document_indexing_status(string $dataset_id, string $batch) {
        return $this->send_request('GET', $this->knowledge_endpoint(['datasets', $dataset_id, 'documents', $batch, 'indexing-status']));
    }

    /** Enable disable archive or unarchive document batches. */
    public function update_document_status(string $dataset_id, string $action, array $document_ids) {
        return $this->send_request('PATCH', $this->knowledge_endpoint(['datasets', $dataset_id, 'documents', 'status', $action]), ['document_ids' => array_values($document_ids)]);
    }

    /** Add indexed chunks and QA answers to a document. */
    public function create_segments(string $dataset_id, string $document_id, array $data) {
        return $this->send_request('POST', $this->knowledge_endpoint(['datasets', $dataset_id, 'documents', $document_id, 'segments']), $data);
    }

    /** Page indexed chunks with multiple status filters. */
    public function list_segments(string $dataset_id, string $document_id, array $options = []) {
        return $this->send_request('GET', $this->knowledge_endpoint(['datasets', $dataset_id, 'documents', $document_id, 'segments']), null, $options);
    }

    /** Read an individual indexed chunk. */
    public function get_segment(string $dataset_id, string $document_id, string $segment_id) {
        return $this->send_request('GET', $this->knowledge_endpoint(['datasets', $dataset_id, 'documents', $document_id, 'segments', $segment_id]));
    }

    /** Edit chunk content or change chunk availability. */
    public function update_segment(string $dataset_id, string $document_id, string $segment_id, array $data) {
        return $this->send_request('POST', $this->knowledge_endpoint(['datasets', $dataset_id, 'documents', $document_id, 'segments', $segment_id]), $data);
    }

    /** Remove an obsolete indexed chunk. */
    public function delete_segment(string $dataset_id, string $document_id, string $segment_id) {
        return $this->send_request('DELETE', $this->knowledge_endpoint(['datasets', $dataset_id, 'documents', $document_id, 'segments', $segment_id]));
    }
}

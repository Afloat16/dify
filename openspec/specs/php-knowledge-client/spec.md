# PHP Knowledge Service API Client

## Purpose

Specify the caller-facing PHP interface to the existing classic Knowledge Service API.
The client lets integrations manage knowledge bases, ingest documents, maintain indexed
chunks and retrieve evidence with a knowledge API key. It preserves the service's
validation and response contract; it does not implement indexing, retrieval algorithms,
authorization decisions, automatic retries or background polling.

Existing app, chat, completion and workflow client signatures and behavior remain unchanged.
Knowledge operations return the existing Guzzle response interface rather than decoding or
reshaping JSON. Callers own the returned response body and its lifecycle.

## Requirements

### Requirement: List and filter knowledge bases

The PHP knowledge client SHALL provide `list_datasets` using the existing `GET /datasets`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: List knowledge bases with pagination and tags

- **WHEN** a PHP caller requests a page with a keyword, tag IDs and an explicit inclusion flag
- **THEN** the SDK sends the page and filters, encoding tag IDs as repeated query parameters, and returns the response unchanged

### Requirement: Create a knowledge base with indexing settings

The PHP knowledge client SHALL provide `create_dataset` using the existing `POST /datasets`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Create a knowledge base with nested settings

- **WHEN** a PHP caller supplies a knowledge-base name and indexing or retrieval settings
- **THEN** the SDK sends the provided object without dropping nested values and returns the created knowledge base

### Requirement: Read knowledge-base configuration

The PHP knowledge client SHALL provide `get_dataset` using the existing `GET /datasets/{dataset_id}`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Read an individual knowledge base

- **WHEN** a PHP caller requests a knowledge base by its identifier
- **THEN** the SDK reads that knowledge base and preserves its response body and headers

### Requirement: Update knowledge-base settings without overwriting omitted fields

The PHP knowledge client SHALL provide `update_dataset` using the existing `PATCH /datasets/{dataset_id}`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Update only supplied knowledge-base settings

- **WHEN** a PHP caller changes a subset of knowledge-base settings, including an empty description or disabled option
- **THEN** the SDK sends only the supplied fields and retains empty strings, false, zero and null values

### Requirement: Delete a knowledge base and accept empty success responses

The PHP knowledge client SHALL provide `delete_dataset` using the existing `DELETE /datasets/{dataset_id}`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Delete a knowledge base

- **WHEN** a PHP caller deletes a knowledge base and the service returns an empty successful response
- **THEN** the SDK returns that response without attempting JSON decoding or repeating the mutation

### Requirement: Retrieve relevant indexed chunks

The PHP knowledge client SHALL provide `retrieve` using the existing `POST /datasets/{dataset_id}/retrieve`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Retrieve with per-request ranking and attachment settings

- **WHEN** a PHP caller submits a query and optional retrieval, external-provider or attachment settings
- **THEN** the SDK sends those settings unchanged and returns the ranked records and query information

### Requirement: Import text documents with chunking settings

The PHP knowledge client SHALL provide `create_document_by_text` using the existing `POST /datasets/{dataset_id}/document/create-by-text`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Create a text document

- **WHEN** a PHP caller submits a document name, text and processing settings
- **THEN** the SDK uses the canonical text-ingestion operation, preserves all text and returns the document and indexing batch

### Requirement: Replace or rename existing text documents

The PHP knowledge client SHALL provide `update_document_by_text` using the existing `POST /datasets/{dataset_id}/documents/{document_id}/update-by-text`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Update text or rename without inventing an indexing batch

- **WHEN** a PHP caller submits replacement text or a name-only update for an existing document
- **THEN** the SDK sends the requested fields unchanged and preserves the returned batch, including the empty batch of a rename

### Requirement: Import binary documents with multipart configuration

The PHP knowledge client SHALL provide `create_document_by_file` using the existing `POST /datasets/{dataset_id}/document/create-by-file`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Create a file document

- **WHEN** a PHP caller provides a local upload file and optional processing settings
- **THEN** the SDK sends exactly one binary file and one JSON object settings part with a valid multipart boundary, and releases the file after the request

### Requirement: Replace file documents or reprocess their settings

The PHP knowledge client SHALL provide `update_document_by_file` using the existing `PATCH /datasets/{dataset_id}/documents/{document_id}`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Update a file document with an optional replacement

- **WHEN** a PHP caller supplies replacement file content or only updated processing settings
- **THEN** the SDK patches the canonical document resource, omits the file part when absent, preserves the settings object and releases any file it opened

### Requirement: Page and filter a knowledge base document inventory

The PHP knowledge client SHALL provide `list_documents` using the existing `GET /datasets/{dataset_id}/documents`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Page through filtered documents

- **WHEN** a PHP caller requests a document page with a display-status and name filter
- **THEN** the SDK sends that page and filters and preserves the pagination response so the caller can advance

### Requirement: Read document details with metadata projections

The PHP knowledge client SHALL provide `get_document` using the existing `GET /datasets/{dataset_id}/documents/{document_id}`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Read document details with a metadata projection

- **WHEN** a PHP caller selects all, only, or without metadata when reading a document
- **THEN** the SDK forwards that projection and returns the service response without inventing omitted fields

### Requirement: Remove a document and surface archived-document refusal

The PHP knowledge client SHALL provide `delete_document` using the existing `DELETE /datasets/{dataset_id}/documents/{document_id}`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Delete a document or inspect its refusal

- **WHEN** a PHP caller requests document deletion
- **THEN** the SDK preserves an empty success response or the service refusal, including an archived-document error, without retrying

### Requirement: Track asynchronous document indexing batches

The PHP knowledge client SHALL provide `get_document_indexing_status` using the existing `GET /datasets/{dataset_id}/documents/{batch}/indexing-status`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Read asynchronous indexing progress

- **WHEN** a PHP caller supplies the indexing batch returned by ingestion
- **THEN** the SDK returns the batch progress and per-document failures from one status request without polling implicitly

### Requirement: Enable disable archive or unarchive document batches

The PHP knowledge client SHALL provide `update_document_status` using the existing `PATCH /datasets/{dataset_id}/documents/status/{action}`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Change the status of several documents

- **WHEN** a PHP caller selects a supported status action and a list of document identifiers
- **THEN** the SDK submits the action once with a JSON array of identifiers, including after a PHP caller removes an item from the list

### Requirement: Add indexed chunks and QA answers to a document

The PHP knowledge client SHALL provide `create_segments` using the existing `POST /datasets/{dataset_id}/documents/{document_id}/segments`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Create document chunks with QA and attachment values

- **WHEN** a PHP caller submits one or more chunks with content and optional answer, keywords or attachments
- **THEN** the SDK sends the complete chunk payload and returns the created chunks and document form

### Requirement: Page indexed chunks with multiple status filters

The PHP knowledge client SHALL provide `list_segments` using the existing `GET /datasets/{dataset_id}/documents/{document_id}/segments`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Page through chunks with several statuses

- **WHEN** a PHP caller requests a chunk page filtered by multiple indexing statuses and a keyword
- **THEN** the SDK sends repeated status query parameters, preserves an empty keyword and returns the pagination values

### Requirement: Read an individual indexed chunk

The PHP knowledge client SHALL provide `get_segment` using the existing `GET /datasets/{dataset_id}/documents/{document_id}/segments/{segment_id}`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Read a chunk with its document form

- **WHEN** a PHP caller requests a specific chunk in a document
- **THEN** the SDK returns the chunk wrapper and document form unchanged

### Requirement: Edit chunk content or change chunk availability

The PHP knowledge client SHALL provide `update_segment` using the existing `POST /datasets/{dataset_id}/documents/{document_id}/segments/{segment_id}`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Edit or disable an existing chunk

- **WHEN** a PHP caller submits a nested segment update, including an explicit false enabled value or empty keyword list
- **THEN** the SDK preserves the nested update and lets the service enforce the allowed field combinations

### Requirement: Remove an obsolete indexed chunk

The PHP knowledge client SHALL provide `delete_segment` using the existing `DELETE /datasets/{dataset_id}/documents/{document_id}/segments/{segment_id}`
Service API operation. Request maps SHALL retain the fields supplied by the caller;
the service SHALL remain responsible for validating product settings and permissions.

#### Scenario: Delete an obsolete chunk

- **WHEN** a PHP caller deletes a chunk from a document
- **THEN** the SDK submits one deletion, preserves its empty response and does not alter other chunks

### Requirement: Preserve the shared transport contract

Knowledge operations SHALL retain configured API directories and credentials, use a
finite configurable request timeout, preserve response and error details, and release
upload resources they open. The SDK SHALL NOT retry mutations or poll indexing tasks
implicitly. Multipart settings SHALL be a JSON object, including when no options were
provided; multipart uploads SHALL not inherit a JSON Content-Type header.

#### Scenario: Preserve authentication and custom API prefixes

- **WHEN** a caller constructs the knowledge client with a knowledge API key and a self-hosted API directory
- **THEN** every knowledge request retains that directory and the configured Bearer authorization header

#### Scenario: Bound requests with a configurable timeout

- **WHEN** a caller omits the timeout or supplies a positive finite timeout in seconds
- **THEN** each knowledge request uses 30 seconds by default or the supplied timeout; zero, negative and non-finite values are rejected before a request

#### Scenario: Propagate a service error without retrying

- **WHEN** a knowledge request receives a client or server error from the service
- **THEN** the SDK raises the existing Guzzle exception with its response status, headers and body, without retrying the request

#### Scenario: Keep JSON objects distinct from nested lists

- **WHEN** a caller provides an empty top-level request mapping or nested empty lists
- **THEN** the SDK serializes the top-level mapping as an object and leaves nested arrays, scalar values and null values unchanged

#### Scenario: Release upload files after a refused request

- **WHEN** a multipart request opens a local file and the request fails
- **THEN** the SDK releases the opened file and preserves the original request failure

#### Scenario: Reject an unreadable upload before transport

- **WHEN** the local upload file cannot be opened
- **THEN** the SDK reports that local failure without sending a knowledge request

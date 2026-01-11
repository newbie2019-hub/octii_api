# Import API Documentation

This document provides detailed information about the Import endpoints in the Octii API for importing Anki deck files (.apkg).

## Table of Contents

- [Overview](#overview)
- [Import Process](#import-process)
- [Endpoints](#endpoints)
  - [Upload and Start Import](#upload-and-start-import)
  - [Get Import Status](#get-import-status)
  - [List Import History](#list-import-history)
- [Import Status Values](#import-status-values)
- [Error Handling](#error-handling)

---

## Overview

The Import API allows users to import Anki deck files (.apkg format) into the Octii system. Key features include:

- Support for standard Anki package files (.apkg)
- Asynchronous processing with job queue
- Real-time progress tracking
- Import history with detailed status
- Automatic media extraction and storage
- Maximum file size: **100 MB**

The import process is handled asynchronously, allowing users to upload large deck files without waiting for the entire import to complete.

---

## Import Process

### Workflow

1. **Upload**: Client uploads an .apkg file
2. **Validation**: Server validates file format and size
3. **Storage**: File is temporarily stored
4. **Job Queue**: Import job is dispatched to background queue
5. **Processing**: Deck structure, cards, and media are extracted
6. **Completion**: Import status is updated with results

### Status Tracking

The import progresses through the following states:
- `pending` - Import job is queued
- `processing` - Import is being processed
- `completed` - Import finished successfully
- `failed` - Import encountered an error

---

## Endpoints

### Upload and Start Import

Upload an Anki deck file (.apkg) and initiate the import process.

**Endpoint:** `POST /api/import`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Content-Type: multipart/form-data
Accept: application/json
```

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| file | file | Yes | .apkg or .zip file containing Anki deck (max 100MB) |

**Supported File Types:**
- Extensions: `.apkg` or `.zip` (must be a valid ZIP archive)
- The file must contain a valid Anki collection database

**Sample Request (Multipart Form Data):**

```bash
curl -X POST https://api.octii.com/api/import \
  -H "Authorization: Bearer {token}" \
  -F "file=@/path/to/deck.apkg"
```

**Sample Request (JavaScript/Fetch):**

```javascript
const formData = new FormData();
formData.append('file', file); // file is a File object from input

fetch('https://api.octii.com/api/import', {
  method: 'POST',
  headers: {
    'Authorization': `Bearer ${token}`,
  },
  body: formData
})
.then(response => response.json())
.then(data => console.log(data));
```

**Sample Response (201 Created):**

```json
{
  "import_id": 42,
  "status": "pending",
  "message": "Import started successfully"
}
```

**Error Responses:**

**422 Unprocessable Entity** - Invalid file:
```json
{
  "message": "The file must be an .apkg file.",
  "errors": {
    "file": [
      "The file must be an .apkg file."
    ]
  }
}
```

**422 Unprocessable Entity** - Invalid file format:
```json
{
  "message": "The file must be a valid ZIP archive (.apkg file).",
  "errors": {
    "file": [
      "The file must be a valid ZIP archive (.apkg file)."
    ]
  }
}
```

**422 Unprocessable Entity** - File too large:
```json
{
  "message": "The file size must not exceed 100MB.",
  "errors": {
    "file": [
      "The file size must not exceed 100MB."
    ]
  }
}
```

**422 Unprocessable Entity** - Missing file:
```json
{
  "message": "Please upload a file.",
  "errors": {
    "file": [
      "Please upload a file."
    ]
  }
}
```

**401 Unauthorized:**
```json
{
  "message": "Unauthenticated."
}
```

---

### Get Import Status

Retrieve the status and progress of a specific import.

**Endpoint:** `GET /api/import/{id}`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| id | integer | Yes | Import ID |

**Sample Request:**

```
GET /api/import/42
```

**Sample Response (200 OK) - Pending:**

```json
{
  "id": 42,
  "file_name": "Japanese_Vocabulary.apkg",
  "status": "pending",
  "progress": 0,
  "total_cards": null,
  "imported_cards": null,
  "error_message": null,
  "started_at": null,
  "completed_at": null,
  "created_at": "2026-01-03T14:00:00.000000Z"
}
```

**Sample Response (200 OK) - Processing:**

```json
{
  "id": 42,
  "file_name": "Japanese_Vocabulary.apkg",
  "status": "processing",
  "progress": 45,
  "total_cards": 500,
  "imported_cards": 225,
  "error_message": null,
  "started_at": "2026-01-03T14:00:15.000000Z",
  "completed_at": null,
  "created_at": "2026-01-03T14:00:00.000000Z"
}
```

**Sample Response (200 OK) - Completed:**

```json
{
  "id": 42,
  "file_name": "Japanese_Vocabulary.apkg",
  "status": "completed",
  "progress": 100,
  "total_cards": 500,
  "imported_cards": 500,
  "error_message": null,
  "started_at": "2026-01-03T14:00:15.000000Z",
  "completed_at": "2026-01-03T14:02:30.000000Z",
  "created_at": "2026-01-03T14:00:00.000000Z"
}
```

**Sample Response (200 OK) - Failed:**

```json
{
  "id": 42,
  "file_name": "corrupted_deck.apkg",
  "status": "failed",
  "progress": 23,
  "total_cards": 500,
  "imported_cards": 115,
  "error_message": "Failed to extract media: Invalid ZIP archive structure",
  "started_at": "2026-01-03T14:00:15.000000Z",
  "completed_at": "2026-01-03T14:01:05.000000Z",
  "created_at": "2026-01-03T14:00:00.000000Z"
}
```

**Error Responses:**

**404 Not Found:**
```json
{
  "message": "No query results for model [App\\Models\\Import] 42"
}
```

**403 Forbidden** - Import belongs to another user:
```json
{
  "message": "This action is unauthorized."
}
```

**401 Unauthorized:**
```json
{
  "message": "Unauthenticated."
}
```

---

### List Import History

Retrieve a paginated list of all imports for the authenticated user.

**Endpoint:** `GET /api/import`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

**Query Parameters:**

| Parameter | Type | Required | Default | Description |
|-----------|------|----------|---------|-------------|
| per_page | integer | No | 15 | Number of imports per page (max: 100) |
| page | integer | No | 1 | Page number |

**Sample Request:**

```
GET /api/import?per_page=20&page=1
```

**Sample Response (200 OK):**

```json
{
  "data": [
    {
      "id": 45,
      "file_name": "Spanish_Verbs.apkg",
      "status": "completed",
      "progress": 100,
      "total_cards": 250,
      "imported_cards": 250,
      "error_message": null,
      "started_at": "2026-01-03T15:30:00.000000Z",
      "completed_at": "2026-01-03T15:31:20.000000Z",
      "created_at": "2026-01-03T15:29:45.000000Z"
    },
    {
      "id": 44,
      "file_name": "French_Basics.apkg",
      "status": "completed",
      "progress": 100,
      "total_cards": 180,
      "imported_cards": 180,
      "error_message": null,
      "started_at": "2026-01-03T10:15:00.000000Z",
      "completed_at": "2026-01-03T10:16:05.000000Z",
      "created_at": "2026-01-03T10:14:30.000000Z"
    },
    {
      "id": 43,
      "file_name": "Chemistry_Terms.apkg",
      "status": "failed",
      "progress": 0,
      "total_cards": null,
      "imported_cards": null,
      "error_message": "Invalid Anki database schema",
      "started_at": "2026-01-02T16:20:00.000000Z",
      "completed_at": "2026-01-02T16:20:02.000000Z",
      "created_at": "2026-01-02T16:19:55.000000Z"
    },
    {
      "id": 42,
      "file_name": "Japanese_Vocabulary.apkg",
      "status": "processing",
      "progress": 67,
      "total_cards": 500,
      "imported_cards": 335,
      "error_message": null,
      "started_at": "2026-01-03T14:00:15.000000Z",
      "completed_at": null,
      "created_at": "2026-01-03T14:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 20,
    "total": 45
  }
}
```

**Error Responses:**

**401 Unauthorized:**
```json
{
  "message": "Unauthenticated."
}
```

---

## Import Status Values

The `status` field indicates the current state of the import:

| Status | Description |
|--------|-------------|
| `pending` | Import has been queued but not yet started |
| `processing` | Import is currently being processed |
| `completed` | Import finished successfully |
| `failed` | Import encountered an error and could not complete |

---

## Progress Tracking

The import provides detailed progress information:

### Progress Fields

| Field | Type | Description |
|-------|------|-------------|
| progress | integer | Overall progress percentage (0-100) |
| total_cards | integer\|null | Total number of cards in the deck (null until processing starts) |
| imported_cards | integer\|null | Number of cards successfully imported so far |

### Progress Calculation

```
progress = (imported_cards / total_cards) × 100
```

### Polling Recommendations

For real-time progress updates, implement polling:

```javascript
async function pollImportStatus(importId, token) {
  const response = await fetch(`https://api.octii.com/api/import/${importId}`, {
    headers: {
      'Authorization': `Bearer ${token}`,
      'Accept': 'application/json'
    }
  });

  const data = await response.json();

  if (data.status === 'processing' || data.status === 'pending') {
    // Continue polling every 2 seconds
    setTimeout(() => pollImportStatus(importId, token), 2000);
  } else if (data.status === 'completed') {
    console.log('Import completed successfully!');
  } else if (data.status === 'failed') {
    console.error('Import failed:', data.error_message);
  }

  return data;
}
```

**Recommended Polling Intervals:**
- Active import: Every 2-3 seconds
- Background monitoring: Every 10-15 seconds

---

## Error Handling

### Common Import Errors

| Error Message | Cause | Solution |
|--------------|-------|----------|
| "Invalid Anki database schema" | Corrupted or incompatible .apkg file | Verify the file is a valid Anki deck export |
| "Failed to extract media: Invalid ZIP archive" | Corrupted ZIP structure | Re-export the deck from Anki |
| "Database file not found in package" | Missing collection.anki2 or collection.anki21 | Ensure the .apkg file was properly exported |
| "Unsupported Anki version" | Deck uses features from newer Anki versions | Update Octii or use a compatible Anki version |
| "Media file exceeds size limit" | Individual media file too large | Reduce media file sizes before exporting |

### Partial Import Handling

If an import fails partway through:
- Already imported cards are retained
- The deck is created with partial data
- The `imported_cards` field shows how many cards were successfully imported
- The `error_message` field contains details about the failure

---

## File Size and Limits

| Limit | Value |
|-------|-------|
| Maximum file size | 100 MB |
| Supported file types | .apkg or .zip (must contain valid Anki collection) |
| Maximum cards per import | No limit (performance may vary) |
| Maximum media file size | 10 MB per file |
| Concurrent imports per user | 5 (queued automatically) |

---

## Import Data Mapping

### How Anki Data Maps to Octii

| Anki Field | Octii Field | Notes |
|------------|-------------|-------|
| Deck name | `deck.name` | Nested decks use `::` separator in Anki, mapped to parent-child in Octii |
| Note (front) | `card.front` | HTML content preserved |
| Note (back) | `card.back` | HTML content preserved |
| Media files | `card_media` | Images, audio, and video extracted and stored |
| Card ID | `card.external_id` | Original Anki card ID preserved for reference |
| Note type | `card.card_type` | Anki note type name |
| Tags | `tags` | Anki tags mapped to Octii tag system |

### FSRS Data Preservation

If the Anki deck uses FSRS (Free Spaced Repetition Scheduler):
- Scheduling parameters are preserved
- Review history is imported
- Card states are maintained

---

## WebSocket Support (Future)

For real-time progress updates without polling, WebSocket support will be added:

```javascript
// Coming soon
const ws = new WebSocket('wss://api.octii.com/ws');
ws.send(JSON.stringify({
  type: 'subscribe',
  channel: `import.${importId}`
}));

ws.onmessage = (event) => {
  const data = JSON.parse(event.data);
  console.log('Progress:', data.progress);
};
```

---

## Best Practices

1. **File Validation**: Validate files on the client side before upload (check extension is .apkg or .zip and size)
2. **Progress Tracking**: Implement polling with exponential backoff for completed/failed imports
3. **Error Display**: Show clear error messages to users with suggested actions
4. **User Feedback**: Display progress bar during import
5. **History Management**: Allow users to view and manage their import history
6. **Retry Logic**: Implement retry mechanism for failed imports (after user fixes the file)
7. **Batch Imports**: If importing multiple decks, queue them sequentially to avoid overwhelming the server
8. **File Format**: Both .apkg and .zip extensions are supported as long as the file contains a valid Anki collection

---

## Example Implementation

### Complete Import Flow (React/TypeScript)

```typescript
import { useState } from 'react';

interface ImportStatus {
  id: number;
  status: 'pending' | 'processing' | 'completed' | 'failed';
  progress: number;
  file_name: string;
  error_message?: string;
}

function DeckImporter({ token }: { token: string }) {
  const [importing, setImporting] = useState(false);
  const [importStatus, setImportStatus] = useState<ImportStatus | null>(null);

  const handleFileUpload = async (file: File) => {
    // Validate file
    const validExtensions = ['.apkg', '.zip'];
    const hasValidExtension = validExtensions.some(ext => file.name.toLowerCase().endsWith(ext));

    if (!hasValidExtension) {
      alert('Please upload an .apkg or .zip file');
      return;
    }

    if (file.size > 100 * 1024 * 1024) {
      alert('File size must not exceed 100MB');
      return;
    }

    // Upload file
    const formData = new FormData();
    formData.append('file', file);

    try {
      setImporting(true);

      const response = await fetch('https://api.octii.com/api/import', {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${token}`,
        },
        body: formData,
      });

      const data = await response.json();

      if (!response.ok) {
        throw new Error(data.message || 'Upload failed');
      }

      // Start polling for status
      pollStatus(data.import_id);
    } catch (error) {
      console.error('Import error:', error);
      setImporting(false);
    }
  };

  const pollStatus = async (importId: number) => {
    try {
      const response = await fetch(`https://api.octii.com/api/import/${importId}`, {
        headers: {
          'Authorization': `Bearer ${token}`,
          'Accept': 'application/json',
        },
      });

      const status: ImportStatus = await response.json();
      setImportStatus(status);

      if (status.status === 'processing' || status.status === 'pending') {
        // Continue polling
        setTimeout(() => pollStatus(importId), 2000);
      } else {
        // Import finished (completed or failed)
        setImporting(false);
      }
    } catch (error) {
      console.error('Status check error:', error);
      setImporting(false);
    }
  };

  return (
    <div>
      <input
        type="file"
        accept=".apkg,.zip"
        onChange={(e) => e.target.files?.[0] && handleFileUpload(e.target.files[0])}
        disabled={importing}
      />

      {importStatus && (
        <div>
          <p>Status: {importStatus.status}</p>
          <p>Progress: {importStatus.progress}%</p>
          {importStatus.status === 'processing' && (
            <progress value={importStatus.progress} max={100} />
          )}
          {importStatus.status === 'failed' && (
            <p style={{ color: 'red' }}>Error: {importStatus.error_message}</p>
          )}
          {importStatus.status === 'completed' && (
            <p style={{ color: 'green' }}>Import completed successfully!</p>
          )}
        </div>
      )}
    </div>
  );
}
```

---

## Common Error Codes

| Status Code | Description |
|-------------|-------------|
| 201 | Import started successfully |
| 200 | Import status retrieved |
| 400 | Bad request |
| 401 | Unauthorized (invalid or missing token) |
| 403 | Forbidden (import belongs to another user) |
| 404 | Import not found |
| 422 | Unprocessable Entity (validation errors) |
| 500 | Internal server error |

---

## Next Steps

- [Authentication API Documentation](./authentication-api-documentation.md)
- [Decks and Cards API Documentation](./decks-cards-api-documentation.md)
- [Review API Documentation](./review-api-documentation.md)
- [Statistics API Documentation](./statistics-api-documentation.md)


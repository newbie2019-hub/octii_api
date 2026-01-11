# Deck Update API Documentation

## Overview

Endpoints for updating deck details and cover photos.

## Base URL

```
http://your-domain.com/api
```

## Authentication

All endpoints require authentication using Laravel Sanctum:

```
Authorization: Bearer {your-token}
```

---

## Update Deck

Update deck details including name, description, tags, and cover photo.

**Endpoint:** `PUT /api/decks/{id}` or `PATCH /api/decks/{id}`

### Request Body

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `name` | string | Yes | Deck name (max 255 chars) |
| `description` | string | No | Deck description (max 1000 chars) |
| `parent_id` | integer | No | Parent deck ID for nested decks |
| `tag_ids` | array | No | Array of tag IDs to associate |
| `cover` | string | No | Temp filename from `/api/upload/temp` |

> **Note:** `name` is required for all update requests. Include the existing name if only updating other fields.

---

### Update Name Only

**Request:**
```json
{
  "name": "New Deck Name"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Deck updated successfully",
  "data": {
    "id": 5,
    "user_id": 1,
    "name": "New Deck Name",
    "description": "Existing description",
    "cover_url": null,
    "tags": [],
    "cards_count": 50,
    "created_at": "2026-01-03T10:30:00Z",
    "updated_at": "2026-01-11T15:00:00Z"
  }
}
```

---

### Update Description Only

**Request:**
```json
{
  "name": "Existing Deck Name",
  "description": "Updated description here"
}
```

---

### Update Tags Only

**Request:**
```json
{
  "name": "Existing Deck Name",
  "tag_ids": [1, 3, 5]
}
```

To remove all tags:
```json
{
  "name": "Existing Deck Name",
  "tag_ids": []
}
```

---

### Update Multiple Fields

**Request:**
```json
{
  "name": "Updated Deck Name",
  "description": "New description",
  "tag_ids": [2, 4]
}
```

---

## Update Cover Photo

Updating the cover photo requires two steps.

### Step 1: Upload Image to Temp Storage

**Endpoint:** `POST /api/upload/temp`

**Content-Type:** `multipart/form-data`

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `file` | file | Yes | Image file (max 10MB) |

**Response (200 OK):**
```json
{
  "success": true,
  "filename": "1704276000_abc12345_cover-image.jpg",
  "url": "http://your-domain.com/storage/temp/1704276000_abc12345_cover-image.jpg",
  "mime_type": "image/jpeg",
  "size": 45678
}
```

### Step 2: Update Deck with Temp Filename

**Endpoint:** `PATCH /api/decks/{id}`

**Request:**
```json
{
  "name": "Existing Deck Name",
  "cover": "1704276000_abc12345_cover-image.jpg"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "Deck updated successfully",
  "data": {
    "id": 5,
    "user_id": 1,
    "name": "Existing Deck Name",
    "description": "Deck description",
    "cover_url": "http://your-domain.com/storage/decks/5/covers/1704276000_abc12345_cover-image.jpg",
    "tags": [],
    "cards_count": 50,
    "created_at": "2026-01-03T10:30:00Z",
    "updated_at": "2026-01-11T15:00:00Z"
  }
}
```

---

## Error Responses

### Validation Error (422)

```json
{
  "message": "The name field is required.",
  "errors": {
    "name": ["The deck name is required"],
    "cover": ["The cover file does not exist in temporary storage. Please upload it again."]
  }
}
```

### Not Found (404)

```json
{
  "success": false,
  "message": "Deck not found"
}
```

### Unauthorized (401)

```json
{
  "message": "Unauthenticated."
}
```


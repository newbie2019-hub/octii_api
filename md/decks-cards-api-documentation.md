# Decks and Cards API Documentation

This document provides detailed information about the Decks and Cards management endpoints in the Octii API.

## Table of Contents

- [Overview](#overview)
- [Deck Endpoints](#deck-endpoints)
  - [List All Decks](#list-all-decks)
  - [Create Deck](#create-deck)
  - [Get Deck](#get-deck)
  - [Update Deck](#update-deck)
  - [Delete Deck](#delete-deck)
- [Card Endpoints](#card-endpoints)
  - [List Cards](#list-cards)
  - [Create Card](#create-card)
  - [Get Card](#get-card)
  - [Update Card](#update-card)
  - [Delete Card](#delete-card)
  - [Toggle Card Suspension](#toggle-card-suspension)
  - [Bulk Delete Cards](#bulk-delete-cards)

---

## Overview

The Decks and Cards API allows you to manage flashcard decks and their associated cards. Key features include:

- Hierarchical deck structure (parent-child relationships)
- Rich media support (images, audio, video)
- Card tagging system
- Base64 and multipart file upload support
- Bulk operations
- Card suspension for temporary exclusion from reviews

All endpoints require authentication via Bearer token.

---

## Deck Endpoints

### List All Decks

Retrieve a paginated list of all decks belonging to the authenticated user.

**Endpoint:** `GET /api/decks`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

**Query Parameters:**

| Parameter | Type | Required | Default | Description |
|-----------|------|----------|---------|-------------|
| per_page | integer | No | 15 | Number of decks per page (max: 100) |

**Sample Request:**

```
GET /api/decks?per_page=20
```

**Sample Response (200 OK):**

```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user_id": 1,
      "parent_id": null,
      "name": "Japanese Vocabulary",
      "description": "Basic Japanese words and phrases",
      "cards_count": 150,
      "children_count": 2,
      "created_at": "2026-01-01T10:00:00.000000Z",
      "updated_at": "2026-01-02T15:30:00.000000Z"
    },
    {
      "id": 2,
      "user_id": 1,
      "parent_id": 1,
      "name": "Japanese - Hiragana",
      "description": "Hiragana characters",
      "cards_count": 46,
      "children_count": 0,
      "created_at": "2026-01-01T11:00:00.000000Z",
      "updated_at": "2026-01-01T11:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 20,
    "total": 94
  }
}
```

---

### Create Deck

Create a new deck with optional cards and media.

**Endpoint:** `POST /api/decks`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| name | string | Yes | Deck name (max 255 characters) |
| description | string | No | Deck description (max 1000 characters) |
| parent_id | integer | No | ID of parent deck (must belong to user) |
| cards | array | No | Array of cards to create (max 1000) |
| cards[].front | string | Yes* | Card front content (*required if cards provided) |
| cards[].back | string | Yes* | Card back content (*required if cards provided) |
| cards[].external_id | string | No | External identifier (max 255 characters) |
| cards[].card_type | string | No | Card type (max 50 characters) |
| cards[].media | array | No | Array of media files (max 10 per card) |
| cards[].media[].media_type | string | Yes* | Media type: `image`, `audio`, or `video` |
| cards[].media[].file | file | Yes* | Media file (max 10MB) |
| cards[].media[].position | integer | No | Display position (min: 0) |

**Sample Request (JSON with Base64 Media):**

```json
{
  "name": "Spanish Basics",
  "description": "Essential Spanish vocabulary and phrases",
  "parent_id": null,
  "cards": [
    {
      "front": "Hello",
      "back": "Hola",
      "card_type": "basic",
      "media": [
        {
          "media_type": "audio",
          "base64": "data:audio/mpeg;base64,//uQxAAAAAAAAAAAAAAAAAAAAAAASW5mb...",
          "file_name": "hola.mp3",
          "mime_type": "audio/mpeg",
          "position": 0
        }
      ]
    },
    {
      "front": "Goodbye",
      "back": "Adiós",
      "card_type": "basic"
    }
  ]
}
```

**Sample Request (Multipart with File Upload):**

```
POST /api/decks
Content-Type: multipart/form-data

name=Spanish Basics
description=Essential Spanish vocabulary and phrases
cards[0][front]=Hello
cards[0][back]=Hola
cards[0][media][0][media_type]=audio
cards[0][media][0][file]={binary file data}
cards[0][media][0][position]=0
cards[1][front]=Goodbye
cards[1][back]=Adiós
```

**Sample Response (201 Created):**

```json
{
  "success": true,
  "message": "Deck created successfully",
  "data": {
    "id": 10,
    "user_id": 1,
    "parent_id": null,
    "name": "Spanish Basics",
    "description": "Essential Spanish vocabulary and phrases",
    "cards_count": 2,
    "children_count": 0,
    "created_at": "2026-01-03T12:00:00.000000Z",
    "updated_at": "2026-01-03T12:00:00.000000Z"
  }
}
```

**Error Responses:**

**422 Unprocessable Entity** - Validation errors:
```json
{
  "message": "The name field is required.",
  "errors": {
    "name": [
      "The name field is required."
    ],
    "cards.0.front": [
      "Each card must have a front side"
    ]
  }
}
```

---

### Get Deck

Retrieve a specific deck by ID.

**Endpoint:** `GET /api/decks/{id}`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| id | integer | Yes | Deck ID |

**Sample Request:**

```
GET /api/decks/10
```

**Sample Response (200 OK):**

```json
{
  "success": true,
  "data": {
    "id": 10,
    "user_id": 1,
    "parent_id": null,
    "name": "Spanish Basics",
    "description": "Essential Spanish vocabulary and phrases",
    "cards_count": 2,
    "children_count": 0,
    "created_at": "2026-01-03T12:00:00.000000Z",
    "updated_at": "2026-01-03T12:00:00.000000Z"
  }
}
```

**Error Responses:**

**404 Not Found:**
```json
{
  "success": false,
  "message": "Deck not found"
}
```

**403 Forbidden** - Deck belongs to another user:
```json
{
  "error": "Unauthorized"
}
```

---

### Update Deck

Update an existing deck.

**Endpoint:** `PUT /api/decks/{id}` or `PATCH /api/decks/{id}`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| id | integer | Yes | Deck ID |

**Request Body:**

Same structure as Create Deck. All fields are optional for PATCH requests.

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| name | string | No | Deck name (max 255 characters) |
| description | string | No | Deck description (max 1000 characters) |
| parent_id | integer | No | ID of parent deck |

**Sample Request:**

```json
{
  "name": "Spanish Fundamentals",
  "description": "Updated description for Spanish basics"
}
```

**Sample Response (200 OK):**

```json
{
  "success": true,
  "message": "Deck updated successfully",
  "data": {
    "id": 10,
    "user_id": 1,
    "parent_id": null,
    "name": "Spanish Fundamentals",
    "description": "Updated description for Spanish basics",
    "cards_count": 2,
    "children_count": 0,
    "created_at": "2026-01-03T12:00:00.000000Z",
    "updated_at": "2026-01-03T13:00:00.000000Z"
  }
}
```

**Error Responses:**

**404 Not Found:**
```json
{
  "success": false,
  "message": "Deck not found"
}
```

---

### Delete Deck

Delete a deck and all its cards.

**Endpoint:** `DELETE /api/decks/{id}`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| id | integer | Yes | Deck ID |

**Sample Request:**

```
DELETE /api/decks/10
```

**Sample Response (200 OK):**

```json
{
  "success": true,
  "message": "Deck deleted successfully"
}
```

**Error Responses:**

**404 Not Found:**
```json
{
  "success": false,
  "message": "Deck not found"
}
```

**Notes:**
- Deleting a deck will also delete all cards within it
- Media files associated with cards are also removed
- Child decks are not automatically deleted (parent_id is set to null)

---

## Card Endpoints

### List Cards

Retrieve a paginated list of cards for a specific deck.

**Endpoint:** `GET /api/decks/{deck}/cards`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| deck | integer | Yes | Deck ID |

**Query Parameters:**

| Parameter | Type | Required | Default | Description |
|-----------|------|----------|---------|-------------|
| per_page | integer | No | 15 | Number of cards per page |

**Sample Request:**

```
GET /api/decks/10/cards?per_page=25
```

**Sample Response (200 OK):**

```json
{
  "success": true,
  "data": [
    {
      "id": 100,
      "deck_id": 10,
      "front": "Hello",
      "back": "Hola",
      "external_id": null,
      "card_type": "basic",
      "media_count": 1,
      "created_at": "2026-01-03T12:00:00.000000Z",
      "updated_at": "2026-01-03T12:00:00.000000Z"
    },
    {
      "id": 101,
      "deck_id": 10,
      "front": "Goodbye",
      "back": "Adiós",
      "external_id": null,
      "card_type": "basic",
      "media_count": 0,
      "created_at": "2026-01-03T12:00:00.000000Z",
      "updated_at": "2026-01-03T12:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "per_page": 25,
    "total": 2
  }
}
```

**Error Responses:**

**403 Forbidden** - Deck belongs to another user:
```json
{
  "error": "Unauthorized"
}
```

---

### Create Card

Create a new card in a specific deck.

**Endpoint:** `POST /api/decks/{deck}/cards`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| deck | integer | Yes | Deck ID |

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| front | string | Yes | Card front content (max 10000 characters) |
| back | string | Yes | Card back content (max 10000 characters) |
| external_id | string | No | External identifier (max 255 characters) |
| card_type | string | No | Card type (max 50 characters) |
| media | array | No | Array of media files (max 10) |
| media[].media_type | string | Yes* | Media type: `image`, `audio`, or `video` |
| media[].file | file | Yes** | Media file (max 10MB) |
| media[].base64 | string | Yes** | Base64 encoded media data |
| media[].file_name | string | Yes*** | File name (required with base64) |
| media[].mime_type | string | Yes*** | MIME type (required with base64) |
| media[].position | integer | No | Display position |
| tag_ids | array | No | Array of tag IDs to associate |

*Required if media provided
**Either file or base64 required
***Required when using base64

**Sample Request (with Base64 Media):**

```json
{
  "front": "Thank you",
  "back": "Gracias",
  "card_type": "basic",
  "media": [
    {
      "media_type": "audio",
      "base64": "data:audio/mpeg;base64,//uQxAAAAAAAAAAAAAAAAAAAAAAASW5mb...",
      "file_name": "gracias.mp3",
      "mime_type": "audio/mpeg",
      "position": 0
    }
  ],
  "tag_ids": [1, 3, 5]
}
```

**Sample Response (201 Created):**

```json
{
  "success": true,
  "message": "Card created successfully",
  "data": {
    "id": 102,
    "deck_id": 10,
    "front": "Thank you",
    "back": "Gracias",
    "external_id": null,
    "card_type": "basic",
    "media_count": 1,
    "created_at": "2026-01-03T14:00:00.000000Z",
    "updated_at": "2026-01-03T14:00:00.000000Z"
  }
}
```

**Error Responses:**

**403 Forbidden:**
```json
{
  "error": "Unauthorized"
}
```

**422 Unprocessable Entity:**
```json
{
  "message": "The card front content is required",
  "errors": {
    "front": ["The card front content is required"],
    "media.0.file": ["Media file size must not exceed 10MB"]
  }
}
```

---

### Get Card

Retrieve a specific card from a deck.

**Endpoint:** `GET /api/decks/{deck}/cards/{card}`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| deck | integer | Yes | Deck ID |
| card | integer | Yes | Card ID |

**Sample Request:**

```
GET /api/decks/10/cards/102
```

**Sample Response (200 OK):**

```json
{
  "success": true,
  "data": {
    "id": 102,
    "deck_id": 10,
    "front": "Thank you",
    "back": "Gracias",
    "external_id": null,
    "card_type": "basic",
    "media_count": 1,
    "created_at": "2026-01-03T14:00:00.000000Z",
    "updated_at": "2026-01-03T14:00:00.000000Z"
  }
}
```

**Error Responses:**

**403 Forbidden:**
```json
{
  "error": "Unauthorized"
}
```

---

### Update Card

Update an existing card.

**Endpoint:** `PUT /api/decks/{deck}/cards/{card}` or `PATCH /api/decks/{deck}/cards/{card}`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| deck | integer | Yes | Deck ID |
| card | integer | Yes | Card ID |

**Request Body:**

Same structure as Create Card. All fields are optional.

**Sample Request:**

```json
{
  "front": "Thank you very much",
  "back": "Muchas gracias"
}
```

**Sample Response (200 OK):**

```json
{
  "success": true,
  "message": "Card updated successfully",
  "data": {
    "id": 102,
    "deck_id": 10,
    "front": "Thank you very much",
    "back": "Muchas gracias",
    "external_id": null,
    "card_type": "basic",
    "media_count": 1,
    "created_at": "2026-01-03T14:00:00.000000Z",
    "updated_at": "2026-01-03T15:00:00.000000Z"
  }
}
```

**Error Responses:**

**403 Forbidden:**
```json
{
  "error": "Unauthorized"
}
```

---

### Delete Card

Delete a specific card from a deck.

**Endpoint:** `DELETE /api/decks/{deck}/cards/{card}`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| deck | integer | Yes | Deck ID |
| card | integer | Yes | Card ID |

**Sample Request:**

```
DELETE /api/decks/10/cards/102
```

**Sample Response (200 OK):**

```json
{
  "success": true,
  "message": "Card deleted successfully"
}
```

**Error Responses:**

**403 Forbidden:**
```json
{
  "error": "Unauthorized"
}
```

**Notes:**
- Deleting a card also removes all associated media files
- Review history for the card is preserved for analytics

---

### Toggle Card Suspension

Suspend or unsuspend a card. Suspended cards are excluded from review sessions.

**Endpoint:** `POST /api/decks/{deck}/cards/{card}/toggle-suspend`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| deck | integer | Yes | Deck ID |
| card | integer | Yes | Card ID |

**Request Body:** None

**Sample Request:**

```
POST /api/decks/10/cards/100/toggle-suspend
```

**Sample Response (200 OK) - Card Suspended:**

```json
{
  "success": true,
  "message": "Card suspended",
  "data": {
    "id": 100,
    "deck_id": 10,
    "front": "Hello",
    "back": "Hola",
    "external_id": null,
    "card_type": "basic",
    "media_count": 1,
    "created_at": "2026-01-03T12:00:00.000000Z",
    "updated_at": "2026-01-03T16:00:00.000000Z"
  }
}
```

**Sample Response (200 OK) - Card Unsuspended:**

```json
{
  "success": true,
  "message": "Card unsuspended",
  "data": {
    "id": 100,
    "deck_id": 10,
    "front": "Hello",
    "back": "Hola",
    "external_id": null,
    "card_type": "basic",
    "media_count": 1,
    "created_at": "2026-01-03T12:00:00.000000Z",
    "updated_at": "2026-01-03T16:30:00.000000Z"
  }
}
```

**Error Responses:**

**403 Forbidden:**
```json
{
  "error": "Unauthorized"
}
```

---

### Bulk Delete Cards

Delete multiple cards from a deck in a single request.

**Endpoint:** `POST /api/decks/{deck}/cards/bulk-delete`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| deck | integer | Yes | Deck ID |

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| card_ids | array | Yes | Array of card IDs to delete (min: 1) |
| card_ids.* | integer | Yes | Must be valid card ID in the deck |

**Sample Request:**

```json
{
  "card_ids": [100, 101, 102]
}
```

**Sample Response (200 OK):**

```json
{
  "success": true,
  "message": "3 card(s) deleted successfully",
  "deleted_count": 3
}
```

**Error Responses:**

**403 Forbidden:**
```json
{
  "error": "Unauthorized"
}
```

**422 Unprocessable Entity:**
```json
{
  "message": "The card_ids field is required.",
  "errors": {
    "card_ids": ["The card_ids field is required."],
    "card_ids.0": ["The selected card_ids.0 is invalid."]
  }
}
```

---

## Media Support

### Supported Media Types

- **Images**: JPEG, PNG, GIF, WebP
- **Audio**: MP3, WAV, OGG, M4A
- **Video**: MP4, WebM, OGV

### Media Upload Methods

#### 1. Multipart Form Data

Use standard file uploads with `multipart/form-data`:

```
Content-Type: multipart/form-data

cards[0][media][0][media_type]=image
cards[0][media][0][file]={binary data}
```

#### 2. Base64 Encoding

Embed media directly in JSON:

```json
{
  "media": [
    {
      "media_type": "image",
      "base64": "data:image/png;base64,iVBORw0KGgo...",
      "file_name": "example.png",
      "mime_type": "image/png"
    }
  ]
}
```

### Media Limits

- Maximum file size: **10 MB per file**
- Maximum files per card: **10 files**
- Maximum cards per deck creation: **1000 cards**

---

## Common Error Codes

| Status Code | Description |
|-------------|-------------|
| 200 | Success |
| 201 | Resource created successfully |
| 400 | Bad request |
| 401 | Unauthorized (invalid or missing token) |
| 403 | Forbidden (insufficient permissions) |
| 404 | Resource not found |
| 422 | Unprocessable Entity (validation errors) |
| 500 | Internal server error |

---

## Best Practices

1. **Pagination**: Use appropriate `per_page` values to balance performance and data volume
2. **Media**: Prefer multipart uploads for large files; use base64 for small files or when JSON-only is required
3. **Bulk Operations**: Use bulk delete for removing multiple cards to reduce API calls
4. **Hierarchical Structure**: Organize decks using parent-child relationships for better management
5. **Card Suspension**: Use suspension instead of deletion for temporary removal from reviews
6. **External IDs**: Use `external_id` for tracking cards from external sources (e.g., Anki imports)

---

## Next Steps

- [Authentication API Documentation](./authentication-api-documentation.md)
- [Import API Documentation](./import-api-documentation.md)
- [Review API Documentation](./review-api-documentation.md)


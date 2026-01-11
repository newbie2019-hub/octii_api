# Deck Creation API

## Overview

Creating a deck with cover and card media is a two-step process:
1. Upload files to temporary storage
2. Create the deck/cards using the returned filenames

---

## Step 1: Upload Files to Temporary Storage

Upload any files (cover images, card media) to temp storage first.

### Endpoint

```
POST /api/upload/temp
```

### Headers

```
Authorization: Bearer {token}
Content-Type: multipart/form-data
```

### Request

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| file | file | Yes | The file to upload (max 10MB) |
| type | string | No | File type: `image`, `audio`, `video`, `document` |

### Response (201 Created)

```json
{
  "success": true,
  "message": "File uploaded to temporary storage",
  "data": {
    "filename": "my-cover_1736523456_abc12345.png",
    "original_name": "my-cover.png",
    "mime_type": "image/png",
    "size": 102400,
    "url": "https://api.example.com/storage/temp/my-cover_1736523456_abc12345.png"
  }
}
```

> **Note:** Save the `filename` value - you'll need it in Step 2.

---

## Step 2: Create Deck

Create a deck using the temp filenames from Step 1.

### Endpoint

```
POST /api/decks
```

### Headers

```
Authorization: Bearer {token}
Content-Type: application/json
```

### Request

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| name | string | Yes | Deck name (max 255) |
| description | string | No | Deck description (max 1000) |
| cover | string | No | Temp filename from Step 1 |
| parent_id | integer | No | Parent deck ID for subdecks |
| tag_ids | array | No | Array of tag IDs |
| cards | array | No | Array of cards to create |

#### Card Object

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| front | string | Yes | Front content |
| back | string | Yes | Back content |
| card_type | string | No | Card type (e.g., `basic`, `cloze`) |
| external_id | string | No | External reference ID |
| media | array | No | Array of media objects |

#### Card Media Object

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| filename | string | Yes | Temp filename from Step 1 |
| media_type | string | Yes | `image`, `audio`, or `video` |
| position | integer | No | Display order |

### Example Request

```json
{
  "name": "Japanese Vocabulary",
  "description": "Common Japanese words and phrases",
  "cover": "my-cover_1736523456_abc12345.png",
  "tag_ids": [1, 2],
  "cards": [
    {
      "front": "こんにちは",
      "back": "Hello",
      "card_type": "basic"
    },
    {
      "front": "What is this?",
      "back": "Cat (猫)",
      "card_type": "image",
      "media": [
        {
          "filename": "cat-image_1736523460_xyz98765.jpg",
          "media_type": "image",
          "position": 0
        }
      ]
    }
  ]
}
```

### Response (201 Created)

```json
{
  "success": true,
  "message": "Deck created successfully",
  "data": {
    "id": 1,
    "user_id": 1,
    "parent_id": null,
    "name": "Japanese Vocabulary",
    "description": "Common Japanese words and phrases",
    "cover_url": "https://api.example.com/storage/decks/1/covers/my-cover_1736523456_abc12345.png",
    "cards_count": 2,
    "tags": [
      { "id": 1, "name": "japanese", "color": "#e74c3c" },
      { "id": 2, "name": "vocabulary", "color": "#3498db" }
    ],
    "mastery_percentage": 0,
    "new_count": 2,
    "due_count": 0,
    "created_at": "2026-01-10T15:30:00+00:00",
    "updated_at": "2026-01-10T15:30:00+00:00"
  }
}
```

---

## Add Card to Deck

Add a single card to an existing deck.

### Endpoint

```
POST /api/decks/{deck_id}/cards
```

### Headers

```
Authorization: Bearer {token}
Content-Type: application/json
```

### Request

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| front | string | Yes | Front content (max 10000) |
| back | string | Yes | Back content (max 10000) |
| card_type | string | No | Card type (e.g., `basic`, `cloze`) |
| external_id | string | No | External reference ID |
| tag_ids | array | No | Array of tag IDs |
| media | array | No | Array of media objects |

### Example Request

```json
{
  "front": "ありがとう",
  "back": "Thank you",
  "card_type": "basic",
  "tag_ids": [1],
  "media": [
    {
      "filename": "audio_1736523470_def45678.mp3",
      "media_type": "audio",
      "position": 0
    }
  ]
}
```

### Response (201 Created)

```json
{
  "success": true,
  "message": "Card created successfully",
  "data": {
    "id": 3,
    "deck_id": 1,
    "front": "ありがとう",
    "back": "Thank you",
    "card_type": "basic",
    "external_id": null,
    "media": [
      {
        "id": 1,
        "media_type": "audio",
        "url": "https://api.example.com/storage/cards/3/audio/audio_1736523470_def45678.mp3"
      }
    ],
    "tags": [
      { "id": 1, "name": "japanese", "color": "#e74c3c" }
    ],
    "created_at": "2026-01-10T15:35:00+00:00",
    "updated_at": "2026-01-10T15:35:00+00:00"
  }
}
```

---

## Update Card

```
PUT /api/decks/{deck_id}/cards/{card_id}
```

Same fields as add card. All fields are optional for updates.

---

## Delete Card

```
DELETE /api/decks/{deck_id}/cards/{card_id}
```

### Response (200 OK)

```json
{
  "success": true,
  "message": "Card deleted successfully"
}
```

---

## Update Deck

```
PUT /api/decks/{id}
```

Same request body as create. Providing a new `cover` filename will replace the existing cover.

---

## Delete Temporary File

If you uploaded a file but no longer need it:

```
DELETE /api/upload/temp/{filename}
```

### Response (200 OK)

```json
{
  "success": true,
  "message": "Temporary file deleted"
}
```

---

## Error Responses

### 422 Validation Error

```json
{
  "message": "The name field is required.",
  "errors": {
    "name": ["The name field is required."]
  }
}
```

### 401 Unauthorized

```json
{
  "message": "Unauthenticated."
}
```

### 404 Not Found

```json
{
  "success": false,
  "message": "Deck not found"
}
```


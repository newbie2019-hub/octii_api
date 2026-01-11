# Deck Management API Documentation

## Overview

This API provides comprehensive endpoints for managing decks, cards, and card media in the Octii application. The system supports creating decks with nested cards, attaching multiple media files to cards, and hierarchical deck organization.

## Base URL

```
http://your-domain.com/api
```

## Authentication

All endpoints require authentication using Laravel Sanctum. Include the bearer token in the Authorization header:

```
Authorization: Bearer {your-token}
```

---

## Endpoints

### 1. List All Decks

Get a paginated list of all decks belonging to the authenticated user.

**Endpoint:** `GET /api/decks`

**Query Parameters:**
- `per_page` (optional): Number of items per page (default: 15)
- `page` (optional): Page number

**Request Example:**
```bash
curl -X GET "http://your-domain.com/api/decks?per_page=10&page=1" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

**Response Example (200 OK):**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "user_id": 1,
      "parent_id": null,
      "name": "Spanish Vocabulary",
      "description": "Common Spanish words and phrases",
      "cards_count": 50,
      "parent": null,
      "children": [],
      "children_count": 2,
      "tags": [
        { "id": 1, "name": "language", "color": "#3b82f6" }
      ],
      "mastery_percentage": 65.5,
      "new_count": 15,
      "due_count": 8,
      "accuracy": 82.5,
      "last_studied_at": "2026-01-03T10:00:00+00:00",
      "has_been_studied": true,
      "created_at": "2026-01-03T10:00:00+00:00",
      "updated_at": "2026-01-03T10:00:00+00:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 10,
    "total": 25
  }
}
```

**Response Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `cards_count` | integer | Total number of cards in the deck (including subdecks) |
| `new_count` | integer | Number of new cards that haven't been studied yet |
| `due_count` | integer | Number of cards due for review (**excludes new cards**) |
| `mastery_percentage` | float | Overall deck mastery (0-100) |
| `accuracy` | float | Accuracy from the latest study session |
| `last_studied_at` | string | ISO 8601 timestamp of last study session |
| `has_been_studied` | boolean | Whether the deck has ever been studied |

**Note:** `due_count` only counts cards in `learning`, `review`, or `relearning` states where the due date has passed. New cards are NOT included in this count.

---

### 2. Create a New Deck

Create a new deck with optional cards and media files.

**Endpoint:** `POST /api/decks`

**Content-Type:** `multipart/form-data` or `application/json`

**Request Body Parameters:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `name` | string | Yes | Deck name (max 255 chars) |
| `description` | string | No | Deck description (max 1000 chars) |
| `parent_id` | integer | No | Parent deck ID for nested decks |
| `cards` | array | No | Array of cards (max 1000) |
| `cards[].front` | string | Yes* | Front side of the card |
| `cards[].back` | string | Yes* | Back side of the card |
| `cards[].external_id` | string | No | External reference ID |
| `cards[].card_type` | string | No | Card type identifier |
| `cards[].media` | array | No | Array of media files (max 10 per card) |
| `cards[].media[].media_type` | string | Yes** | Type: `image`, `audio`, or `video` |
| `cards[].media[].file` | file | Yes** | Media file (max 10MB) |
| `cards[].media[].position` | integer | No | Display position (0-based) |

\* Required if `cards` array is provided
\** Required if `cards[].media` array is provided

**Request Example (with File Upload):**
```bash
curl -X POST "http://your-domain.com/api/decks" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json" \
  -F "name=Spanish Vocabulary" \
  -F "description=Basic Spanish words" \
  -F "cards[0][front]=Hello" \
  -F "cards[0][back]=Hola" \
  -F "cards[0][media][0][media_type]=image" \
  -F "cards[0][media][0][file]=@/path/to/image.jpg" \
  -F "cards[0][media][0][position]=0" \
  -F "cards[1][front]=Goodbye" \
  -F "cards[1][back]=Adiós"
```

**Request Example (JSON with Base64):**
```bash
curl -X POST "http://your-domain.com/api/decks" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Spanish Vocabulary",
    "description": "Basic Spanish words",
    "cards": [
      {
        "front": "Hello",
        "back": "Hola",
        "card_type": "basic",
        "media": [
          {
            "media_type": "image",
            "base64": "data:image/jpeg;base64,/9j/4AAQSkZJRg...",
            "file_name": "hello.jpg",
            "mime_type": "image/jpeg",
            "position": 0
          }
        ]
      },
      {
        "front": "Goodbye",
        "back": "Adiós"
      }
    ]
  }'
```

**Response Example (201 Created):**
```json
{
  "success": true,
  "message": "Deck created successfully",
  "data": {
    "id": 5,
    "user_id": 1,
    "parent_id": null,
    "name": "Spanish Vocabulary",
    "description": "Basic Spanish words",
    "cards_count": 2,
    "cards": [
      {
        "id": 10,
        "deck_id": 5,
        "front": "Hello",
        "back": "Hola",
        "external_id": null,
        "card_type": "basic",
        "media": [
          {
            "id": 1,
            "media_type": "image",
            "file_name": "hello.jpg",
            "file_size": 45678,
            "mime_type": "image/jpeg",
            "position": 0,
            "url": "http://your-domain.com/storage/cards/10/image/hello_1704276000_abc12345.jpg",
            "created_at": "2026-01-03T10:30:00Z",
            "updated_at": "2026-01-03T10:30:00Z"
          }
        ],
        "created_at": "2026-01-03T10:30:00Z",
        "updated_at": "2026-01-03T10:30:00Z"
      },
      {
        "id": 11,
        "deck_id": 5,
        "front": "Goodbye",
        "back": "Adiós",
        "external_id": null,
        "card_type": null,
        "media": [],
        "created_at": "2026-01-03T10:30:00Z",
        "updated_at": "2026-01-03T10:30:00Z"
      }
    ],
    "parent": null,
    "children": [],
    "created_at": "2026-01-03T10:30:00Z",
    "updated_at": "2026-01-03T10:30:00Z"
  }
}
```

---

### 3. Get a Specific Deck

Retrieve detailed information about a specific deck including all cards and media.

**Endpoint:** `GET /api/decks/{id}`

**Request Example:**
```bash
curl -X GET "http://your-domain.com/api/decks/5" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

**Response Example (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 5,
    "user_id": 1,
    "parent_id": null,
    "name": "Spanish Vocabulary",
    "description": "Basic Spanish words",
    "cards_count": 2,
    "cards": [
      {
        "id": 10,
        "deck_id": 5,
        "front": "Hello",
        "back": "Hola",
        "external_id": null,
        "card_type": "basic",
        "media": [
          {
            "id": 1,
            "media_type": "image",
            "file_name": "hello.jpg",
            "file_size": 45678,
            "mime_type": "image/jpeg",
            "position": 0,
            "url": "http://your-domain.com/storage/cards/10/image/hello_1704276000_abc12345.jpg",
            "created_at": "2026-01-03T10:30:00Z",
            "updated_at": "2026-01-03T10:30:00Z"
          }
        ],
        "tags": [],
        "created_at": "2026-01-03T10:30:00Z",
        "updated_at": "2026-01-03T10:30:00Z"
      }
    ],
    "parent": null,
    "children": [],
    "tags": [
      { "id": 1, "name": "language", "color": "#3b82f6" }
    ],
    "mastery_percentage": 65.5,
    "new_count": 0,
    "due_count": 2,
    "accuracy": 82.5,
    "last_studied_at": "2026-01-03T10:00:00+00:00",
    "has_been_studied": true,
    "created_at": "2026-01-03T10:30:00Z",
    "updated_at": "2026-01-03T10:30:00Z"
  }
}
```

**Response Fields:**

| Field | Type | Description |
|-------|------|-------------|
| `cards` | array | All cards in the deck with their media and tags |
| `cards_count` | integer | Total number of cards in the deck (including subdecks) |
| `new_count` | integer | Number of new cards that haven't been studied yet |
| `due_count` | integer | Number of cards due for review (**excludes new cards**) |
| `mastery_percentage` | float | Overall deck mastery (0-100) |
| `accuracy` | float\|null | Accuracy from the latest study session |
| `last_studied_at` | string\|null | ISO 8601 timestamp of last study session |
| `has_been_studied` | boolean | Whether the deck has ever been studied |
| `tags` | array | Tags associated with the deck |
| `children` | array | Child decks (subdecks) with their metrics |

**Error Response (404 Not Found):**
```json
{
  "success": false,
  "message": "Deck not found"
}
```

---

### 4. Update a Deck

Update an existing deck. If cards are provided, existing cards will be replaced.

**Endpoint:** `PUT /api/decks/{id}` or `PATCH /api/decks/{id}`

**Content-Type:** `multipart/form-data` or `application/json`

**Request Body:** Same as Create Deck endpoint

**Note:** When using `multipart/form-data` with PUT, you may need to use POST with `_method=PUT`:

```bash
curl -X POST "http://your-domain.com/api/decks/5?_method=PUT" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json" \
  -F "name=Updated Spanish Vocabulary" \
  -F "description=Updated description"
```

**JSON Example:**
```bash
curl -X PUT "http://your-domain.com/api/decks/5" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Updated Spanish Vocabulary",
    "description": "Updated description",
    "cards": [
      {
        "front": "Good morning",
        "back": "Buenos días"
      }
    ]
  }'
```

**Response Example (200 OK):**
```json
{
  "success": true,
  "message": "Deck updated successfully",
  "data": {
    "id": 5,
    "user_id": 1,
    "parent_id": null,
    "name": "Updated Spanish Vocabulary",
    "description": "Updated description",
    "cards_count": 1,
    "cards": [
      {
        "id": 12,
        "deck_id": 5,
        "front": "Good morning",
        "back": "Buenos días",
        "external_id": null,
        "card_type": null,
        "media": [],
        "created_at": "2026-01-03T11:00:00Z",
        "updated_at": "2026-01-03T11:00:00Z"
      }
    ],
    "parent": null,
    "children": [],
    "created_at": "2026-01-03T10:30:00Z",
    "updated_at": "2026-01-03T11:00:00Z"
  }
}
```

---

### 5. Delete a Deck

Delete a deck and all its associated cards and media files.

**Endpoint:** `DELETE /api/decks/{id}`

**Request Example:**
```bash
curl -X DELETE "http://your-domain.com/api/decks/5" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

**Response Example (200 OK):**
```json
{
  "success": true,
  "message": "Deck deleted successfully"
}
```

**Error Response (404 Not Found):**
```json
{
  "success": false,
  "message": "Deck not found"
}
```

---

## Error Responses

### Validation Errors (422 Unprocessable Entity)

```json
{
  "message": "The name field is required. (and 2 more errors)",
  "errors": {
    "name": [
      "The deck name is required"
    ],
    "cards.0.front": [
      "Each card must have a front side"
    ],
    "cards.0.media.0.file": [
      "Media file cannot exceed 10MB"
    ]
  }
}
```

### Authentication Errors (401 Unauthorized)

```json
{
  "message": "Unauthenticated."
}
```

### Authorization Errors (403 Forbidden)

```json
{
  "message": "This action is unauthorized."
}
```

---

## Usage Examples

### Example 1: Create a Simple Deck

```javascript
// Using fetch API (JavaScript)
const response = await fetch('http://your-domain.com/api/decks', {
  method: 'POST',
  headers: {
    'Authorization': 'Bearer your-token-here',
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  },
  body: JSON.stringify({
    name: 'My First Deck',
    description: 'A simple flashcard deck',
    cards: [
      {
        front: 'What is Laravel?',
        back: 'A PHP web application framework'
      },
      {
        front: 'What is Sanctum?',
        back: 'A Laravel authentication system for SPAs and APIs'
      }
    ]
  })
});

const data = await response.json();
console.log(data);
```

### Example 2: Create a Deck with Image Media

```python
# Using Python requests library
import requests

url = 'http://your-domain.com/api/decks'
headers = {
    'Authorization': 'Bearer your-token-here',
    'Accept': 'application/json'
}

files = {
    'name': (None, 'Geography Deck'),
    'description': (None, 'World capitals with images'),
    'cards[0][front]': (None, 'What is the capital of France?'),
    'cards[0][back]': (None, 'Paris'),
    'cards[0][media][0][media_type]': (None, 'image'),
    'cards[0][media][0][file]': ('paris.jpg', open('paris.jpg', 'rb'), 'image/jpeg'),
    'cards[0][media][0][position]': (None, '0')
}

response = requests.post(url, headers=headers, files=files)
print(response.json())
```

### Example 3: Update Deck Name Only

```bash
curl -X PATCH "http://your-domain.com/api/decks/5" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "New Deck Name",
    "description": "Updated description"
  }'
```

### Example 4: Create Nested Deck

```bash
curl -X POST "http://your-domain.com/api/decks" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Spanish Verbs",
    "description": "Common Spanish verbs",
    "parent_id": 1
  }'
```

---

## Features

### 1. **Hierarchical Deck Organization**
- Create parent-child relationships between decks
- Use `parent_id` to nest decks under other decks
- Access parent and children relationships in responses

### 2. **Media Support**
- Attach multiple media files to each card
- Supported types: `image`, `audio`, `video`
- Two upload methods:
  - Direct file upload (multipart/form-data)
  - Base64 encoded data (JSON)
- Automatic file naming and organization
- Maximum 10 media files per card
- Maximum 10MB per file

### 3. **Bulk Operations**
- Create up to 1000 cards in a single request
- Batch upload media files
- Efficient database transactions

### 4. **Auto-Cleanup**
- Media files are automatically deleted when cards are deleted
- Cascade deletion of cards when deck is deleted
- Observer pattern ensures data consistency

### 5. **Pagination**
- Configurable page size
- Metadata includes total count and page information

---

## Best Practices

1. **Use Transactions**: All create/update operations are wrapped in database transactions for data integrity.

2. **Media File Naming**: Files are automatically renamed with timestamps and random strings to prevent collisions.

3. **Error Handling**: Always check the `success` field in responses before processing data.

4. **File Size Limits**: Keep media files under 10MB for optimal performance.

5. **Batch Size**: When creating many cards, consider splitting into multiple requests (max 1000 cards per request).

6. **Authorization**: Only deck owners can view, update, or delete their decks.

---

## Technical Details

### Architecture Components

1. **Controller**: `App\Http\Controllers\Api\DeckController`
2. **Form Request**: `App\Http\Requests\StoreDeckRequest`
3. **Service Layer**: `App\Services\DeckService`, `App\Services\CardMediaService`
4. **Observers**: `App\Observers\DeckObserver`, `App\Observers\CardObserver`
5. **Resources**: `App\Http\Resources\DeckResource`, `App\Http\Resources\CardResource`, `App\Http\Resources\CardMediaResource`

### Database Tables

- `decks`: Stores deck information
- `cards`: Stores card content
- `card_media`: Stores media file references

### Storage

Media files are stored in `storage/app/public/cards/{card_id}/{media_type}/` and accessible via the public URL.

---

## Support

For issues or questions, please refer to the application documentation or contact the development team.


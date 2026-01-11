# Tags API Documentation

## Overview

This API provides endpoints for managing tags in the Octii application. Tags can be used to organize and categorize both decks and cards. Each user has their own set of tags with unique names.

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

### 1. List All Tags

Get a list of all tags belonging to the authenticated user.

**Endpoint:** `GET /api/tags`

**Request Example:**
```bash
curl -X GET "http://your-domain.com/api/tags" \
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
      "name": "Spanish",
      "color": "#3B82F6",
      "cards_count": 45,
      "decks_count": 3,
      "created_at": "2026-01-03T10:00:00Z",
      "updated_at": "2026-01-03T10:00:00Z"
    },
    {
      "id": 2,
      "name": "Vocabulary",
      "color": "#10B981",
      "cards_count": 120,
      "decks_count": 5,
      "created_at": "2026-01-03T10:05:00Z",
      "updated_at": "2026-01-03T10:05:00Z"
    },
    {
      "id": 3,
      "name": "Beginner",
      "color": "#F59E0B",
      "cards_count": 80,
      "decks_count": 4,
      "created_at": "2026-01-03T10:10:00Z",
      "updated_at": "2026-01-03T10:10:00Z"
    }
  ]
}
```

---

### 2. Create a New Tag

Create a new tag for the authenticated user.

**Endpoint:** `POST /api/tags`

**Content-Type:** `application/json`

**Request Body Parameters:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `name` | string | Yes | Tag name (max 50 chars, unique per user) |
| `color` | string | No | Hex color code (e.g., `#3B82F6`). If not provided, a random color is assigned. |

**Request Example:**
```bash
curl -X POST "http://your-domain.com/api/tags" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Programming",
    "color": "#8B5CF6"
  }'
```

**Response Example (201 Created):**
```json
{
  "success": true,
  "message": "Tag created successfully",
  "data": {
    "id": 4,
    "name": "Programming",
    "color": "#8B5CF6",
    "created_at": "2026-01-04T10:00:00Z",
    "updated_at": "2026-01-04T10:00:00Z"
  }
}
```

**Validation Errors (422 Unprocessable Entity):**
```json
{
  "message": "The name field is required.",
  "errors": {
    "name": [
      "The tag name is required"
    ]
  }
}
```

```json
{
  "message": "The name has already been taken.",
  "errors": {
    "name": [
      "You already have a tag with this name"
    ]
  }
}
```

---

### 3. Get a Specific Tag

Retrieve detailed information about a specific tag.

**Endpoint:** `GET /api/tags/{id}`

**Request Example:**
```bash
curl -X GET "http://your-domain.com/api/tags/1" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

**Response Example (200 OK):**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "Spanish",
    "color": "#3B82F6",
    "cards_count": 45,
    "decks_count": 3,
    "created_at": "2026-01-03T10:00:00Z",
    "updated_at": "2026-01-03T10:00:00Z"
  }
}
```

**Error Response (404 Not Found):**
```json
{
  "success": false,
  "message": "Tag not found"
}
```

---

### 4. Update a Tag

Update an existing tag's name or color.

**Endpoint:** `PUT /api/tags/{id}` or `PATCH /api/tags/{id}`

**Content-Type:** `application/json`

**Request Body Parameters:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `name` | string | No | New tag name (max 50 chars, unique per user) |
| `color` | string | No | New hex color code (e.g., `#EF4444`) |

**Request Example:**
```bash
curl -X PUT "http://your-domain.com/api/tags/1" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Spanish Language",
    "color": "#EC4899"
  }'
```

**Response Example (200 OK):**
```json
{
  "success": true,
  "message": "Tag updated successfully",
  "data": {
    "id": 1,
    "name": "Spanish Language",
    "color": "#EC4899",
    "created_at": "2026-01-03T10:00:00Z",
    "updated_at": "2026-01-04T11:00:00Z"
  }
}
```

**Error Response (404 Not Found):**
```json
{
  "success": false,
  "message": "Tag not found"
}
```

---

### 5. Delete a Tag

Delete a tag. The tag will be automatically detached from all associated cards and decks.

**Endpoint:** `DELETE /api/tags/{id}`

**Request Example:**
```bash
curl -X DELETE "http://your-domain.com/api/tags/1" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

**Response Example (200 OK):**
```json
{
  "success": true,
  "message": "Tag deleted successfully"
}
```

**Error Response (404 Not Found):**
```json
{
  "success": false,
  "message": "Tag not found"
}
```

---

## Using Tags with Decks and Cards

Tags can be attached to decks and cards when creating or updating them.

### Attaching Tags to a Deck

When creating or updating a deck, include `tag_ids` in the request:

```bash
curl -X POST "http://your-domain.com/api/decks" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Spanish Vocabulary",
    "description": "Common Spanish words",
    "tag_ids": [1, 2, 3]
  }'
```

### Attaching Tags to a Card

When creating or updating a card, include `tag_ids` in the request:

```bash
curl -X POST "http://your-domain.com/api/decks/1/cards" \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "front": "Hello",
    "back": "Hola",
    "tag_ids": [1, 2]
  }'
```

### Filtering Decks by Tags

When listing decks, you can filter by tag IDs:

```bash
curl -X GET "http://your-domain.com/api/decks?tags=1,2,3" \
  -H "Authorization: Bearer {token}" \
  -H "Accept: application/json"
```

---

## Error Responses

### Validation Errors (422 Unprocessable Entity)

```json
{
  "message": "The name field is required.",
  "errors": {
    "name": [
      "The tag name is required"
    ]
  }
}
```

```json
{
  "message": "The color format is invalid.",
  "errors": {
    "color": [
      "The color must be a valid hex color (e.g., #3B82F6)"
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

---

## Usage Examples

### Example 1: Create Tags for Organization

```javascript
// Using fetch API (JavaScript)
const createTag = async (name, color) => {
  const response = await fetch('http://your-domain.com/api/tags', {
    method: 'POST',
    headers: {
      'Authorization': 'Bearer your-token-here',
      'Content-Type': 'application/json',
      'Accept': 'application/json'
    },
    body: JSON.stringify({ name, color })
  });
  return await response.json();
};

// Create multiple tags
await createTag('Spanish', '#3B82F6');
await createTag('Vocabulary', '#10B981');
await createTag('Beginner', '#F59E0B');
```

### Example 2: Update Tag Color

```python
# Using Python requests library
import requests

url = 'http://your-domain.com/api/tags/1'
headers = {
    'Authorization': 'Bearer your-token-here',
    'Content-Type': 'application/json',
    'Accept': 'application/json'
}

data = {
    'color': '#EF4444'
}

response = requests.put(url, headers=headers, json=data)
print(response.json())
```

### Example 3: Batch Tag Management

```javascript
// Get all tags and display usage statistics
const getTags = async () => {
  const response = await fetch('http://your-domain.com/api/tags', {
    headers: {
      'Authorization': 'Bearer your-token-here',
      'Accept': 'application/json'
    }
  });
  const { data } = await response.json();

  data.forEach(tag => {
    console.log(`${tag.name}: ${tag.cards_count} cards, ${tag.decks_count} decks`);
  });
};
```

---

## Available Colors

When no color is specified, a random color is assigned from this palette:

| Color | Hex Code |
|-------|----------|
| Blue | `#3B82F6` |
| Red | `#EF4444` |
| Green | `#10B981` |
| Amber | `#F59E0B` |
| Purple | `#8B5CF6` |
| Pink | `#EC4899` |
| Cyan | `#06B6D4` |
| Orange | `#F97316` |

---

## Features

### 1. **User-Scoped Tags**
- Each user has their own set of tags
- Tag names are unique per user (you can have "Spanish" and another user can also have "Spanish")

### 2. **Polymorphic Relationships**
- Tags can be attached to both decks and cards
- Same tag can be used across different types of resources

### 3. **Usage Statistics**
- `cards_count`: Number of cards using this tag
- `decks_count`: Number of decks using this tag

### 4. **Soft Deletion**
- Deleted tags are soft-deleted, preserving data integrity
- Deleted tags are automatically detached from all cards and decks

### 5. **Color Support**
- Custom hex color codes for visual organization
- Automatic random color assignment if not provided

---

## Technical Details

### Architecture Components

1. **Controller**: `App\Http\Controllers\Api\TagController`
2. **Form Requests**: `App\Http\Requests\StoreTagRequest`, `App\Http\Requests\UpdateTagRequest`
3. **Model**: `App\Models\Tag`
4. **Trait**: `App\Traits\Taggable` (used by Deck and Card models)

### Database Tables

- `tags`: Stores tag information (id, user_id, name, color)
- `taggables`: Polymorphic pivot table for tag associations

### Tag Model Fields

| Field | Type | Description |
|-------|------|-------------|
| `id` | integer | Primary key |
| `user_id` | integer | Owner of the tag |
| `name` | string | Tag name (max 50 chars) |
| `color` | string | Hex color code |
| `created_at` | timestamp | Creation timestamp |
| `updated_at` | timestamp | Last update timestamp |
| `deleted_at` | timestamp | Soft delete timestamp |

---

## Support

For issues or questions, please refer to the application documentation or contact the development team.


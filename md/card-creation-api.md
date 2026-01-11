# Card Creation API

## Overview

Cards support multiple content types:
- **Text** - Plain text or rich content
- **Math formulas** - LaTeX format rendered by frontend (MathJax/KaTeX)
- **Images** - Uploaded via temp storage
- **Audio** - Uploaded via temp storage
- **Image Occlusion** - Image with mask zones for testing visual memory

Creating a card with media is a two-step process:
1. Upload files to temporary storage
2. Create the card using the returned filenames

---

## Step 1: Upload Files (if needed)

Upload any media files (images, audio) to temp storage first.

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
| type | string | No | File type: `image`, `audio`, `video` |

### Response (201 Created)

```json
{
  "success": true,
  "message": "File uploaded to temporary storage",
  "data": {
    "filename": "vocab-image_1736523456_abc12345.png",
    "original_name": "vocab-image.png",
    "mime_type": "image/png",
    "size": 102400,
    "url": "https://api.example.com/storage/temp/vocab-image_1736523456_abc12345.png"
  }
}
```

> **Note:** Save the `filename` value - you'll need it in Step 2.

---

## Step 2: Create Card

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
| front | string | Yes | Front content (max 10000 characters) |
| back | string | Yes | Back content (max 10000 characters) |
| hint | string | No | Optional hint for the card (max 1000 characters) |
| metadata | object | No | Custom metadata object (JSON) |
| card_type | string | No | Card type identifier |
| external_id | string | No | External reference ID |
| tag_ids | array | No | Array of tag IDs |
| media | array | No | Array of media objects (max 10) |

### Media Object

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| filename | string | Yes | Temp filename from Step 1 |
| media_type | string | Yes | `image`, `audio`, or `video` |
| side | string | No | `front` or `back` (default: `front`) |
| position | integer | No | Display order (default: 0) |

---

## Card Types & Examples

### 1. Basic Text Card

A simple text-based flashcard.

**Payload:**

```json
{
  "front": "What is the capital of France?",
  "back": "Paris",
  "hint": "It's also known as the City of Light",
  "card_type": "basic"
}
```

**Response (201 Created):**

```json
{
  "success": true,
  "message": "Card created successfully",
  "data": {
    "id": 1,
    "deck_id": 5,
    "front": "What is the capital of France?",
    "back": "Paris",
    "hint": "It's also known as the City of Light",
    "metadata": null,
    "card_type": "basic",
    "external_id": null,
    "media": [],
    "tags": [],
    "created_at": "2026-01-11T10:00:00+00:00",
    "updated_at": "2026-01-11T10:00:00+00:00"
  }
}
```

---

### 2. Card with Math Formula

Math formulas are stored as LaTeX in the text content. The frontend should render using MathJax or KaTeX.

**LaTeX Delimiters:**
- Inline math: `\( ... \)` or `$ ... $`
- Block math: `\[ ... \]` or `$$ ... $$`

**Payload:**

```json
{
  "front": "What is the quadratic formula?",
  "back": "The quadratic formula is: \\[ x = \\frac{-b \\pm \\sqrt{b^2 - 4ac}}{2a} \\]",
  "card_type": "basic"
}
```

**Another example with inline math:**

```json
{
  "front": "Solve for \\( x \\): \\( 2x + 5 = 15 \\)",
  "back": "\\( x = 5 \\)",
  "card_type": "basic"
}
```

**Response (201 Created):**

```json
{
  "success": true,
  "message": "Card created successfully",
  "data": {
    "id": 2,
    "deck_id": 5,
    "front": "What is the quadratic formula?",
    "back": "The quadratic formula is: \\[ x = \\frac{-b \\pm \\sqrt{b^2 - 4ac}}{2a} \\]",
    "hint": null,
    "metadata": null,
    "card_type": "basic",
    "external_id": null,
    "media": [],
    "tags": [],
    "created_at": "2026-01-11T10:05:00+00:00",
    "updated_at": "2026-01-11T10:05:00+00:00"
  }
}
```

---

### 3. Card with Image

Upload image first, then reference it in the card.

**Step 1:** Upload image via `POST /api/upload/temp`

**Step 2 Payload:**

```json
{
  "front": "What animal is this?",
  "back": "This is a cat (Felis catus)",
  "card_type": "image",
  "media": [
    {
      "filename": "cat-photo_1736523456_abc12345.jpg",
      "media_type": "image",
      "side": "front",
      "position": 0
    }
  ]
}
```

**Response (201 Created):**

```json
{
  "success": true,
  "message": "Card created successfully",
  "data": {
    "id": 3,
    "deck_id": 5,
    "front": "What animal is this?",
    "back": "This is a cat (Felis catus)",
    "hint": null,
    "metadata": null,
    "card_type": "image",
    "external_id": null,
    "media": [
      {
        "id": 1,
        "media_type": "image",
        "file_name": "cat-photo_1736523456_abc12345.jpg",
        "file_size": 245678,
        "mime_type": "image/jpeg",
        "position": 0,
        "url": "https://api.example.com/storage/cards/3/images/cat-photo_1736523456_abc12345.jpg",
        "created_at": "2026-01-11T10:10:00+00:00",
        "updated_at": "2026-01-11T10:10:00+00:00"
      }
    ],
    "tags": [],
    "created_at": "2026-01-11T10:10:00+00:00",
    "updated_at": "2026-01-11T10:10:00+00:00"
  }
}
```

---

### 4. Card with Audio

Upload audio first, then reference it in the card.

**Step 1:** Upload audio via `POST /api/upload/temp`

**Step 2 Payload:**

```json
{
  "front": "Listen and identify the word",
  "back": "ありがとう (Arigatou) - Thank you",
  "card_type": "audio",
  "media": [
    {
      "filename": "arigatou_1736523456_xyz98765.mp3",
      "media_type": "audio",
      "side": "front",
      "position": 0
    }
  ]
}
```

**Response (201 Created):**

```json
{
  "success": true,
  "message": "Card created successfully",
  "data": {
    "id": 4,
    "deck_id": 5,
    "front": "Listen and identify the word",
    "back": "ありがとう (Arigatou) - Thank you",
    "hint": null,
    "metadata": null,
    "card_type": "audio",
    "external_id": null,
    "media": [
      {
        "id": 2,
        "media_type": "audio",
        "file_name": "arigatou_1736523456_xyz98765.mp3",
        "file_size": 54321,
        "mime_type": "audio/mpeg",
        "position": 0,
        "url": "https://api.example.com/storage/cards/4/audio/arigatou_1736523456_xyz98765.mp3",
        "created_at": "2026-01-11T10:15:00+00:00",
        "updated_at": "2026-01-11T10:15:00+00:00"
      }
    ],
    "tags": [],
    "created_at": "2026-01-11T10:15:00+00:00",
    "updated_at": "2026-01-11T10:15:00+00:00"
  }
}
```

---

### 5. Card with Multiple Media

Cards can have both image and audio, or multiple images.

**Payload:**

```json
{
  "front": "What is this fruit called in Japanese?",
  "back": "りんご (Ringo) - Apple",
  "card_type": "multimedia",
  "media": [
    {
      "filename": "apple-photo_1736523456_img123.jpg",
      "media_type": "image",
      "side": "front",
      "position": 0
    },
    {
      "filename": "ringo-pronunciation_1736523456_aud456.mp3",
      "media_type": "audio",
      "side": "back",
      "position": 0
    }
  ]
}
```

---

### 6. Image Occlusion Card

Image occlusion cards hide parts of an image that the user needs to recall. The source image is uploaded as media, and the occlusion zones are stored as JSON in the `front` field.

**Step 1:** Upload the source image via `POST /api/upload/temp`

**Step 2 Payload:**

```json
{
  "front": "{\"type\":\"image_occlusion\",\"zones\":[{\"id\":\"zone_1\",\"x\":120,\"y\":85,\"width\":150,\"height\":40,\"label\":\"Mitochondria\"},{\"id\":\"zone_2\",\"x\":280,\"y\":150,\"width\":100,\"height\":60,\"label\":\"Nucleus\"},{\"id\":\"zone_3\",\"x\":50,\"y\":200,\"width\":80,\"height\":35,\"label\":\"Cell membrane\"}],\"activeZone\":\"zone_1\"}",
  "back": "Mitochondria - The powerhouse of the cell",
  "card_type": "image_occlusion",
  "media": [
    {
      "filename": "cell-diagram_1736523456_bio789.png",
      "media_type": "image",
      "side": "front",
      "position": 0
    }
  ]
}
```

**Front field JSON structure (parsed):**

```json
{
  "type": "image_occlusion",
  "zones": [
    {
      "id": "zone_1",
      "x": 120,
      "y": 85,
      "width": 150,
      "height": 40,
      "label": "Mitochondria"
    },
    {
      "id": "zone_2",
      "x": 280,
      "y": 150,
      "width": 100,
      "height": 60,
      "label": "Nucleus"
    },
    {
      "id": "zone_3",
      "x": 50,
      "y": 200,
      "width": 80,
      "height": 35,
      "label": "Cell membrane"
    }
  ],
  "activeZone": "zone_1"
}
```

**Zone Object Properties:**

| Field | Type | Description |
|-------|------|-------------|
| id | string | Unique identifier for the zone |
| x | number | X coordinate (pixels from left) |
| y | number | Y coordinate (pixels from top) |
| width | number | Zone width in pixels |
| height | number | Zone height in pixels |
| label | string | The answer/label for this zone |

**Response (201 Created):**

```json
{
  "success": true,
  "message": "Card created successfully",
  "data": {
    "id": 5,
    "deck_id": 5,
    "front": "{\"type\":\"image_occlusion\",\"zones\":[{\"id\":\"zone_1\",\"x\":120,\"y\":85,\"width\":150,\"height\":40,\"label\":\"Mitochondria\"},{\"id\":\"zone_2\",\"x\":280,\"y\":150,\"width\":100,\"height\":60,\"label\":\"Nucleus\"},{\"id\":\"zone_3\",\"x\":50,\"y\":200,\"width\":80,\"height\":35,\"label\":\"Cell membrane\"}],\"activeZone\":\"zone_1\"}",
    "back": "Mitochondria - The powerhouse of the cell",
    "hint": null,
    "metadata": null,
    "card_type": "image_occlusion",
    "external_id": null,
    "media": [
      {
        "id": 3,
        "media_type": "image",
        "file_name": "cell-diagram_1736523456_bio789.png",
        "file_size": 456789,
        "mime_type": "image/png",
        "position": 0,
        "url": "https://api.example.com/storage/cards/5/images/cell-diagram_1736523456_bio789.png",
        "created_at": "2026-01-11T10:20:00+00:00",
        "updated_at": "2026-01-11T10:20:00+00:00"
      }
    ],
    "tags": [],
    "created_at": "2026-01-11T10:20:00+00:00",
    "updated_at": "2026-01-11T10:20:00+00:00"
  }
}
```

**Frontend Implementation Notes:**
- Parse the `front` field as JSON when `card_type` is `image_occlusion`
- Display the image with the `activeZone` masked/hidden
- On reveal, show the label for that zone
- Each zone can generate a separate review question if desired

---

## Error Responses

### 422 Validation Error

```json
{
  "message": "The front field is required.",
  "errors": {
    "front": ["The front field is required."],
    "back": ["The back field is required."]
  }
}
```

### 403 Forbidden

```json
{
  "error": "Unauthorized"
}
```

### 404 Deck Not Found

```json
{
  "success": false,
  "message": "Deck not found"
}
```

### 422 Media File Not Found

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "media.0.filename": ["The media file does not exist in temporary storage. Please upload it again."]
  }
}
```

---

## Hint and Metadata

### Hint Field

The `hint` field provides an optional clue that can be shown to the user during review if they need help remembering the answer.

**Example with hint:**

```json
{
  "front": "What year did World War II end?",
  "back": "1945",
  "hint": "It was the same year the atomic bombs were dropped on Japan",
  "card_type": "basic"
}
```

### Metadata Field

The `metadata` field is a flexible JSON object for storing custom data. Use cases include:
- Source information (book, page number)
- Difficulty ratings
- Custom tags/categories
- Learning context
- Any frontend-specific data

**Example with metadata:**

```json
{
  "front": "What is the chemical formula for water?",
  "back": "H₂O",
  "hint": "Two hydrogen atoms, one oxygen",
  "metadata": {
    "source": "Chemistry 101 Textbook",
    "chapter": 3,
    "page": 45,
    "difficulty": "easy",
    "subject": "chemistry",
    "custom_tags": ["molecules", "basic-compounds"]
  },
  "card_type": "basic"
}
```

**Response with metadata:**

```json
{
  "success": true,
  "message": "Card created successfully",
  "data": {
    "id": 10,
    "deck_id": 5,
    "front": "What is the chemical formula for water?",
    "back": "H₂O",
    "hint": "Two hydrogen atoms, one oxygen",
    "metadata": {
      "source": "Chemistry 101 Textbook",
      "chapter": 3,
      "page": 45,
      "difficulty": "easy",
      "subject": "chemistry",
      "custom_tags": ["molecules", "basic-compounds"]
    },
    "card_type": "basic",
    "external_id": null,
    "media": [],
    "tags": [],
    "created_at": "2026-01-11T10:30:00+00:00",
    "updated_at": "2026-01-11T10:30:00+00:00"
  }
}
```

---

## Supported Media Types

| Type | Allowed Extensions | Max Size |
|------|-------------------|----------|
| image | jpg, jpeg, png, gif, webp | 10MB |
| audio | mp3, wav, ogg, m4a | 10MB |
| video | mp4, webm, mov | 10MB |

---

## Card Type Summary

| card_type | Description | Media Required |
|-----------|-------------|----------------|
| basic | Simple text flashcard | No |
| image | Card with image on front or back | Yes (image) |
| audio | Card with audio on front or back | Yes (audio) |
| multimedia | Card with multiple media types | Yes |
| image_occlusion | Image with hidden zones to recall | Yes (image) |
| cloze | Cloze deletion (fill-in-the-blank) | No |


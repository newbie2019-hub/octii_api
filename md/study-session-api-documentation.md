# Study Session & Metrics API Documentation

## Overview

Study sessions in this API are **automatically tracked** when you submit card reviews. There is no explicit "start session" or "end session" endpoint. Instead, the system:

1. Tracks each review you submit
2. Aggregates reviews into daily study sessions per deck
3. Records hourly metrics for focus heatmaps
4. Calculates streaks and statistics automatically

---

## Core Study Flow

### Step 1: Get Due Cards Count (Optional)

Check how many cards are due for review in a deck.

```http
GET /api/decks/{deck_id}/due
Authorization: Bearer {token}
```

**Optional Query Parameters:**
| Parameter | Type   | Description                                      |
|-----------|--------|--------------------------------------------------|
| `tags`    | string | Comma-separated tag names to filter cards by    |

**Response:**
```json
{
    "deck_id": 1,
    "due_count": 15,
    "new_count": 32,
    "total_available": 47
}
```

| Field | Description |
|-------|-------------|
| `due_count` | Number of cards that are due for review (already studied before) |
| `new_count` | Number of cards that have never been studied |
| `total_available` | Total cards available to study (due + new) |

---

### Step 2: Get Next Card for Review

Fetch the next card that needs reviewing. Supports session limits for controlled study sessions.

```http
GET /api/decks/{deck_id}/review/next
Authorization: Bearer {token}
```

**Optional Query Parameters:**
| Parameter | Type   | Description                                      |
|-----------|--------|--------------------------------------------------|
| `tags`    | string | Comma-separated tag names to filter cards by    |
| `limit`   | integer | Maximum number of cards for this session       |
| `studied` | integer | Number of cards already studied in this session (default: 0) |

**Response (Card Available):**
```json
{
    "card": {
        "id": 123,
        "front": "What is the capital of France?",
        "back": "Paris",
        "deck_id": 1,
        "deck_name": "Geography",
        "tags": ["europe", "capitals"],
        "card_state": {
            "stability": 2.5,
            "difficulty": 0.3,
            "reps": 3,
            "lapses": 1,
            "state": "review"
        }
    },
    "session_progress": {
        "studied": 5,
        "limit": 20,
        "remaining": 15
    }
}
```

**Response (No Cards Due):**
```json
{
    "message": "No cards due for review",
    "card": null,
    "session_complete": false
}
```

**Response (Session Limit Reached):**
```json
{
    "message": "Session limit reached",
    "card": null,
    "session_complete": true
}
```

**Note on New Cards:**
- If a deck has all new cards (never studied before), they will be returned in random order
- Use the `limit` parameter to control how many new cards are introduced per session
- Due cards (already studied) take priority over new cards

**Card State Values:**
| State      | Description                                     |
|------------|-------------------------------------------------|
| `new`      | Card has never been reviewed                    |
| `learning` | Card is being learned for the first time        |
| `review`   | Card is in the regular review cycle             |
| `relearning` | Card was forgotten and is being relearned     |

---

### Step 3: Get Interval Previews (Optional)

Before reviewing, you can show the user what intervals each rating will give.

```http
GET /api/cards/{card_id}/intervals
Authorization: Bearer {token}
```

**Response:**
```json
{
    "intervals": {
        "1": "10m",      // Again - 10 minutes
        "2": "1d",       // Hard - 1 day
        "3": "3d",       // Good - 3 days
        "4": "7d"        // Easy - 7 days
    }
}
```

---

### Step 4: Submit a Review (Core Action)

**This is the key endpoint that records metrics.** Each review submission:
- Updates the card's FSRS state
- Creates a review log entry
- Updates/creates the daily study session
- Records hourly metrics for heatmaps
- Checks for leech detection
- Updates streaks

```http
POST /api/cards/{card_id}/review
Authorization: Bearer {token}
Content-Type: application/json

{
    "rating": 3,
    "duration_ms": 5000
}
```

**Request Body:**
| Field         | Type    | Required | Description                                   |
|---------------|---------|----------|-----------------------------------------------|
| `rating`      | integer | Yes      | Rating from 1-4 (see below)                  |
| `duration_ms` | integer | Yes      | Time spent on card in milliseconds (max: 3,600,000 = 1 hour) |

**Rating Values:**
| Rating | Name   | Description                                           | Effect on Schedule |
|--------|--------|-------------------------------------------------------|-------------------|
| 1      | Again  | Complete blackout, didn't remember                    | Short interval, relearning |
| 2      | Hard   | Struggled but eventually recalled                     | Shorter interval than normal |
| 3      | Good   | Recalled with some effort                             | Normal interval progression |
| 4      | Easy   | Recalled effortlessly, too easy                       | Longer interval, bonus applied |

**Response:**
```json
{
    "message": "Review submitted successfully",
    "card_state": {
        "stability": 5.2,
        "difficulty": 0.28,
        "scheduled_days": 5,
        "due": "2026-01-09T10:30:00.000000Z",
        "state": "review",
        "reps": 4,
        "lapses": 1
    }
}
```

**Tracking Frontend Duration:**

In your frontend, track duration like this:

```javascript
// When card is shown
const startTime = Date.now();

// When user rates the card
const durationMs = Date.now() - startTime;

await api.post(`/cards/${cardId}/review`, {
    rating: selectedRating,
    duration_ms: durationMs
});
```

---

## Complete Study Session Example

Here's how a typical study session flow looks:

```javascript
// 1. Check available cards
const { due_count, new_count, total_available } = await api.get(`/decks/${deckId}/due`);

if (total_available === 0) {
    showMessage("No cards available for review!");
    return;
}

// 2. Set up session configuration
const sessionLimit = 20; // User wants to study 20 cards
let cardsStudied = 0;
let sessionStartTime = Date.now();

// 3. Study loop with limit
while (true) {
    // Get next card with session tracking
    const response = await api.get(`/decks/${deckId}/review/next`, {
        params: {
            limit: sessionLimit,
            studied: cardsStudied
        }
    });

    if (!response.card) {
        if (response.session_complete) {
            showMessage("Session complete! You studied your target cards.");
        } else {
            showMessage("No more cards available!");
        }
        break;
    }

    const { card, session_progress } = response;

    // Show progress
    if (session_progress) {
        updateProgressBar(session_progress.studied, session_progress.limit);
    }

    // Show card front
    showCardFront(card.front);
    const cardShowTime = Date.now();

    // Get interval previews (optional - for UI)
    const { intervals } = await api.get(`/cards/${card.id}/intervals`);

    // Wait for user to flip and rate
    await waitForFlip();
    showCardBack(card.back);

    const rating = await waitForRating(intervals);
    const durationMs = Date.now() - cardShowTime;

    // 4. Submit review - THIS RECORDS THE METRICS
    await api.post(`/cards/${card.id}/review`, {
        rating,
        duration_ms: durationMs
    });

    cardsStudied++;
}

// 5. Show session summary
const stats = await api.get('/user/streak');
showSummary({
    cardsReviewed: cardsStudied,
    sessionDuration: Date.now() - sessionStartTime,
    currentStreak: stats.current_streak,
    studiedToday: stats.studied_today
});
```

### Study Session with Tag Filtering

```javascript
// Study only cards tagged with "JLPT N5" and "Verbs"
const tagFilter = "JLPT N5,Verbs";
const sessionLimit = 15;

// Check how many cards match the filter
const { total_available } = await api.get(`/decks/${deckId}/due`, {
    params: { tags: tagFilter }
});

let cardsStudied = 0;

while (true) {
    const response = await api.get(`/decks/${deckId}/review/next`, {
        params: {
            tags: tagFilter,
            limit: sessionLimit,
            studied: cardsStudied
        }
    });

    if (!response.card) break;

    // ... review card and submit rating
    cardsStudied++;
}
```

---

## Retrieving Study Statistics

### Get User Streak Status

```http
GET /api/user/streak
Authorization: Bearer {token}
```

**Response:**
```json
{
    "current_streak": 7,
    "longest_streak": 14,
    "studied_today": true,
    "message": "You're on a roll! 7 days strong!",
    "at_risk": false
}
```

| Field            | Description                                           |
|------------------|-------------------------------------------------------|
| `current_streak` | Number of consecutive days studied                   |
| `longest_streak` | All-time longest streak                              |
| `studied_today`  | Whether user has studied today                       |
| `at_risk`        | True if streak will break if user doesn't study today |
| `message`        | Motivational message based on streak                 |

---

### Get Study History

```http
GET /api/user/study-history?days=30
Authorization: Bearer {token}
```

**Query Parameters:**
| Parameter | Type    | Default | Description                      |
|-----------|---------|---------|----------------------------------|
| `days`    | integer | 30      | Number of days to fetch (1-365)  |

**Response:**
```json
{
    "period_days": 30,
    "days_studied": 22,
    "total_cards": 450,
    "total_new_cards": 85,
    "total_time_seconds": 18000,
    "avg_cards_per_day": 20.5,
    "avg_time_per_day_seconds": 818,
    "current_streak": 7,
    "longest_streak": 14,
    "daily_breakdown": {
        "2025-12-05": {
            "cards_studied": 25,
            "new_cards": 5,
            "review_time_seconds": 900,
            "decks_studied": 2
        },
        "2025-12-06": {
            "cards_studied": 0,
            "new_cards": 0,
            "review_time_seconds": 0,
            "decks_studied": 0
        }
        // ... more days
    }
}
```

---

### Get User Overall Statistics

```http
GET /api/user/statistics
Authorization: Bearer {token}
```

**Response:**
```json
{
    "mastery": {
        "overall_percentage": 72.5,
        "total_cards": 200,
        "mastered_cards": 145,
        "learning_cards": 30,
        "new_cards": 25,
        "due_today": 15
    },
    "streak": {
        "current_streak": 7,
        "longest_streak": 14,
        "studied_today": true,
        "message": "You're on a roll! 7 days strong!",
        "at_risk": false
    }
}
```

---

### Get Deck Statistics

```http
GET /api/decks/{deck_id}/statistics
Authorization: Bearer {token}
```

**Response:**
```json
{
    "deck": {
        "id": 1,
        "name": "Japanese Vocabulary"
    },
    "statistics": {
        "total_cards": 100,
        "mastery_percentage": 65.0,
        "state_breakdown": {
            "new": 20,
            "learning": 15,
            "review": 55,
            "relearning": 10
        },
        "mastery_breakdown": {
            "not_started": 20,
            "beginning": 15,
            "developing": 25,
            "proficient": 25,
            "mastered": 15
        },
        "due_today": 8,
        "avg_stability": 12.5,
        "avg_difficulty": 0.35
    }
}
```

---

### Get Review Forecast

```http
GET /api/user/forecast?days=7
Authorization: Bearer {token}
```

**Query Parameters:**
| Parameter | Type    | Default | Description                      |
|-----------|---------|---------|----------------------------------|
| `days`    | integer | 7       | Number of days to forecast       |

**Response:**
```json
{
    "forecast": {
        "2026-01-04": 15,
        "2026-01-05": 22,
        "2026-01-06": 18,
        "2026-01-07": 25,
        "2026-01-08": 12,
        "2026-01-09": 30,
        "2026-01-10": 8
    }
}
```

---

## Focus Heatmap & Hourly Metrics

The system automatically tracks when you study and how well you perform at different hours.

### Get Focus Heatmap

```http
GET /api/user/focus-heatmap?days=30
Authorization: Bearer {token}
```

**Query Parameters:**
| Parameter    | Type   | Default | Description                        |
|--------------|--------|---------|-------------------------------------|
| `days`       | integer| 30      | Number of days to include          |
| `start_date` | string | -       | Start date (Y-m-d format)          |
| `end_date`   | string | -       | End date (Y-m-d format)            |

**Response:**
```json
{
    "heatmap": {
        "grid": {
            "0": {  // Sunday
                "0": { "cards_studied": 0, "accuracy_percentage": 0, "avg_time_per_card_ms": 0, "sessions_count": 0 },
                "1": { "cards_studied": 0, "accuracy_percentage": 0, "avg_time_per_card_ms": 0, "sessions_count": 0 },
                // ... hours 2-23
                "9": { "cards_studied": 45, "accuracy_percentage": 85.5, "avg_time_per_card_ms": 3200, "sessions_count": 4 }
            },
            // ... days 1-6 (Mon-Sat)
        },
        "day_labels": ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"]
    },
    "statistics": {
        "total_cards_studied": 450,
        "total_review_time_seconds": 1800.5,
        "overall_accuracy": 82.3,
        "avg_time_per_card_ms": 4000,
        "total_sessions": 45,
        "most_active_hour": 14,
        "best_accuracy_hour": 10
    },
    "period": {
        "start_date": "2025-12-05",
        "end_date": "2026-01-04",
        "timezone": "America/New_York"
    }
}
```

---

### Get Hourly Breakdown (Specific Date)

```http
GET /api/user/focus-heatmap/hourly?date=2026-01-04
Authorization: Bearer {token}
```

**Response:**
```json
{
    "date": "2026-01-04",
    "day_of_week": "Saturday",
    "hourly_breakdown": [
        {
            "hour": 0,
            "cards_studied": 0,
            "correct_reviews": 0,
            "incorrect_reviews": 0,
            "accuracy_percentage": 0,
            "avg_time_per_card_ms": 0,
            "total_review_time_ms": 0
        },
        // ... hours 1-8 (empty)
        {
            "hour": 9,
            "cards_studied": 25,
            "correct_reviews": 22,
            "incorrect_reviews": 3,
            "accuracy_percentage": 88.0,
            "avg_time_per_card_ms": 3500,
            "total_review_time_ms": 87500
        },
        // ... hours 10-23
    ],
    "daily_totals": {
        "total_cards": 45,
        "total_correct": 38,
        "total_incorrect": 7,
        "total_time_ms": 180000,
        "avg_accuracy": 84.44,
        "avg_time_per_card_ms": 4000
    }
}
```

---

### Get Most Productive Hours

```http
GET /api/user/focus-heatmap/productive-hours?days=30
Authorization: Bearer {token}
```

**Response:**
```json
{
    "period_days": 30,
    "hours": [
        {
            "hour": 10,
            "total_cards": 120,
            "avg_accuracy": 88.5,
            "avg_time_per_card_ms": 3200,
            "session_count": 15,
            "productivity_score": 85.2
        },
        {
            "hour": 14,
            "total_cards": 95,
            "avg_accuracy": 82.0,
            "avg_time_per_card_ms": 3800,
            "session_count": 12,
            "productivity_score": 78.5
        }
        // ... other hours sorted by productivity
    ],
    "top_3_hours": [
        { "hour": 10, "productivity_score": 85.2 },
        { "hour": 14, "productivity_score": 78.5 },
        { "hour": 9, "productivity_score": 75.1 }
    ]
}
```

---

### Get Focus Insights

```http
GET /api/user/focus-heatmap/insights?days=30
Authorization: Bearer {token}
```

**Response:**
```json
{
    "insights": [
        {
            "type": "most_active",
            "title": "Most Active Hour",
            "message": "You study most during afternoon (14:00)",
            "hour": 14
        },
        {
            "type": "best_accuracy",
            "title": "Peak Performance",
            "message": "Your accuracy peaks during morning (10:00)",
            "hour": 10
        },
        {
            "type": "performance",
            "title": "Excellent Performance",
            "message": "You're maintaining 85% accuracy - great job!",
            "accuracy": 85.0
        },
        {
            "type": "consistency",
            "title": "Focused Schedule",
            "message": "You have a consistent study routine in 3 time slots"
        }
    ],
    "top_hours": [
        { "hour": 10, "productivity_score": 85.2 },
        { "hour": 14, "productivity_score": 78.5 },
        { "hour": 9, "productivity_score": 75.1 }
    ],
    "period_days": 30
}
```

---

## Error Responses

### Validation Errors

```json
{
    "message": "The given data was invalid.",
    "errors": {
        "rating": ["INVALID_RATING"],
        "duration_ms": ["DURATION_REQUIRED"]
    }
}
```

| Error Code           | Description                          |
|----------------------|--------------------------------------|
| `RATING_REQUIRED`    | Rating field is missing              |
| `INVALID_RATING`     | Rating must be integer between 1-4   |
| `DURATION_REQUIRED`  | Duration field is missing            |
| `INVALID_DURATION`   | Duration must be positive integer    |
| `DURATION_TOO_LONG`  | Duration exceeds 1 hour (3,600,000ms)|

### Authorization Errors

```json
{
    "error": "Unauthorized"
}
```
**Status:** 403 - User doesn't own the card/deck

### Review Errors

```json
{
    "error": "Cannot review suspended card"
}
```
**Status:** 422 - Card is suspended and cannot be reviewed

---

## Rate Limits

| Endpoint Group    | Limit           |
|-------------------|-----------------|
| Review endpoints  | 1000/hour       |
| Statistics        | 60/minute       |
| Focus Heatmap     | 60/minute       |

---

## Frontend Implementation Tips

### 1. Track Duration Accurately

```javascript
class StudySession {
    constructor() {
        this.cardStartTime = null;
    }

    showCard(card) {
        this.cardStartTime = Date.now();
        // Display card...
    }

    async submitRating(cardId, rating) {
        const durationMs = Date.now() - this.cardStartTime;

        // Clamp duration to valid range
        const validDuration = Math.min(Math.max(0, durationMs), 3600000);

        return await api.post(`/cards/${cardId}/review`, {
            rating,
            duration_ms: validDuration
        });
    }
}
```

### 2. Handle Session Completion

```javascript
async function runStudySession(deckId) {
    const sessionStats = {
        cardsReviewed: 0,
        correctCount: 0,
        startTime: Date.now()
    };

    while (true) {
        const { card } = await api.get(`/decks/${deckId}/review/next`);

        if (!card) break;

        const rating = await showCardAndGetRating(card);
        await submitReview(card.id, rating);

        sessionStats.cardsReviewed++;
        if (rating >= 3) sessionStats.correctCount++;
    }

    // Refresh streak/statistics after session
    const streak = await api.get('/user/streak');

    showSessionSummary({
        ...sessionStats,
        duration: Date.now() - sessionStats.startTime,
        accuracy: (sessionStats.correctCount / sessionStats.cardsReviewed * 100).toFixed(1),
        streak: streak.current_streak
    });
}
```

### 3. Display Focus Heatmap

```javascript
async function renderFocusHeatmap() {
    const { heatmap, statistics } = await api.get('/user/focus-heatmap?days=30');

    // grid[dayOfWeek][hour] contains study data
    const { grid, day_labels } = heatmap;

    for (let day = 0; day < 7; day++) {
        for (let hour = 0; hour < 24; hour++) {
            const cell = grid[day][hour];
            const intensity = getIntensity(cell.cards_studied);
            renderCell(day, hour, intensity, cell);
        }
    }

    // Highlight best hours
    highlightHour(statistics.most_active_hour, 'Most Active');
    highlightHour(statistics.best_accuracy_hour, 'Best Accuracy');
}
```

---

## Summary

| Action                      | Endpoint                                  | Method |
|-----------------------------|-------------------------------------------|--------|
| Get due count               | `/api/decks/{deck}/due`                  | GET    |
| Get next card               | `/api/decks/{deck}/review/next`          | GET    |
| Get interval previews       | `/api/cards/{card}/intervals`            | GET    |
| **Submit review (tracks metrics)** | `/api/cards/{card}/review`         | POST   |
| Get streak status           | `/api/user/streak`                       | GET    |
| Get study history           | `/api/user/study-history`                | GET    |
| Get user statistics         | `/api/user/statistics`                   | GET    |
| Get deck statistics         | `/api/decks/{deck}/statistics`           | GET    |
| Get review forecast         | `/api/user/forecast`                     | GET    |
| Get focus heatmap           | `/api/user/focus-heatmap`                | GET    |
| Get hourly breakdown        | `/api/user/focus-heatmap/hourly`         | GET    |
| Get productive hours        | `/api/user/focus-heatmap/productive-hours` | GET  |
| Get focus insights          | `/api/user/focus-heatmap/insights`       | GET    |

**Key Point:** Metrics are recorded automatically when you call `POST /api/cards/{card}/review`. There is no need for explicit session start/end calls.


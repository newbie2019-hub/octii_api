# Frontend Study Session Architecture

> A user-friendly approach to studying flashcards that prevents overwhelm and maximizes retention.

---

## Table of Contents

- [Overview](#overview)
- [Pre-Study Configuration Screen](#pre-study-configuration-screen)
- [Starting a Study Session](#starting-a-study-session)
- [Study Session Flow](#study-session-flow)
- [In-Session UI & Interactions](#in-session-ui--interactions)
- [Rating System (1-4)](#rating-system-1-4)
- [Time Tracking](#time-tracking)
- [LocalStorage Persistence](#localstorage-persistence)
- [API Call Strategies](#api-call-strategies)
- [Session Completion & Submission](#session-completion--submission)
- [Deck Progress Recalculation](#deck-progress-recalculation)
- [UX Best Practices](#ux-best-practices)
- [State Management](#state-management)
- [Error Handling & Recovery](#error-handling--recovery)

---

## Overview

### The Problem
A deck with 5,000 cards would overwhelm users if shown all at once. Users need:
- Control over session length
- Ability to focus on specific topics (tags)
- Clear progress indicators
- Flexible exit options
- Reliable data persistence (no lost progress)

### The Solution
A **three-phase approach**:
1. **Pre-Study Configuration** → User sets preferences before starting
2. **Focused Study Session** → Controlled, bite-sized review experience with local persistence
3. **Session Completion** → Batch submission and deck recalculation

---

## Pre-Study Configuration Screen

### Purpose
Let users customize their study session BEFORE diving in. This reduces anxiety and gives them control.

### UI Components

```
┌─────────────────────────────────────────────────────────────┐
│                    📚 Study Setup                           │
│                   "Japanese Vocabulary"                     │
├─────────────────────────────────────────────────────────────┤
│                                                             │
│  📊 Cards Available                                         │
│  ┌─────────────────────────────────────────────────────┐   │
│  │  Due Cards:  15   (already studied before)          │   │
│  │  New Cards:  32   (never seen)                      │   │
│  │  ───────────────────────────────────               │   │
│  │  Total:      47                                     │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  ───────────────────────────────────────────────────────── │
│                                                             │
│  🎯 How many cards?                                         │
│  ┌─────────────────────────────────────────────────────┐   │
│  │  ○ All due (47)                                     │   │
│  │  ● Study 20 cards   [slider: 10-100]                │   │
│  │  ○ Quick review (10)                                │   │
│  │  ○ Custom: [____]                                   │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  ───────────────────────────────────────────────────────── │
│                                                             │
│  🏷️ Filter by Tags (optional)                              │
│  ┌─────────────────────────────────────────────────────┐   │
│  │  [x] All cards                                      │   │
│  │  [ ] Hiragana          (45 due)                     │   │
│  │  [ ] Katakana          (32 due)                     │   │
│  │  [ ] JLPT N5           (89 due)                     │   │
│  │  [ ] Verbs             (51 due)                     │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  ───────────────────────────────────────────────────────── │
│                                                             │
│  ⚙️ Study Preferences                                       │
│  ┌─────────────────────────────────────────────────────┐   │
│  │  [ ] Show interval previews                         │   │
│  │  [ ] Enable audio autoplay                          │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│             ┌─────────────────────────┐                    │
│             │     🎓 Start Study      │                    │
│             └─────────────────────────┘                    │
│                                                             │
│  Estimated time: ~5 minutes                                │
│                                                             │
└─────────────────────────────────────────────────────────────┘
```

### Handling New Decks (All New Cards)

When a deck contains **only new cards** (never studied before), the configuration screen should:

1. **Display appropriate messaging:**
```
┌─────────────────────────────────────────────────────────────┐
│  📊 Cards Available                                         │
│  ┌─────────────────────────────────────────────────────┐   │
│  │  🆕 This deck is new!                               │   │
│  │  ─────────────────────────────────────              │   │
│  │  New Cards:  500  (never studied)                   │   │
│  │  Due Cards:  0                                      │   │
│  └─────────────────────────────────────────────────────┘   │
│                                                             │
│  💡 Tip: Start with 10-20 new cards per session            │
│     to avoid overwhelming yourself.                         │
└─────────────────────────────────────────────────────────────┘
```

2. **Suggest conservative limits for new decks:**

| Deck Size | Suggested First Session | Rationale |
|-----------|------------------------|-----------|
| < 50 cards | 10-15 cards | Can finish in a few sessions |
| 50-200 cards | 15-20 cards | Steady progression |
| 200-1000 cards | 20-25 cards | Build momentum |
| 1000+ cards | 20 cards max | Prevent burnout, long-term habit |

3. **API call to check card availability:**

```http
GET /api/decks/{deck_id}/due
Authorization: Bearer {token}
```

**Response:**
```json
{
    "deck_id": 1,
    "due_count": 0,
    "new_count": 500,
    "total_available": 500
}
```

### Configuration Options

| Option | Description | Recommended Defaults | API Integration |
|--------|-------------|---------------------|-----------------|
| **Card Limit** | Maximum cards to study in this session | 20 cards | Pass as `limit` query param to `/review/next` |
| **Tags Filter** | Study only cards with specific tags | All tags | Pass as `tags` query param (comma-separated) |
| **Quick Review** | Preset for fast 10-card session | Available | Set `limit=10` |
| **Show Intervals** | Preview "next review" times on rating buttons | On | Call `/cards/{id}/intervals` before rating |

### Estimated Time Calculation

```javascript
// Average time per card based on research
const AVG_SECONDS_PER_CARD = {
    new: 15,      // New cards take longer
    review: 10    // Review cards are faster
};

function estimateSessionTime(dueCount, newCount, limit) {
    // Cards are served due-first, then new
    const dueToStudy = Math.min(dueCount, limit);
    const newToStudy = Math.min(newCount, limit - dueToStudy);

    const seconds = (dueToStudy * AVG_SECONDS_PER_CARD.review)
                  + (newToStudy * AVG_SECONDS_PER_CARD.new);

    return Math.ceil(seconds / 60); // Return minutes
}

// Example: 15 due + 5 new cards = (15 × 10) + (5 × 15) = 225 seconds ≈ 4 minutes
```

---

## Starting a Study Session

### Step 1: Fetch Card Availability

Before showing the configuration screen, fetch the current state:

```javascript
async function initStudySession(deckId) {
    // Fetch available cards
    const response = await api.get(`/decks/${deckId}/due`);

    return {
        deckId,
        dueCount: response.due_count,
        newCount: response.new_count,
        totalAvailable: response.total_available,
        isNewDeck: response.due_count === 0 && response.new_count > 0
    };
}
```

### Step 2: Handle Edge Cases

```javascript
function handleSessionStart(deckInfo, userConfig) {
    const { dueCount, newCount, totalAvailable, isNewDeck } = deckInfo;
    const { selectedLimit, selectedTags } = userConfig;

    // No cards available
    if (totalAvailable === 0) {
        return {
            canStart: false,
            message: "🎉 All caught up! No cards available for review.",
            nextDueDate: getNextDueDate(deckId) // Optional: show when cards are due
        };
    }

    // User selected more than available
    const effectiveLimit = Math.min(selectedLimit, totalAvailable);

    // New deck warning
    if (isNewDeck && selectedLimit > 30) {
        return {
            canStart: true,
            warning: "Large batch of new cards! Consider starting smaller.",
            effectiveLimit
        };
    }

    return { canStart: true, effectiveLimit };
}
```

### Step 3: Initialize Session State

```javascript
function createSessionState(deckId, config) {
    return {
        // Session identity
        sessionId: generateUUID(),
        deckId,
        startedAt: Date.now(),

        // Configuration
        config: {
            limit: config.effectiveLimit,
            tags: config.selectedTags,
            showIntervals: config.showIntervals
        },

        // Progress tracking
        progress: {
            cardsStudied: 0,
            currentCardId: null,
            currentCardStartTime: null
        },

        // Review queue (for batch submission)
        reviewQueue: [],

        // Session statistics
        stats: {
            ratings: { 1: 0, 2: 0, 3: 0, 4: 0 },
            totalDurationMs: 0
        },

        // State flags
        status: 'active', // 'active' | 'paused' | 'completed' | 'abandoned'
        lastSyncedAt: null
    };
}
```

---

## Study Session Flow

### High-Level Flow Diagram

```
┌──────────────────────────────────────────────────────────────────────┐
│                          STUDY SESSION FLOW                          │
└──────────────────────────────────────────────────────────────────────┘

┌─────────────┐    ┌─────────────────┐    ┌──────────────────────────┐
│   Deck      │───▶│   Pre-Study     │───▶│    Study Session         │
│   Selected  │    │   Config Screen │    │    (Card Loop)           │
└─────────────┘    └─────────────────┘    └──────────────────────────┘
                           │                         │
                           │                         ▼
                           │              ┌────────────────────┐
                           │              │  Show Card Front   │◀──┐
                           │              │  (Start Timer)     │   │
                           │              └────────────────────┘   │
                           │                         │             │
                           │                    [User taps]        │
                           │                         ▼             │
                           │              ┌────────────────────┐   │
                           │              │  Reveal Card Back  │   │
                           │              │  + Rating Buttons  │   │
                           │              └────────────────────┘   │
                           │                         │             │
                           │                   [User rates]        │
                           │                         ▼             │
                           │              ┌────────────────────┐   │
                           │              │  Queue Review      │   │
                           │              │  (Save to Storage) │   │
                           │              └────────────────────┘   │
                           │                         │             │
                           │                         ▼             │
                           │              ┌────────────────────┐   │
                           │              │ Cards remaining?   │───┘
                           │              │   limit reached?   │ Yes
                           │              └────────────────────┘
                           │                         │ No
                           │                         ▼
                           │              ┌────────────────────┐
                           │              │  Submit All Reviews│
                           │              │  (Batch to API)    │
                           │              └────────────────────┘
                           │                         │
                           │                         ▼
                           │              ┌────────────────────┐
                           │              │  Session Summary   │
                           └──────────────▶  (Stats + Streak)  │
                                          └────────────────────┘
```

### Detailed State Machine

```
┌─────────────────────────────────────────────────────────────────┐
│                      SESSION STATES                             │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│   IDLE ──▶ CONFIGURING ──▶ LOADING ──▶ STUDYING ──▶ SUBMITTING │
│                              │             │                │   │
│                              │             ▼                ▼   │
│                              │         PAUSED ────▶    COMPLETE │
│                              │             │                    │
│                              └─────────────│────────────────────│
│                                            ▼                    │
│                                        ABANDONED ───────────────│
│                                            │                    │
│                                            ▼                    │
│                                    [Recover on Return]          │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘

State Definitions:
─────────────────
• IDLE         : No active session
• CONFIGURING  : User setting up session preferences
• LOADING      : Fetching first card from API
• STUDYING     : Active card review (FRONT_SHOWN / BACK_REVEALED)
• PAUSED       : Session paused (user navigated away, stored in localStorage)
• SUBMITTING   : Sending batch reviews to API
• COMPLETE     : Session finished, reviews submitted, summary shown
• ABANDONED    : User exited without completing (progress saved for recovery)
```

---

## In-Session UI & Interactions

### Study Screen Layout

```
┌─────────────────────────────────────────────────────────────────┐
│  ← Exit              12 / 20              🔥 7-day streak       │
│              ████████████░░░░░░░░░░ 60%                         │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│                                                                 │
│    ┌───────────────────────────────────────────────────────┐   │
│    │                                                       │   │
│    │                                                       │   │
│    │                  FRONT CONTENT                        │   │
│    │                                                       │   │
│    │            "What is the capital of Japan?"            │   │
│    │                                                       │   │
│    │                     🔊 [audio]                        │   │
│    │                                                       │   │
│    └───────────────────────────────────────────────────────┘   │
│                                                                 │
│                                                                 │
│                       [Tags: geography, asia]                   │
│                                                                 │
│                                                                 │
│    ┌───────────────────────────────────────────────────────┐   │
│    │                    Tap to reveal                       │   │
│    │                         ↓                              │   │
│    └───────────────────────────────────────────────────────┘   │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

### After Reveal (Answer Shown)

```
┌─────────────────────────────────────────────────────────────────┐
│  ← Exit              12 / 20              🔥 7-day streak       │
│              ████████████░░░░░░░░░░ 60%                         │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│    ┌───────────────────────────────────────────────────────┐   │
│    │            "What is the capital of Japan?"            │   │
│    └───────────────────────────────────────────────────────┘   │
│                                                                 │
│                           ─────────                             │
│                                                                 │
│    ┌───────────────────────────────────────────────────────┐   │
│    │                                                       │   │
│    │                       ANSWER                           │   │
│    │                                                       │   │
│    │                       東京                            │   │
│    │                      "Tokyo"                          │   │
│    │                                                       │   │
│    │                     🔊 [audio]                        │   │
│    │                                                       │   │
│    └───────────────────────────────────────────────────────┘   │
│                                                                 │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│     ┌────────┐  ┌────────┐  ┌────────┐  ┌────────┐            │
│     │ Again  │  │  Hard  │  │  Good  │  │  Easy  │            │
│     │   1    │  │   2    │  │   3    │  │   4    │            │
│     │  10m   │  │   1d   │  │   4d   │  │  12d   │            │
│     │  🔴    │  │  🟠    │  │  🟢    │  │  🔵    │            │
│     └────────┘  └────────┘  └────────┘  └────────┘            │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

---

## Rating System (1-4)

### Rating Button Meanings

| Rating | Button Label | User Meaning | Algorithm Effect | Color |
|--------|--------------|--------------|------------------|-------|
| **1** | Again | "I didn't know this at all" | Reset to learning, very short interval | 🔴 Red |
| **2** | Hard | "I struggled but recalled it" | Below-optimal interval | 🟠 Orange |
| **3** | Good | "I knew this with some effort" | Normal interval progression | 🟢 Green |
| **4** | Easy | "Too easy, show less often" | Extended interval + bonus | 🔵 Blue |

---

## Time Tracking

### Per-Card Duration Tracking

Track the time from when a card is shown until the user submits a rating:

```javascript
class CardTimer {
    constructor() {
        this.startTime = null;
        this.pausedAt = null;
        this.pausedDuration = 0;
    }

    start() {
        this.startTime = Date.now();
        this.pausedAt = null;
        this.pausedDuration = 0;
    }

    pause() {
        if (!this.pausedAt) {
            this.pausedAt = Date.now();
        }
    }

    resume() {
        if (this.pausedAt) {
            this.pausedDuration += Date.now() - this.pausedAt;
            this.pausedAt = null;
        }
    }

    stop() {
        const endTime = Date.now();
        let duration = endTime - this.startTime - this.pausedDuration;

        // Handle edge case where stopped while paused
        if (this.pausedAt) {
            duration -= (endTime - this.pausedAt);
        }

        // Clamp to valid range (0 to 1 hour max)
        return Math.min(Math.max(0, duration), 3600000);
    }
}
```

### Session Time Tracking

```javascript
class SessionTimer {
    constructor() {
        this.sessionStartTime = Date.now();
        this.cardDurations = [];
    }

    recordCardDuration(durationMs) {
        this.cardDurations.push(durationMs);
    }

    getTotalStudyTime() {
        return this.cardDurations.reduce((sum, d) => sum + d, 0);
    }

    getSessionElapsedTime() {
        return Date.now() - this.sessionStartTime;
    }

    getAverageCardTime() {
        if (this.cardDurations.length === 0) return 0;
        return this.getTotalStudyTime() / this.cardDurations.length;
    }

    getStats() {
        return {
            totalStudyTimeMs: this.getTotalStudyTime(),
            sessionElapsedTimeMs: this.getSessionElapsedTime(),
            averageCardTimeMs: this.getAverageCardTime(),
            cardsCompleted: this.cardDurations.length
        };
    }
}
```

### Handling Page Visibility (Tab Switching)

```javascript
function setupVisibilityTracking(cardTimer, sessionState) {
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            // User switched tabs - pause timer
            cardTimer.pause();
            sessionState.status = 'paused';
            saveSessionToStorage(sessionState);
        } else {
            // User returned - resume timer
            cardTimer.resume();
            sessionState.status = 'active';
        }
    });
}
```

---

## LocalStorage Persistence

### Why LocalStorage?

1. **Offline resilience** - Progress saved even without network
2. **Crash recovery** - Recover from browser crashes or accidental closes
3. **Reduced API calls** - Batch submission at session end
4. **Better UX** - No loading spinners between cards

### Storage Schema

```javascript
// Key: `octii_study_session_${userId}_${deckId}`
const STORAGE_KEY_PREFIX = 'octii_study_session_';

const sessionStorageSchema = {
    // Session metadata
    sessionId: "uuid-v4",
    userId: 123,
    deckId: 456,
    startedAt: 1704825600000, // timestamp
    lastUpdatedAt: 1704826200000,

    // Configuration
    config: {
        limit: 20,
        tags: ["hiragana", "katakana"],
        showIntervals: true
    },

    // Current progress
    progress: {
        cardsStudied: 12,
        currentCardIndex: 12,
        currentCardId: 789,
        currentCardStartTime: 1704826180000
    },

    // Queued reviews (not yet synced to server)
    reviewQueue: [
        {
            cardId: 101,
            rating: 3,
            durationMs: 4500,
            reviewedAt: 1704825650000,
            synced: false
        },
        {
            cardId: 102,
            rating: 4,
            durationMs: 2800,
            reviewedAt: 1704825680000,
            synced: false
        }
        // ... more reviews
    ],

    // Session statistics (calculated locally)
    stats: {
        ratings: { 1: 1, 2: 3, 3: 6, 4: 2 },
        totalDurationMs: 54000
    },

    // Session status
    status: "active", // "active" | "paused" | "completed" | "abandoned"

    // For recovery detection
    version: 1
};
```

### Storage Operations

```javascript
class StudySessionStorage {
    constructor(userId) {
        this.userId = userId;
    }

    getKey(deckId) {
        return `${STORAGE_KEY_PREFIX}${this.userId}_${deckId}`;
    }

    // Save session state
    save(deckId, sessionState) {
        const key = this.getKey(deckId);
        const data = {
            ...sessionState,
            lastUpdatedAt: Date.now(),
            version: 1
        };
        localStorage.setItem(key, JSON.stringify(data));
    }

    // Load session state
    load(deckId) {
        const key = this.getKey(deckId);
        const data = localStorage.getItem(key);

        if (!data) return null;

        try {
            return JSON.parse(data);
        } catch (e) {
            console.error('Failed to parse session data:', e);
            return null;
        }
    }

    // Check for existing session (for recovery prompt)
    hasActiveSession(deckId) {
        const session = this.load(deckId);
        if (!session) return false;

        // Session is active if:
        // 1. Status is active/paused (not completed/abandoned)
        // 2. Has unsynced reviews
        // 3. Started within last 24 hours
        const isRecent = Date.now() - session.startedAt < 24 * 60 * 60 * 1000;
        const hasUnsynced = session.reviewQueue?.some(r => !r.synced);
        const isActive = ['active', 'paused'].includes(session.status);

        return isRecent && (hasUnsynced || isActive);
    }

    // Add review to queue
    addReview(deckId, review) {
        const session = this.load(deckId);
        if (!session) return false;

        session.reviewQueue.push({
            ...review,
            synced: false,
            queuedAt: Date.now()
        });

        // Update stats
        session.stats.ratings[review.rating]++;
        session.stats.totalDurationMs += review.durationMs;
        session.progress.cardsStudied++;

        this.save(deckId, session);
        return true;
    }

    // Mark reviews as synced
    markSynced(deckId, syncedCardIds) {
        const session = this.load(deckId);
        if (!session) return;

        session.reviewQueue = session.reviewQueue.map(review => {
            if (syncedCardIds.includes(review.cardId)) {
                return { ...review, synced: true };
            }
            return review;
        });

        this.save(deckId, session);
    }

    // Get unsynced reviews
    getUnsyncedReviews(deckId) {
        const session = this.load(deckId);
        if (!session) return [];

        return session.reviewQueue.filter(r => !r.synced);
    }

    // Clear session (after successful completion)
    clear(deckId) {
        const key = this.getKey(deckId);
        localStorage.removeItem(key);
    }

    // Get all active sessions (for dashboard recovery prompt)
    getAllActiveSessions() {
        const sessions = [];

        for (let i = 0; i < localStorage.length; i++) {
            const key = localStorage.key(i);
            if (key?.startsWith(STORAGE_KEY_PREFIX)) {
                try {
                    const data = JSON.parse(localStorage.getItem(key));
                    if (this.hasActiveSession(data.deckId)) {
                        sessions.push(data);
                    }
                } catch (e) {
                    // Skip invalid entries
                }
            }
        }

        return sessions;
    }
}
```

### Session Recovery Flow

```javascript
async function checkForRecoverableSession(deckId, storage) {
    const existingSession = storage.load(deckId);

    if (!existingSession) {
        return { hasRecoverable: false };
    }

    const unsyncedReviews = existingSession.reviewQueue.filter(r => !r.synced);

    if (unsyncedReviews.length === 0) {
        return { hasRecoverable: false };
    }

    return {
        hasRecoverable: true,
        session: existingSession,
        unsyncedCount: unsyncedReviews.length,
        lastUpdated: new Date(existingSession.lastUpdatedAt).toLocaleString()
    };
}

// Show recovery dialog
function showRecoveryDialog(recoveryInfo) {
    return {
        title: "Resume Previous Session?",
        message: `You have ${recoveryInfo.unsyncedCount} unsubmitted reviews from ${recoveryInfo.lastUpdated}`,
        options: [
            {
                label: "Resume & Submit",
                action: "resume",
                primary: true
            },
            {
                label: "Start Fresh",
                action: "discard"
            }
        ]
    };
}
```

---

## API Call Strategies

### Strategy 1: Immediate Submission (Current Default)

Submit each review immediately after rating. Best for reliable network conditions.

```javascript
async function submitReviewImmediately(cardId, rating, durationMs) {
    const response = await api.post(`/cards/${cardId}/review`, {
        rating,
        duration_ms: durationMs
    });

    return response;
}
```

**Pros:**
- Real-time streak tracking
- Immediate leech detection
- Simple implementation

**Cons:**
- Network dependency
- More API calls
- Can fail mid-session

### Strategy 2: Batch Submission (Recommended for Offline-First)

Queue reviews locally, submit all at session end.

```javascript
class BatchReviewSubmitter {
    constructor(storage, deckId) {
        this.storage = storage;
        this.deckId = deckId;
    }

    // Queue a review locally
    queueReview(review) {
        this.storage.addReview(this.deckId, review);
    }

    // Submit all queued reviews at session end
    async submitAll() {
        const unsyncedReviews = this.storage.getUnsyncedReviews(this.deckId);

        if (unsyncedReviews.length === 0) {
            return { success: true, submitted: 0 };
        }

        const results = {
            success: true,
            submitted: 0,
            failed: []
        };

        // Submit reviews in order (important for FSRS scheduling)
        for (const review of unsyncedReviews) {
            try {
                await api.post(`/cards/${review.cardId}/review`, {
                    rating: review.rating,
                    duration_ms: review.durationMs
                });

                // Mark as synced
                this.storage.markSynced(this.deckId, [review.cardId]);
                results.submitted++;

            } catch (error) {
                results.failed.push({
                    cardId: review.cardId,
                    error: error.message
                });
                results.success = false;
            }
        }

        return results;
    }

    // Retry failed submissions
    async retryFailed() {
        return await this.submitAll();
    }
}
```

### Strategy 3: Hybrid (Best of Both Worlds)

Queue locally AND submit in background. Provides offline support with real-time sync.

```javascript
class HybridReviewSubmitter {
    constructor(storage, deckId) {
        this.storage = storage;
        this.deckId = deckId;
        this.syncInProgress = false;
    }

    async submitReview(review) {
        // Always save locally first
        this.storage.addReview(this.deckId, review);

        // Try to sync in background (don't block UI)
        this.backgroundSync(review);
    }

    async backgroundSync(review) {
        if (this.syncInProgress) return;

        try {
            this.syncInProgress = true;

            await api.post(`/cards/${review.cardId}/review`, {
                rating: review.rating,
                duration_ms: review.durationMs
            });

            this.storage.markSynced(this.deckId, [review.cardId]);

        } catch (error) {
            // Failed to sync - will retry at session end
            console.log('Background sync failed, will retry later:', error);
        } finally {
            this.syncInProgress = false;
        }
    }

    async finalSync() {
        // At session end, ensure all reviews are synced
        const unsynced = this.storage.getUnsyncedReviews(this.deckId);

        for (const review of unsynced) {
            await api.post(`/cards/${review.cardId}/review`, {
                rating: review.rating,
                duration_ms: review.durationMs
            });

            this.storage.markSynced(this.deckId, [review.cardId]);
        }
    }
}
```

### API Endpoint Reference

| Action | Endpoint | When | Payload |
|--------|----------|------|---------|
| Get due count | `GET /decks/{id}/due` | Config screen | - |
| Get next card | `GET /decks/{id}/review/next?limit=X&studied=Y&tags=A,B` | After each rating | - |
| Get intervals | `GET /cards/{id}/intervals` | After card loads | - |
| **Submit review** | `POST /cards/{id}/review` | After rating | `{ rating, duration_ms }` |
| Get streak | `GET /user/streak` | Session complete | - |
| Get deck stats | `GET /decks/{id}/statistics` | Session complete | - |

---

## Session Completion & Submission

### Complete Study Session Flow

```javascript
async function completeStudySession(deckId, storage, submitter) {
    // 1. Submit any remaining unsynced reviews
    const submitResult = await submitter.submitAll();

    if (!submitResult.success) {
        return {
            success: false,
            error: 'Failed to submit some reviews',
            failedReviews: submitResult.failed,
            canRetry: true
        };
    }

    // 2. Fetch updated statistics
    const [streakData, deckStats] = await Promise.all([
        api.get('/user/streak'),
        api.get(`/decks/${deckId}/statistics`)
    ]);

    // 3. Get session summary from local storage
    const session = storage.load(deckId);

    // 4. Build summary
    const summary = {
        session: {
            cardsStudied: session.progress.cardsStudied,
            totalDurationMs: session.stats.totalDurationMs,
            ratings: session.stats.ratings,
            accuracy: calculateAccuracy(session.stats.ratings)
        },
        streak: {
            current: streakData.current_streak,
            longest: streakData.longest_streak,
            studiedToday: streakData.studied_today,
            message: streakData.message
        },
        deck: {
            masteryPercentage: deckStats.statistics.mastery_percentage,
            stateBreakdown: deckStats.statistics.state_breakdown,
            dueToday: deckStats.statistics.due_today
        }
    };

    // 5. Clear session from storage
    storage.clear(deckId);

    return {
        success: true,
        summary
    };
}

function calculateAccuracy(ratings) {
    const total = ratings[1] + ratings[2] + ratings[3] + ratings[4];
    if (total === 0) return 0;

    const correct = ratings[3] + ratings[4]; // Good + Easy
    return Math.round((correct / total) * 100);
}
```

### Summary Screen Data

```javascript
const sessionSummary = {
    // From local tracking
    cardsReviewed: 20,
    sessionDurationMs: 272000, // ~4:32
    ratings: {
        1: 2,  // Again
        2: 5,  // Hard
        3: 10, // Good
        4: 3   // Easy
    },
    accuracy: 65, // (10+3) / 20 = 65%

    // From API after submission
    streak: {
        current: 7,
        message: "You're on fire! 🔥"
    },
    deckProgress: {
        mastery: 72.5,
        cardsRemaining: 15 // More due today
    }
};
```

### Session Exit Handling

```javascript
async function handleSessionExit(deckId, storage, reason) {
    const session = storage.load(deckId);

    if (!session) return;

    // Update session status
    session.status = reason === 'completed' ? 'completed' : 'abandoned';
    storage.save(deckId, session);

    // Show exit confirmation if there are unsynced reviews
    const unsyncedCount = session.reviewQueue.filter(r => !r.synced).length;

    if (unsyncedCount > 0 && reason !== 'completed') {
        const shouldSave = await showConfirmDialog({
            title: 'Save Progress?',
            message: `You have ${unsyncedCount} unsubmitted reviews. Would you like to save them for later?`,
            confirmText: 'Save & Exit',
            cancelText: 'Discard & Exit'
        });

        if (!shouldSave) {
            storage.clear(deckId);
        }
    }
}
```

---

## Deck Progress Recalculation

### When is Deck Progress Updated?

The backend automatically updates deck statistics:
- ✅ After each review is submitted (`POST /cards/{id}/review`)
- ✅ Card state is updated with new FSRS parameters
- ✅ Study session is tracked (cards studied, correct/incorrect)
- ✅ Hourly metrics are recorded for heatmaps
- ✅ Leech detection runs if rating = 1 (Again)

### Fetching Updated Statistics After Session

```javascript
async function refreshDeckProgress(deckId) {
    // Get fresh statistics from the API
    const response = await api.get(`/decks/${deckId}/statistics`);

    return {
        deck: {
            id: response.deck.id,
            name: response.deck.name
        },
        statistics: {
            totalCards: response.statistics.total_cards,
            masteryPercentage: response.statistics.mastery_percentage,
            stateBreakdown: {
                new: response.statistics.state_breakdown.new,
                learning: response.statistics.state_breakdown.learning,
                review: response.statistics.state_breakdown.review,
                relearning: response.statistics.state_breakdown.relearning
            },
            masteryBreakdown: {
                notStarted: response.statistics.mastery_breakdown.not_started,
                beginning: response.statistics.mastery_breakdown.beginning,
                developing: response.statistics.mastery_breakdown.developing,
                proficient: response.statistics.mastery_breakdown.proficient,
                mastered: response.statistics.mastery_breakdown.mastered
            },
            dueToday: response.statistics.due_today,
            avgStability: response.statistics.avg_stability,
            avgDifficulty: response.statistics.avg_difficulty
        }
    };
}
```

### Mastery Calculation Breakdown

The backend calculates mastery based on:

| Component | Weight | Description |
|-----------|--------|-------------|
| Stability Score | 50% | Normalized by 100 days (S/100, capped at 1.0) |
| State Score | 30% | New=0, Learning=25, Relearning=50, Review=75 |
| Retrievability | 20% | Current probability of recall (0-100%) |

```
Card Mastery = (Stability × 0.5) + (State × 0.3) + (Retrievability × 0.2)
Deck Mastery = Average of all card masteries
```

### State Breakdown Reference

| State | Code | Description |
|-------|------|-------------|
| New | 0 | Card has never been reviewed |
| Learning | 1 | Card is being learned for the first time |
| Review | 2 | Card is in regular review cycle |
| Relearning | 3 | Card was forgotten, being relearned |

### UI Progress Bar Example

```javascript
function renderDeckProgressBar(statistics) {
    const { stateBreakdown, totalCards } = statistics;

    const segments = [
        { label: 'Mastered', count: statistics.masteryBreakdown.mastered, color: '#22c55e' },
        { label: 'Proficient', count: statistics.masteryBreakdown.proficient, color: '#84cc16' },
        { label: 'Developing', count: statistics.masteryBreakdown.developing, color: '#eab308' },
        { label: 'Beginning', count: statistics.masteryBreakdown.beginning, color: '#f97316' },
        { label: 'Not Started', count: statistics.masteryBreakdown.notStarted, color: '#94a3b8' }
    ];

    return segments.map(seg => ({
        ...seg,
        percentage: totalCards > 0 ? (seg.count / totalCards) * 100 : 0
    }));
}
```

---

## UX Best Practices

### 1. Preventing Overwhelm

| Strategy | Implementation |
|----------|----------------|
| **Default small batches** | Default to 20 cards, not "all" |
| **Clear progress** | Show "5 / 20" prominently |
| **Time estimates** | "~4 minutes" before starting |
| **Easy exit** | Allow quitting anytime (with confirmation) |
| **Celebrate completion** | Confetti, streak badges, positive messaging |

### 2. Reducing Decision Fatigue

| Strategy | Implementation |
|----------|----------------|
| **Interval previews** | Show "4 days" not just "Good" |
| **Color coding** | Red/Orange/Green/Blue for quick recognition |
| **Keyboard shortcuts** | 1, 2, 3, 4 keys |
| **Smart defaults** | Pre-select "20 cards" |

### 3. Maintaining Motivation

| Strategy | Implementation |
|----------|----------------|
| **Streak display** | Always visible during session |
| **Progress bar** | Filling up as cards reviewed |
| **Positive feedback** | "Great job!" on session complete |
| **Next session preview** | "15 more due tomorrow" |

### 4. Handling Edge Cases

| Scenario | UX Response |
|----------|-------------|
| User selects more cards than due | Clamp to due count, show message |
| User exits mid-session | Save progress to localStorage, show confirmation |
| No cards due | Show "All caught up! 🎉" screen |
| Network error | Continue offline, sync later |
| Very large deck (5k+) | Suggest smaller batches, show warning |
| Browser crash | Recover from localStorage on return |

---

## State Management

### Recommended State Structure (TypeScript)

```typescript
interface StudySessionState {
    // Session identity
    sessionId: string;
    deckId: number;
    startedAt: number;

    // Configuration (set before study)
    config: {
        limit: number;
        selectedTags: string[];
        showIntervals: boolean;
    };

    // Session progress
    progress: {
        status: 'idle' | 'configuring' | 'loading' | 'studying' | 'paused' | 'submitting' | 'complete';
        cardsStudied: number;
        currentCard: Card | null;
        cardShowTime: number;
        isFlipped: boolean;
    };

    // Review queue
    reviewQueue: QueuedReview[];

    // Statistics (tracked during session)
    stats: {
        ratings: { 1: number; 2: number; 3: number; 4: number };
        totalDurationMs: number;
    };

    // Cached data
    cache: {
        intervals: { 1: string; 2: string; 3: string; 4: string } | null;
        nextCard: Card | null;
    };

    // Sync status
    sync: {
        lastSyncedAt: number | null;
        unsyncedCount: number;
        syncError: string | null;
    };
}

interface QueuedReview {
    cardId: number;
    rating: 1 | 2 | 3 | 4;
    durationMs: number;
    reviewedAt: number;
    synced: boolean;
}

interface Card {
    id: number;
    front: string;
    back: string;
    deck_id: number;
    tags: string[];
    card_state: CardState | null;
}

interface CardState {
    stability: number;
    difficulty: number;
    reps: number;
    lapses: number;
    state: 'new' | 'learning' | 'review' | 'relearning';
}
```

### Actions / Events

```typescript
type SessionAction =
    | { type: 'CONFIG_START'; deckId: number }
    | { type: 'CONFIG_UPDATE'; config: Partial<Config> }
    | { type: 'SESSION_START' }
    | { type: 'CARD_LOADED'; card: Card }
    | { type: 'CARD_FLIPPED' }
    | { type: 'CARD_RATED'; rating: 1 | 2 | 3 | 4; durationMs: number }
    | { type: 'REVIEW_QUEUED'; review: QueuedReview }
    | { type: 'REVIEW_SYNCED'; cardIds: number[] }
    | { type: 'SESSION_PAUSE' }
    | { type: 'SESSION_RESUME' }
    | { type: 'SESSION_EXIT'; reason: 'completed' | 'abandoned' }
    | { type: 'SESSION_COMPLETE'; summary: SessionSummary }
    | { type: 'SYNC_ERROR'; error: string }
    | { type: 'SYNC_RETRY' };
```

---

## Error Handling & Recovery

### Network Error Handling

```javascript
class ResilientReviewSubmitter {
    constructor(storage, deckId) {
        this.storage = storage;
        this.deckId = deckId;
        this.retryAttempts = 0;
        this.maxRetries = 3;
    }

    async submitWithRetry(review) {
        // Always queue locally first
        this.storage.addReview(this.deckId, review);

        while (this.retryAttempts < this.maxRetries) {
            try {
                await api.post(`/cards/${review.cardId}/review`, {
                    rating: review.rating,
                    duration_ms: review.durationMs
                });

                this.storage.markSynced(this.deckId, [review.cardId]);
                this.retryAttempts = 0;
                return { success: true };

            } catch (error) {
                this.retryAttempts++;

                if (error.response?.status === 401) {
                    // Auth error - can't retry
                    return { success: false, error: 'Session expired' };
                }

                if (this.retryAttempts < this.maxRetries) {
                    // Exponential backoff
                    await this.delay(Math.pow(2, this.retryAttempts) * 1000);
                }
            }
        }

        // Failed after retries - will sync later
        return { success: false, error: 'Network unavailable', queued: true };
    }

    delay(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }
}
```

### Offline Detection

```javascript
function setupOfflineDetection(onOffline, onOnline) {
    window.addEventListener('online', () => {
        onOnline();
    });

    window.addEventListener('offline', () => {
        onOffline();
    });
}

// Usage
setupOfflineDetection(
    () => showNotification('You are offline. Reviews will sync when connected.'),
    async () => {
        showNotification('Back online! Syncing reviews...');
        await syncPendingReviews();
    }
);
```

### Session Recovery on Page Load

```javascript
async function initializeApp(userId) {
    const storage = new StudySessionStorage(userId);
    const activeSessions = storage.getAllActiveSessions();

    if (activeSessions.length > 0) {
        // Show recovery modal
        const session = activeSessions[0]; // Handle most recent
        const unsyncedCount = session.reviewQueue.filter(r => !r.synced).length;

        const userChoice = await showRecoveryModal({
            deckId: session.deckId,
            cardsStudied: session.progress.cardsStudied,
            unsyncedCount,
            lastUpdated: session.lastUpdatedAt
        });

        if (userChoice === 'resume') {
            // Resume session
            navigateToStudySession(session.deckId, { resume: true });
        } else if (userChoice === 'submit_only') {
            // Submit and discard
            await submitAndClearSession(session.deckId, storage);
        } else {
            // Discard completely
            storage.clear(session.deckId);
        }
    }
}
```

---

## Quick Reference

### API Endpoints Used

| Endpoint | Method | Phase | Required |
|----------|--------|-------|----------|
| `/decks/{id}/due` | GET | Config | ✅ Yes |
| `/tags` | GET | Config | ✅ Yes |
| `/decks/{id}/review/next` | GET | Study | ✅ Yes |
| `/cards/{id}/intervals` | GET | Study | Optional |
| `/cards/{id}/review` | POST | Study | ✅ Yes |
| `/user/streak` | GET | Summary | ✅ Yes |
| `/decks/{id}/statistics` | GET | Summary | ✅ Yes |

### Key Frontend Responsibilities

1. **Track card limit** (backend supports it with `limit`/`studied` params)
2. **Track duration** (startTime when card shown → endTime when rated)
3. **Track session stats** (ratings breakdown, accuracy)
4. **Persist to localStorage** (for offline/crash recovery)
5. **Handle offline** (queue reviews, sync when back online)
6. **Prefetch next card** (for smooth UX)

### Rating Quick Reference

```
1 = Again (red)    → "Didn't know"      → Short interval
2 = Hard (orange)  → "Struggled"        → Below normal
3 = Good (green)   → "Knew it"          → Normal progression
4 = Easy (blue)    → "Too easy"         → Extended interval
```

---

## Summary

The key to a user-friendly study experience is:

1. **Let users control session length** before starting
2. **Persist progress to localStorage** for reliability
3. **Show clear progress** during the session
4. **Queue reviews locally** and sync in background
5. **Handle offline gracefully** with automatic recovery
6. **Submit all reviews** at session end with retry logic
7. **Use interval previews** to reduce decision anxiety
8. **Celebrate completion** with stats and streaks

This architecture keeps users engaged without overwhelming them, even with massive 5k+ card decks, and ensures no progress is ever lost!

# Onboarding API Documentation

## Overview

The Onboarding API provides an endpoint to collect user information when they first register. This helps gather marketing insights about user demographics, interests, and acquisition channels.

**Base URL:** `/api/auth/onboarding`

---

## Authentication

All onboarding endpoints require authentication using a Bearer token obtained from the login or registration endpoints.

**Header:**
```
Authorization: Bearer {token}
```

---

## Endpoints

### 1. Update Onboarding Information

Update the authenticated user's onboarding information.

**Endpoint:** `POST /api/auth/onboarding`

**Authentication:** Required

**Request Body:**

All fields are optional. You can send any combination of fields or all at once.

| Field | Type | Required | Description | Example Values |
|-------|------|----------|-------------|----------------|
| `status` | string | No | User's current status | "student", "working", "freelancer", "entrepreneur", "unemployed", "retired" |
| `focus_area` | string | No | What the user is focusing on | "Computer Science", "Medical Studies", "Language Learning", "Career Development" |
| `referral_source` | string | No | How the user heard about the app | "Google Search", "Friend Referral", "Social Media", "App Store", "Blog Post" |

**Request Example:**

```json
{
    "status": "student",
    "focus_area": "Computer Science",
    "referral_source": "Google Search"
}
```

**Request Example (Partial Update):**

```json
{
    "status": "working"
}
```

**Success Response:**

**Status Code:** `200 OK`

```json
{
    "message": "Onboarding information updated successfully",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "status": "student",
        "focus_area": "Computer Science",
        "referral_source": "Google Search",
        "onboarding_completed_at": null
    }
}
```

**Notes:**
- This endpoint ONLY updates the onboarding fields (`status`, `focus_area`, `referral_source`)
- It does NOT set `onboarding_completed_at` - use the `/api/auth/onboarding/complete` endpoint for that
- Fields not included in the request will remain unchanged
- All fields accept any string value up to 255 characters
- You can call this endpoint multiple times to update the information
- To mark onboarding as complete, explicitly call `POST /api/auth/onboarding/complete`

---

### 2. Complete Onboarding

Manually mark onboarding as complete without updating any other fields.

**Endpoint:** `POST /api/auth/onboarding/complete`

**Authentication:** Required

**Request Body:** None required (empty body)

**Success Response:**

**Status Code:** `200 OK`

```json
{
    "message": "Onboarding marked as complete",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "status": "student",
        "focus_area": "Computer Science",
        "referral_source": null,
        "onboarding_completed_at": "2024-01-04T12:35:00.000000Z"
    }
}
```

**Notes:**
- This endpoint sets `onboarding_completed_at` to the current timestamp
- It doesn't modify any other fields (`status`, `focus_area`, `referral_source`)
- Useful when you want to mark onboarding as complete after users finish a multi-step process
- Can be called even if some onboarding fields are still `null`
- Idempotent: calling it multiple times will update the timestamp each time

---

## Updated Me Endpoint

The `/api/auth/me` endpoint now includes the onboarding fields in its response.

**Endpoint:** `GET /api/auth/me`

**Authentication:** Required

**Success Response:**

**Status Code:** `200 OK`

```json
{
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "email_verified_at": null,
        "avatar": "https://example.com/avatar.jpg",
        "provider": null,
        "status": "student",
        "focus_area": "Computer Science",
        "referral_source": "Google Search",
        "onboarding_completed_at": "2024-01-04T12:30:00.000000Z",
        "created_at": "2024-01-04T12:00:00.000000Z",
        "updated_at": "2024-01-04T12:30:00.000000Z"
    }
}
```

---

## Error Responses

### Validation Error

**Status Code:** `422 Unprocessable Entity`

```json
{
    "message": "The given data was invalid.",
    "errors": {
        "status": [
            "The status field must be a string.",
            "The status field must not be greater than 255 characters."
        ]
    }
}
```

### Unauthorized

**Status Code:** `401 Unauthorized`

```json
{
    "message": "Unauthenticated."
}
```

---

## Usage Flow

### Typical Onboarding Flow

1. **User Registers/Logs In**
   ```
   POST /api/auth/register or POST /api/auth/login
   ```
   - Receive authentication token
   - The response includes `onboarding_completed_at` field

2. **Check Onboarding Status**
   - Check the `onboarding_completed_at` field in the login/register response
   - If `null`, the user hasn't completed onboarding yet
   - Alternatively, you can call `GET /api/auth/me` to get the full user profile

3. **Show Onboarding Screen**
   - Display onboarding questions to the user

4. **Submit Onboarding Data**
   ```
   POST /api/auth/onboarding
   ```
   - Can submit all fields at once or one at a time
   - Fields are optional, so user can skip any question
   - This does NOT mark onboarding as complete

5. **Mark Onboarding as Complete**
   ```
   POST /api/auth/onboarding/complete
   ```
   - Call this when the user finishes the onboarding flow
   - Sets the `onboarding_completed_at` timestamp

6. **Continue to App**
   - User proceeds to main application

### Alternative Flow: Progressive Onboarding

1. **Collect Focus Area Early**
   ```
   POST /api/auth/onboarding
   {
     "focus_area": "Computer Science"
   }
   ```
   - Updates focus_area field
   - Onboarding is NOT marked as complete
   - User can start using the app

2. **Collect Additional Info Later**
   ```
   POST /api/auth/onboarding
   {
     "status": "student",
     "referral_source": "YouTube"
   }
   ```
   - Updates status and referral_source fields
   - Still NOT marked as complete

3. **Manually Complete**
   ```
   POST /api/auth/onboarding/complete
   ```
   - Now marked as complete with timestamp

---

## Suggested Status Values

While any string value is accepted, here are suggested standardized values for the `status` field:

- `student`
- `working`
- `freelancer`
- `entrepreneur`
- `job_seeker`
- `unemployed`
- `retired`
- `other`

## Suggested Focus Area Examples

The `focus_area` field accepts any string. Examples include:

- Academic subjects: "Computer Science", "Mathematics", "Biology"
- Professional development: "Career Development", "Leadership Skills"
- Languages: "Spanish Language Learning", "Japanese"
- Personal interests: "Fitness & Health", "Personal Finance"
- Skills: "Programming", "Design", "Writing"

## Suggested Referral Source Examples

The `referral_source` field accepts any string. Examples include:

- "Google Search"
- "Friend Referral"
- "Facebook"
- "Twitter/X"
- "Reddit"
- "App Store"
- "Blog Post"
- "YouTube"
- "Other"

---

## Frontend Implementation Example

### React/TypeScript Example

```typescript
interface OnboardingData {
    status?: string;
    focus_area?: string;
    referral_source?: string;
}

const submitOnboarding = async (data: OnboardingData) => {
    const response = await fetch('/api/auth/onboarding', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
        },
        body: JSON.stringify(data)
    });

    if (!response.ok) {
        throw new Error('Failed to update onboarding');
    }

    return await response.json();
};

const completeOnboarding = async () => {
    const response = await fetch('/api/auth/onboarding/complete', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${token}`
        }
    });

    if (!response.ok) {
        throw new Error('Failed to complete onboarding');
    }

    return await response.json();
};

// Usage - Submit all at once (does NOT auto-complete)
await submitOnboarding({
    status: 'student',
    focus_area: 'Computer Science',
    referral_source: 'Google Search'
});
// Must explicitly complete:
await completeOnboarding();

// Or submit one field at a time
await submitOnboarding({ status: 'student' }); // NOT marked as complete
await submitOnboarding({ focus_area: 'Computer Science' }); // NOT marked as complete
await submitOnboarding({ referral_source: 'Google Search' }); // NOT marked as complete
// Explicitly mark as complete:
await completeOnboarding();

// Collect data without completing
await submitOnboarding({ focus_area: 'Computer Science' }); // NOT marked as complete
// ... later when ready
await completeOnboarding(); // Now marked as complete
```

### Multi-Step Form Example

```typescript
// Step 1: Focus Area
const handleFocusAreaSubmit = async (focusArea: string) => {
    await submitOnboarding({ focus_area: focusArea });
    goToNextStep();
};

// Step 2: Status
const handleStatusSubmit = async (status: string) => {
    await submitOnboarding({ status });
    goToNextStep();
};

// Step 3: Referral Source
const handleReferralSubmit = async (source: string) => {
    await submitOnboarding({ referral_source: source });
    goToNextStep();
};

// Step 4: Complete onboarding (REQUIRED)
const handleFinish = async () => {
    await completeOnboarding();
    navigateToMainApp();
};
```

### Progressive Onboarding Example

```typescript
// Collect focus area early (user can start using app)
const onAppStart = async () => {
    const focusArea = await promptForFocusArea();
    await submitOnboarding({ focus_area: focusArea });
    // onboarding_completed_at is still null
    navigateToMainApp();
};

// Later, when showing full onboarding
const onShowFullOnboarding = async () => {
    const status = await promptForStatus();
    const referral = await promptForReferral();

    // Update fields
    await submitOnboarding({ status, referral_source: referral });

    // Explicitly mark as complete
    await completeOnboarding();
};
```

---

## Database Schema

The following fields are added to the `users` table:

| Column | Type | Nullable | Default | Description |
|--------|------|----------|---------|-------------|
| `status` | VARCHAR(255) | Yes | NULL | User's current status |
| `focus_area` | VARCHAR(255) | Yes | NULL | What the user is focusing on |
| `referral_source` | VARCHAR(255) | Yes | NULL | How they heard about the app |
| `onboarding_completed_at` | TIMESTAMP | Yes | NULL | When onboarding was completed |

---

## Migration

To apply the database changes, run:

```bash
php artisan migrate
```

The migration file is located at:
```
database/migrations/2026_01_04_035750_add_onboarding_fields_to_users_table.php
```

To rollback:

```bash
php artisan migrate:rollback
```

This will remove the onboarding fields from the users table.

---

## Testing with cURL

### Update All Onboarding Fields

```bash
curl -X POST http://your-api-url/api/auth/onboarding \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{
    "status": "student",
    "focus_area": "Computer Science",
    "referral_source": "Google Search"
  }'
```

### Update Single Field

```bash
curl -X POST http://your-api-url/api/auth/onboarding \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{
    "status": "working"
  }'
```

### Update Only Focus Area (Won't Complete Onboarding)

```bash
curl -X POST http://your-api-url/api/auth/onboarding \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE" \
  -d '{
    "focus_area": "Medical Studies"
  }'
```

### Manually Complete Onboarding

```bash
curl -X POST http://your-api-url/api/auth/onboarding/complete \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

### Check Onboarding Status

```bash
curl -X GET http://your-api-url/api/auth/me \
  -H "Authorization: Bearer YOUR_TOKEN_HERE"
```

---

## Best Practices

1. **Flexible Implementation**: Since all fields are optional, you can implement a multi-step onboarding flow or a single-page form.

2. **Skip Options**: Allow users to skip questions by not sending those fields. They can update them later if needed.

3. **Default Values**: Use standardized values for `status` (like "student", "working") to make analytics easier, but accept any value for flexibility.

4. **Marketing Analytics**: Use the collected data to:
   - Understand your user demographics (via `status`)
   - Tailor content recommendations (via `focus_area`)
   - Optimize marketing channels (via `referral_source`)
   - Track when users complete onboarding (via `onboarding_completed_at`)

5. **Progressive Onboarding**: Consider showing onboarding screens only when `onboarding_completed_at` is `null` to avoid annoying returning users.

6. **Privacy**: Inform users why you're collecting this information and how it will be used.

7. **Analytics**: The timestamp allows you to:
   - Measure time between registration and onboarding completion
   - Track onboarding conversion rates
   - Identify users who abandoned onboarding
   - Note: Users can update onboarding fields without marking onboarding as complete
   - This allows for flexible, progressive data collection

---

## Notes

- All fields are stored as strings (VARCHAR) for maximum flexibility
- Fields can be updated multiple times without affecting `onboarding_completed_at`
- The `onboarding_completed_at` timestamp tracks when users explicitly completed onboarding
- The timestamp is ONLY set via the `POST /api/auth/onboarding/complete` endpoint
- Updating onboarding fields (`status`, `focus_area`, `referral_source`) does NOT set this timestamp
- This allows users to progressively provide information without marking onboarding as complete
- No validation on specific values - you can store any string up to 255 characters
- Fields are nullable, so existing users won't be affected by the migration
- The timestamp will be `null` for users who haven't explicitly completed onboarding yet


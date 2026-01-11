# Authentication API Documentation

This document provides detailed information about the Authentication endpoints in the Octii API.

## Table of Contents

- [Overview](#overview)
- [Authentication Methods](#authentication-methods)
- [Endpoints](#endpoints)
  - [Register](#register)
  - [Login](#login)
  - [Logout](#logout)
  - [Logout All Devices](#logout-all-devices)
  - [Get Current User](#get-current-user)
  - [Social Authentication - Redirect](#social-authentication---redirect)
  - [Social Authentication - Callback](#social-authentication---callback)
  - [Unlink Social Provider](#unlink-social-provider)

---

## Overview

The Authentication API provides comprehensive user authentication functionality including:
- Traditional email/password registration and login
- OAuth integration with Google and GitHub
- Token-based authentication using Laravel Sanctum
- Multi-device session management
- Social provider linking/unlinking

All tokens expire after 30 days and use Bearer authentication.

---

## Authentication Methods

### Bearer Token Authentication

Most endpoints require authentication using a Bearer token in the Authorization header:

```
Authorization: Bearer {your-token-here}
```

---

## Endpoints

### Register

Create a new user account with email and password.

**Endpoint:** `POST /api/auth/register`

**Authentication:** None (Public)

**Request Headers:**
```
Content-Type: application/json
Accept: application/json
```

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| name | string | Yes | User's full name (max 255 characters) |
| email | string | Yes | Valid email address (must be unique) |
| password | string | Yes | Password (must meet complexity requirements) |
| password_confirmation | string | Yes | Password confirmation (must match password) |

**Sample Request:**

```json
{
  "name": "John Doe",
  "email": "john.doe@example.com",
  "password": "SecurePassword123!",
  "password_confirmation": "SecurePassword123!"
}
```

**Sample Response (201 Created):**

```json
{
  "message": "Registration successful",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john.doe@example.com",
    "onboarding_completed_at": null,
    "created_at": "2026-01-03T10:30:00.000000Z"
  },
  "token": "1|a8f3jk2l9mxn4p5q6r7s8t9u0v1w2x3y4z5a6b7c8d9e0f",
  "token_type": "Bearer"
}
```

**Error Responses:**

**422 Unprocessable Entity** - Validation errors:
```json
{
  "message": "The email has already been taken.",
  "errors": {
    "email": [
      "The email has already been taken."
    ]
  }
}
```

---

### Login

Authenticate a user with email and password.

**Endpoint:** `POST /api/auth/login`

**Authentication:** None (Public)

**Request Headers:**
```
Content-Type: application/json
Accept: application/json
```

**Request Body:**

| Field | Type | Required | Description |
|-------|------|----------|-------------|
| email | string | Yes | User's email address |
| password | string | Yes | User's password |

**Sample Request:**

```json
{
  "email": "john.doe@example.com",
  "password": "SecurePassword123!"
}
```

**Sample Response (200 OK):**

```json
{
  "message": "Login successful",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john.doe@example.com",
    "onboarding_completed_at": "2026-01-03T10:45:00.000000Z"
  },
  "token": "2|b9g4kl3m0nyo5p6q7r8s9t0u1v2w3x4y5z6a7b8c9d0e1f",
  "token_type": "Bearer"
}
```

**Error Responses:**

**422 Unprocessable Entity** - Invalid credentials:
```json
{
  "message": "The provided credentials are incorrect.",
  "errors": {
    "email": [
      "The provided credentials are incorrect."
    ]
  }
}
```

**Notes:**
- Logging in revokes all existing tokens for the user
- A new token is created with a 30-day expiration

---

### Logout

Logout from the current device by revoking the current access token.

**Endpoint:** `POST /api/auth/logout`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

**Request Body:** None

**Sample Response (200 OK):**

```json
{
  "message": "Logged out successfully"
}
```

**Error Responses:**

**401 Unauthorized** - Invalid or missing token:
```json
{
  "message": "Unauthenticated."
}
```

---

### Logout All Devices

Logout from all devices by revoking all access tokens for the user.

**Endpoint:** `POST /api/auth/logout-all`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

**Request Body:** None

**Sample Response (200 OK):**

```json
{
  "message": "Logged out from all devices successfully"
}
```

**Error Responses:**

**401 Unauthorized** - Invalid or missing token:
```json
{
  "message": "Unauthenticated."
}
```

---

### Get Current User

Retrieve the currently authenticated user's information.

**Endpoint:** `GET /api/auth/me`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Accept: application/json
```

**Sample Response (200 OK):**

```json
{
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john.doe@example.com",
    "email_verified_at": "2026-01-03T10:35:00.000000Z",
    "avatar": "https://gravatar.com/avatar/johndoe",
    "provider": null,
    "created_at": "2026-01-03T10:30:00.000000Z",
    "updated_at": "2026-01-03T10:30:00.000000Z"
  }
}
```

**Response with Social Provider:**

```json
{
  "user": {
    "id": 2,
    "name": "Jane Smith",
    "email": "jane.smith@example.com",
    "email_verified_at": "2026-01-03T11:00:00.000000Z",
    "avatar": "https://lh3.googleusercontent.com/a/example",
    "provider": "google",
    "created_at": "2026-01-03T11:00:00.000000Z",
    "updated_at": "2026-01-03T11:00:00.000000Z"
  }
}
```

**Error Responses:**

**401 Unauthorized** - Invalid or missing token:
```json
{
  "message": "Unauthenticated."
}
```

---

### Social Authentication - Redirect

Get the OAuth redirect URL for social authentication with Google or GitHub.

**Endpoint:** `GET /api/auth/{provider}/redirect`

**Authentication:** None (Public)

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| provider | string | Yes | OAuth provider: `google` or `github` |

**Request Headers:**
```
Accept: application/json
```

**Sample Request:**

```
GET /api/auth/google/redirect
```

**Sample Response (200 OK):**

```json
{
  "redirect_url": "https://accounts.google.com/o/oauth2/auth?client_id=xxx&redirect_uri=xxx&scope=xxx&response_type=code&state=xxx"
}
```

**Error Responses:**

**400 Bad Request** - Invalid provider:
```json
{
  "error": "Invalid provider. Supported providers: google, github"
}
```

**Notes:**
- The client should redirect the user to the `redirect_url`
- User will authenticate with the provider and be redirected back to the callback URL

---

### Social Authentication - Callback

Handle the OAuth callback after user authenticates with the social provider.

**Endpoint:** `GET /api/auth/{provider}/callback`

**Authentication:** None (Public)

**Path Parameters:**

| Parameter | Type | Required | Description |
|-----------|------|----------|-------------|
| provider | string | Yes | OAuth provider: `google` or `github` |

**Query Parameters:**

The OAuth provider will automatically include these parameters:
- `code` - Authorization code from provider
- `state` - CSRF protection token

**Request Headers:**
```
Accept: application/json
```

**Sample Request:**

```
GET /api/auth/google/callback?code=xxx&state=xxx
```

**Sample Response (200 OK):**

```json
{
  "message": "Social authentication successful",
  "user": {
    "id": 3,
    "name": "Alice Johnson",
    "email": "alice.johnson@gmail.com",
    "avatar": "https://lh3.googleusercontent.com/a/example-avatar",
    "provider": "google",
    "onboarding_completed_at": null
  },
  "token": "3|c0h5lm4n1ozp6q7r8s9t0u1v2w3x4y5z6a7b8c9d0e1f2g",
  "token_type": "Bearer"
}
```

**Error Responses:**

**400 Bad Request** - Invalid provider:
```json
{
  "error": "Invalid provider. Supported providers: google, github"
}
```

**500 Internal Server Error** - Authentication failed:
```json
{
  "error": "Social authentication failed",
  "message": "Unable to retrieve user information from provider"
}
```

**Notes:**
- If an account with the provider email already exists, it will be linked to that account
- If the account already has a password-based authentication, the social provider is added as an additional authentication method
- A new user account is created if no existing account is found

---

### Unlink Social Provider

Unlink a social authentication provider from the user's account.

**Endpoint:** `POST /api/auth/unlink-social`

**Authentication:** Required (Bearer Token)

**Request Headers:**
```
Authorization: Bearer {token}
Content-Type: application/json
Accept: application/json
```

**Request Body:** None

**Sample Response (200 OK):**

```json
{
  "message": "Social provider unlinked successfully"
}
```

**Error Responses:**

**401 Unauthorized** - Invalid or missing token:
```json
{
  "message": "Unauthenticated."
}
```

**400 Bad Request** - Cannot unlink (no alternative authentication method):
```json
{
  "error": "Cannot unlink social provider: no password set. Add a password first to maintain account access."
}
```

**Notes:**
- Users must have an alternative authentication method (password) before unlinking their social provider
- This prevents users from being locked out of their accounts

---

## Security Notes

1. **Token Expiration**: All tokens expire after 30 days
2. **Password Requirements**: Passwords must meet Laravel's default complexity requirements
3. **HTTPS Required**: All authentication endpoints should be accessed over HTTPS in production
4. **Rate Limiting**: Authentication endpoints may be rate-limited to prevent brute force attacks
5. **CSRF Protection**: Web-based OAuth flows include state parameter for CSRF protection

---

## Onboarding Status

Starting with the onboarding feature, all authentication responses (register, login, and social callback) include the `onboarding_completed_at` field:

- **`null`**: User has not completed onboarding yet - show onboarding screens
- **Timestamp**: User completed onboarding at this time - proceed to main app

This allows your frontend to immediately determine if a user needs to go through onboarding without making an additional API call.

**Example usage:**

```javascript
// After login/register
const response = await login(email, password);

if (response.user.onboarding_completed_at === null) {
    // Show onboarding screens
    navigateToOnboarding();
} else {
    // Proceed to main app
    navigateToHome();
}
```

For more details on the onboarding flow, see the [Onboarding API Documentation](./onboarding-api-documentation.md).

---

## Common Error Codes

| Status Code | Description |
|-------------|-------------|
| 200 | Success |
| 201 | Resource created successfully |
| 400 | Bad request (invalid parameters) |
| 401 | Unauthorized (invalid or missing token) |
| 403 | Forbidden (insufficient permissions) |
| 422 | Unprocessable Entity (validation errors) |
| 500 | Internal server error |

---

## Token Management Best Practices

1. **Store Securely**: Store tokens securely on the client (e.g., httpOnly cookies or secure storage)
2. **Include in Requests**: Include the token in the Authorization header for all protected endpoints
3. **Handle Expiration**: Implement token refresh logic or re-authentication when tokens expire
4. **Logout**: Always call the logout endpoint when users sign out to revoke tokens
5. **Multi-Device**: Use logout-all when user wants to sign out from all devices (security feature)

---

## Next Steps

- [Decks and Cards API Documentation](./decks-cards-api-documentation.md)
- [Import API Documentation](./import-api-documentation.md)


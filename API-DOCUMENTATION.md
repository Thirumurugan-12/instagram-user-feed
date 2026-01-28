# Instagram User Feed REST API Documentation

Complete API reference for the Instagram User Feed REST API.

## Base URL

When running locally with Docker:
```
http://localhost:8080
```

## Authentication

The API requires Instagram credentials for authentication. You can provide credentials in two ways:

### 1. Environment Variables (Recommended)

Set credentials in your `.env` file or Docker environment:

```env
INSTAGRAM_USERNAME=your_username
INSTAGRAM_PASSWORD=your_password
```

### 2. Basic Authentication Header

Include credentials in the Authorization header:

```bash
curl -u username:password http://localhost:8080/api/profile/robertdowneyjr
```

Or with explicit header:

```bash
curl -H "Authorization: Basic $(echo -n 'username:password' | base64)" \
  http://localhost:8080/api/profile/robertdowneyjr
```

### 3. Login Endpoint

Alternatively, use the login endpoint to authenticate:

```bash
curl -X POST http://localhost:8080/api/login \
  -H "Content-Type: application/json" \
  -d '{"username": "your_username", "password": "your_password"}'
```

## Response Format

All responses are in JSON format.

### Success Response

```json
{
  "success": true,
  "data": { ... }
}
```

### Error Response

```json
{
  "success": false,
  "error": {
    "message": "Error message",
    "code": 400,
    "details": "Additional error details"
  }
}
```

## HTTP Status Codes

| Code | Description |
|------|-------------|
| 200 | Success |
| 201 | Created |
| 400 | Bad Request - Invalid parameters |
| 401 | Unauthorized - Authentication failed |
| 404 | Not Found - Resource doesn't exist |
| 500 | Internal Server Error |

## Endpoints

### Health Check

Check if the API is running.

**Endpoint:** `GET /`

**Response:**

```json
{
  "success": true,
  "message": "Instagram User Feed REST API",
  "version": "1.0.0"
}
```

**Example:**

```bash
curl http://localhost:8080/
```

---

### Authentication

#### Login

Authenticate with Instagram credentials.

**Endpoint:** `POST /api/login`

**Request Body:**

```json
{
  "username": "your_username",
  "password": "your_password"
}
```

**Response:**

```json
{
  "success": true,
  "message": "Login successful"
}
```

**Example:**

```bash
curl -X POST http://localhost:8080/api/login \
  -H "Content-Type: application/json" \
  -d '{"username": "your_username", "password": "your_password"}'
```

---

### Profile Operations

#### Get Profile

Get user profile information by username.

**Endpoint:** `GET /api/profile/{username}`

**Parameters:**
- `username` (string, required) - Instagram username

**Response:**

```json
{
  "success": true,
  "data": {
    "id": 1518284433,
    "username": "robertdowneyjr",
    "full_name": "Robert Downey Jr. Official",
    "biography": "@officialfootprintcoalition @coreresponse",
    "followers": 46382057,
    "following": 50,
    "profile_picture": "https://...",
    "external_url": "http://coreresponse.org/covid19",
    "is_private": false,
    "is_verified": true,
    "media_count": 453
  }
}
```

**Example:**

```bash
curl http://localhost:8080/api/profile/robertdowneyjr
```

---

#### Get User Medias

Get user's media posts with optional pagination.

**Endpoint:** `GET /api/profile/{username}/medias`

**Parameters:**
- `username` (string, required) - Instagram username
- `cursor` (string, optional) - Pagination cursor for next page

**Response:**

```json
{
  "success": true,
  "data": {
    "medias": [
      {
        "id": "2307655221969878423",
        "type": "GraphImage",
        "thumbnail": "https://...",
        "display_url": "https://...",
        "link": "https://www.instagram.com/p/CAGcDKplv2X/",
        "caption": "The sweetest things...",
        "likes": 687988,
        "comments": 3308,
        "date": "2020-05-12T22:06:01+02:00",
        "width": 1080,
        "height": 1350,
        "video_url": null
      }
    ],
    "has_more": true,
    "end_cursor": "available"
  }
}
```

**Example:**

```bash
# First page
curl http://localhost:8080/api/profile/robertdowneyjr/medias

# With pagination
curl "http://localhost:8080/api/profile/robertdowneyjr/medias?cursor=CURSOR_VALUE"
```

---

#### Get User Stories

Get user's active stories.

**Endpoint:** `GET /api/profile/{userId}/stories`

**Parameters:**
- `userId` (integer, required) - Instagram user ID (numeric)

**Response:**

```json
{
  "success": true,
  "data": {
    "stories": [
      {
        "id": "2307655221969878423",
        "type": "GraphStoryImage",
        "display_url": "https://...",
        "video_url": null,
        "expiring_at": 1589318761,
        "taken_at": 1589232361
      }
    ]
  }
}
```

**Example:**

```bash
curl http://localhost:8080/api/profile/1518284433/stories
```

---

#### Get User Highlights

Get user's story highlights.

**Endpoint:** `GET /api/profile/{userId}/highlights`

**Parameters:**
- `userId` (integer, required) - Instagram user ID (numeric)

**Response:**

```json
{
  "success": true,
  "data": {
    "highlights": [
      {
        "id": "17934756293192837",
        "title": "Highlight Title",
        "cover_media": "https://..."
      }
    ]
  }
}
```

**Example:**

```bash
curl http://localhost:8080/api/profile/1518284433/highlights
```

---

### Media Operations

#### Get Media Details

Get detailed information about a specific media post.

**Endpoint:** `GET /api/media/{mediaId}`

**Parameters:**
- `mediaId` (string, required) - Instagram media ID

**Response:**

```json
{
  "success": true,
  "data": {
    "id": "2307655221969878423",
    "type": "GraphImage",
    "shortcode": "CAGcDKplv2X",
    "display_url": "https://...",
    "video_url": null,
    "caption": "The sweetest things...",
    "likes": 687988,
    "comments": 3308,
    "date": "2020-05-12T22:06:01+02:00",
    "owner": {
      "id": 1518284433,
      "username": "robertdowneyjr"
    },
    "location": "Los Angeles, California"
  }
}
```

**Example:**

```bash
curl http://localhost:8080/api/media/2307655221969878423
```

---

#### Like Media

Like a media post.

**Endpoint:** `POST /api/media/{mediaId}/like`

**Parameters:**
- `mediaId` (integer, required) - Instagram media ID (numeric)

**Response:**

```json
{
  "success": true,
  "message": "Media liked successfully",
  "data": {
    "status": "ok"
  }
}
```

**Example:**

```bash
curl -X POST http://localhost:8080/api/media/2307655221969878423/like
```

---

#### Unlike Media

Unlike a media post.

**Endpoint:** `POST /api/media/{mediaId}/unlike`

**Parameters:**
- `mediaId` (integer, required) - Instagram media ID (numeric)

**Response:**

```json
{
  "success": true,
  "message": "Media unliked successfully",
  "data": {
    "status": "ok"
  }
}
```

**Example:**

```bash
curl -X POST http://localhost:8080/api/media/2307655221969878423/unlike
```

---

#### Comment on Media

Post a comment on a media.

**Endpoint:** `POST /api/media/{mediaId}/comment`

**Parameters:**
- `mediaId` (integer, required) - Instagram media ID (numeric)

**Request Body:**

```json
{
  "message": "Great post!"
}
```

**Response:**

```json
{
  "success": true,
  "message": "Comment posted successfully",
  "data": {
    "status": "ok"
  }
}
```

**Example:**

```bash
curl -X POST http://localhost:8080/api/media/2307655221969878423/comment \
  -H "Content-Type: application/json" \
  -d '{"message": "Great post!"}'
```

---

### Follow Operations

#### Follow User

Follow a user.

**Endpoint:** `POST /api/user/{userId}/follow`

**Parameters:**
- `userId` (integer, required) - Instagram user ID (numeric)

**Response:**

```json
{
  "success": true,
  "message": "User followed successfully",
  "data": {
    "status": "ok"
  }
}
```

**Example:**

```bash
curl -X POST http://localhost:8080/api/user/1518284433/follow
```

---

#### Unfollow User

Unfollow a user.

**Endpoint:** `POST /api/user/{userId}/unfollow`

**Parameters:**
- `userId` (integer, required) - Instagram user ID (numeric)

**Response:**

```json
{
  "success": true,
  "message": "User unfollowed successfully",
  "data": {
    "status": "ok"
  }
}
```

**Example:**

```bash
curl -X POST http://localhost:8080/api/user/1518284433/unfollow
```

---

#### Get Followers

Get a user's followers list with pagination.

**Endpoint:** `GET /api/user/{userId}/followers`

**Parameters:**
- `userId` (integer, required) - Instagram user ID (numeric)
- `cursor` (string, optional) - Pagination cursor for next page

**Response:**

```json
{
  "success": true,
  "data": {
    "followers": [
      {
        "id": 123456789,
        "username": "johndoe",
        "full_name": "John Doe",
        "profile_picture": "https://...",
        "is_verified": false
      }
    ],
    "has_more": true,
    "end_cursor": "CURSOR_VALUE"
  }
}
```

**Example:**

```bash
# First page
curl http://localhost:8080/api/user/1518284433/followers

# With pagination
curl "http://localhost:8080/api/user/1518284433/followers?cursor=CURSOR_VALUE"
```

---

#### Get Following

Get a user's following list with pagination.

**Endpoint:** `GET /api/user/{userId}/following`

**Parameters:**
- `userId` (integer, required) - Instagram user ID (numeric)
- `cursor` (string, optional) - Pagination cursor for next page

**Response:**

```json
{
  "success": true,
  "data": {
    "following": [
      {
        "id": 123456789,
        "username": "johndoe",
        "full_name": "John Doe",
        "profile_picture": "https://...",
        "is_verified": false
      }
    ],
    "has_more": true,
    "end_cursor": "CURSOR_VALUE"
  }
}
```

**Example:**

```bash
# First page
curl http://localhost:8080/api/user/1518284433/following

# With pagination
curl "http://localhost:8080/api/user/1518284433/following?cursor=CURSOR_VALUE"
```

---

## Rate Limiting

⚠️ **Important:** Instagram has rate limits on API requests. To avoid being rate limited or banned:

1. **Cache aggressively** - The library caches session data automatically
2. **Add delays** - Wait 1-2 seconds between requests
3. **Don't abuse** - Don't make excessive requests in short periods
4. **Use pagination** - Don't fetch all data at once
5. **Respect Instagram's ToS** - This library is for educational purposes

### Recommended Request Intervals

- Profile requests: 2-3 seconds between requests
- Media fetching: 1-2 seconds between pages
- Follow/Like actions: 3-5 seconds between actions
- Stories: 2-3 seconds between requests

## Error Handling

### Common Errors

#### 401 Unauthorized

```json
{
  "success": false,
  "error": {
    "message": "Authentication failed",
    "code": 401,
    "details": "Invalid credentials"
  }
}
```

**Solution:** Check your Instagram credentials.

#### 404 Not Found

```json
{
  "success": false,
  "error": {
    "message": "Profile not found",
    "code": 404,
    "details": "User does not exist"
  }
}
```

**Solution:** Verify the username or ID is correct.

#### 429 Rate Limited

Instagram may temporarily block your account if too many requests are made.

**Solution:**
- Wait before making more requests
- Implement exponential backoff
- Reduce request frequency

#### 500 Internal Server Error

```json
{
  "success": false,
  "error": {
    "message": "Internal Server Error",
    "code": 500,
    "details": "Unexpected error occurred"
  }
}
```

**Solution:** Check server logs with `docker-compose logs`.

## Usage Examples

### Python

```python
import requests
import time

BASE_URL = "http://localhost:8080"

# Get profile
response = requests.get(f"{BASE_URL}/api/profile/robertdowneyjr")
profile = response.json()
print(f"Username: {profile['data']['username']}")
print(f"Followers: {profile['data']['followers']}")

# Get medias with pagination
medias = []
cursor = None

while True:
    url = f"{BASE_URL}/api/profile/robertdowneyjr/medias"
    if cursor:
        url += f"?cursor={cursor}"
    
    response = requests.get(url)
    data = response.json()
    
    medias.extend(data['data']['medias'])
    
    if not data['data']['has_more']:
        break
    
    cursor = data['data']['end_cursor']
    time.sleep(2)  # Rate limiting

print(f"Total medias: {len(medias)}")
```

### JavaScript/Node.js

```javascript
const axios = require('axios');

const BASE_URL = 'http://localhost:8080';

async function getProfile(username) {
  try {
    const response = await axios.get(`${BASE_URL}/api/profile/${username}`);
    return response.data;
  } catch (error) {
    console.error('Error:', error.response.data);
    throw error;
  }
}

async function likePost(mediaId) {
  try {
    const response = await axios.post(`${BASE_URL}/api/media/${mediaId}/like`);
    return response.data;
  } catch (error) {
    console.error('Error:', error.response.data);
    throw error;
  }
}

// Usage
(async () => {
  const profile = await getProfile('robertdowneyjr');
  console.log(`Username: ${profile.data.username}`);
  console.log(`Followers: ${profile.data.followers}`);
})();
```

### PHP

```php
<?php

$baseUrl = 'http://localhost:8080';

// Get profile
$ch = curl_init("$baseUrl/api/profile/robertdowneyjr");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$profile = json_decode($response, true);
echo "Username: " . $profile['data']['username'] . "\n";
echo "Followers: " . $profile['data']['followers'] . "\n";

// Like a post
$ch = curl_init("$baseUrl/api/media/2307655221969878423/like");
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

echo $response . "\n";
```

## CORS

The API includes CORS headers to allow cross-origin requests:

```
Access-Control-Allow-Origin: *
Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS
Access-Control-Allow-Headers: Content-Type, Authorization
```

This allows you to call the API from web browsers and JavaScript applications.

## Best Practices

1. **Cache responses** - Don't request the same data repeatedly
2. **Handle errors gracefully** - Always check the `success` field
3. **Implement retry logic** - Use exponential backoff for failed requests
4. **Monitor rate limits** - Keep track of request frequency
5. **Use pagination** - Don't fetch large datasets at once
6. **Validate input** - Check parameters before making requests
7. **Secure credentials** - Never expose your Instagram credentials
8. **Log requests** - Keep track of API usage for debugging

## Security Notes

⚠️ **Warning:**

1. This API exposes Instagram functionality - use responsibly
2. Never expose the API publicly without proper authentication
3. Instagram credentials are sensitive - protect them
4. Using this API may violate Instagram's Terms of Service
5. This is intended for personal use and educational purposes only
6. Instagram may ban accounts that violate their automation policies

## Support

For issues and questions:

- Check the [README-DOCKER.md](README-DOCKER.md) for Docker-specific help
- Review the main [README.md](README.md) for library documentation
- Open an issue on [GitHub](https://github.com/Thirumurugan-12/instagram-user-feed/issues)

## License

This API wrapper is part of the instagram-user-feed library and follows the same MIT license.

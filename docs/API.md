# Pvidheop - API Documentation

Complete REST API documentation for Pvidheop library.

## Base URL

```
/pvidheop/api/v1
```

## Authentication

All API endpoints support optional token-based authentication via query parameters or headers:

```bash
# Query parameter
GET /pvidheop/api/v1/media/123?token=eyJ...

# Authorization header
Authorization: Bearer eyJ...
```

## Response Format

All responses are in JSON format:

### Success Response

```json
{
  "success": true,
  "data": {
    "id": "video-001",
    "title": "Video Title",
    "type": "video"
  }
}
```

### Error Response

```json
{
  "success": false,
  "error": "Error message"
}
```

## Endpoints

### Media Management

#### Get Media

```http
GET /pvidheop/api/v1/media/{mediaId}
```

**Parameters:**
- `mediaId` (string, required): Media ID

**Response:**
```json
{
  "success": true,
  "data": {
    "id": "video-001",
    "filePath": "/var/media/videos/movie.mp4",
    "type": "video",
    "metadata": {
      "title": "Amazing Movie",
      "description": "A great movie"
    },
    "privacy": "public",
    "owner": "user-123",
    "tags": ["movie", "action"],
    "categories": ["movies", "entertainment"],
    "createdAt": "2024-01-15T10:30:00+00:00",
    "updatedAt": "2024-01-15T10:30:00+00:00",
    "expiresAt": null
  }
}
```

#### List Media

```http
GET /pvidheop/api/v1/media
```

**Query Parameters:**
- `privacy` (string, optional): Filter by privacy level (public, private, protected)
- `owner` (string, optional): Filter by owner
- `tag` (string, optional): Filter by tag
- `category` (string, optional): Filter by category
- `search` (string, optional): Search in title and description

**Response:**
```json
{
  "success": true,
  "data": {
    "count": 5,
    "media": [
      {
        "id": "video-001",
        "type": "video",
        "metadata": { "title": "Video 1" },
        "privacy": "public"
      }
    ]
  }
}
```

#### Register Media

```http
POST /pvidheop/api/v1/media
Content-Type: application/json
```

**Request Body:**
```json
{
  "mediaId": "video-001",
  "filePath": "/var/media/videos/movie.mp4",
  "type": "video",
  "metadata": {
    "title": "Amazing Movie",
    "description": "A great movie",
    "duration": 7200
  },
  "privacy": "public",
  "owner": "user-123",
  "tags": ["movie", "action"],
  "categories": ["movies"]
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": "video-001",
    "type": "video",
    "privacy": "public",
    "createdAt": "2024-01-15T10:30:00+00:00"
  }
}
```

#### Update Media

```http
PUT /pvidheop/api/v1/media/{mediaId}
Content-Type: application/json
```

**Request Body:**
```json
{
  "metadata": {
    "title": "Updated Title",
    "description": "Updated description"
  },
  "privacy": "private",
  "tags": ["updated-tag"],
  "categories": ["updated-category"]
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "id": "video-001",
    "metadata": {
      "title": "Updated Title"
    },
    "privacy": "private"
  }
}
```

#### Delete Media

```http
DELETE /pvidheop/api/v1/media/{mediaId}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "message": "Media deleted successfully"
  }
}
```

### Security

#### Generate Access Token

```http
POST /pvidheop/api/v1/media/{mediaId}/token
Content-Type: application/json
```

**Request Body:**
```json
{
  "expiryTime": 3600
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "token": "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...",
    "mediaId": "video-001",
    "expiresIn": 3600
  }
}
```

#### Generate Signed URL

```http
POST /pvidheop/api/v1/media/{mediaId}/signed-url
Content-Type: application/json
```

**Request Body:**
```json
{
  "baseUrl": "https://example.com/stream/video-001",
  "expiryTime": 3600,
  "parameters": {
    "quality": "hd"
  }
}
```

**Response:**
```json
{
  "success": true,
  "data": {
    "signedUrl": "https://example.com/stream/video-001?media_id=video-001&expires=1705315800&signature=abc123...",
    "mediaId": "video-001",
    "expiresIn": 3600
  }
}
```

## HTTP Status Codes

| Code | Meaning |
|------|---------|
| 200 | OK - Request successful |
| 201 | Created - Resource created successfully |
| 400 | Bad Request - Invalid parameters |
| 403 | Forbidden - Access denied |
| 404 | Not Found - Resource not found |
| 500 | Internal Server Error |

## Error Codes

| Code | Message | Description |
|------|---------|-------------|
| 1001 | Streaming Error | Error during streaming operation |
| 1002 | Processing Error | Error during media processing |
| 1003 | Security Error | Security validation failed |
| 1004 | Media Error | Media operation failed |
| 1005 | API Error | API operation failed |
| 1006 | Config Error | Configuration error |
| 1007 | File Not Found | File does not exist |
| 1008 | Invalid Format | Invalid file format |
| 1009 | Permission Denied | Access denied |

## Rate Limiting

API requests are rate limited to prevent abuse:

- **Default Limit**: 1000 requests per hour
- **Rate Limit Window**: 3600 seconds

Rate limit headers:

```
X-RateLimit-Limit: 1000
X-RateLimit-Remaining: 999
X-RateLimit-Reset: 1705315800
```

## Examples

### cURL Examples

#### Get Media

```bash
curl -X GET "https://example.com/pvidheop/api/v1/media/video-001"
```

#### Register Media

```bash
curl -X POST "https://example.com/pvidheop/api/v1/media" \
  -H "Content-Type: application/json" \
  -d '{
    "mediaId": "video-001",
    "filePath": "/var/media/videos/movie.mp4",
    "type": "video",
    "metadata": {
      "title": "Amazing Movie"
    },
    "privacy": "public"
  }'
```

#### Generate Token

```bash
curl -X POST "https://example.com/pvidheop/api/v1/media/video-001/token" \
  -H "Content-Type: application/json" \
  -d '{
    "expiryTime": 3600
  }'
```

#### Generate Signed URL

```bash
curl -X POST "https://example.com/pvidheop/api/v1/media/video-001/signed-url" \
  -H "Content-Type: application/json" \
  -d '{
    "baseUrl": "https://example.com/stream/video-001",
    "expiryTime": 3600
  }'
```

### JavaScript Examples

#### Fetch Media

```javascript
fetch('/pvidheop/api/v1/media/video-001')
  .then(response => response.json())
  .then(data => console.log(data.data));
```

#### Register Media

```javascript
fetch('/pvidheop/api/v1/media', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    mediaId: 'video-001',
    filePath: '/var/media/videos/movie.mp4',
    type: 'video',
    metadata: { title: 'Amazing Movie' },
    privacy: 'public'
  })
})
.then(response => response.json())
.then(data => console.log(data.data));
```

#### Generate Token

```javascript
fetch('/pvidheop/api/v1/media/video-001/token', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    expiryTime: 3600
  })
})
.then(response => response.json())
.then(data => {
  console.log('Token:', data.data.token);
});
```

## Webhooks (Future)

Pvidheop will support webhooks for media events:

- `media.created`
- `media.updated`
- `media.deleted`
- `media.processing_started`
- `media.processing_completed`
- `media.processing_failed`

# Quick Start Guide - Docker & REST API

Get started with the Instagram User Feed REST API in 5 minutes!

## Prerequisites

- Docker and Docker Compose installed
- Instagram account (a dummy account is recommended)
- Basic knowledge of REST APIs

## 1. Clone and Setup

```bash
# Clone the repository
git clone https://github.com/Thirumurugan-12/instagram-user-feed.git
cd instagram-user-feed

# Create environment file
cp .env.example .env
```

## 2. Configure Instagram Credentials

Edit `.env` and add your Instagram credentials:

```bash
INSTAGRAM_USERNAME=your_instagram_username
INSTAGRAM_PASSWORD=your_instagram_password
API_PORT=8080
```

⚠️ **Important**: Use a dedicated Instagram account for testing. Do not use your main account.

## 3. Install Dependencies

```bash
# Install PHP dependencies (required before building Docker image)
composer install --no-dev
```

If you don't have Composer installed locally, you can skip this step and let Docker handle it (though build time will be longer).

## 4. Build and Run

```bash
# Build and start the container
docker-compose up -d

# Check if it's running
docker-compose ps

# View logs
docker-compose logs -f
```

The API will be available at `http://localhost:8080`

## 5. Test the API

### Health Check

```bash
curl http://localhost:8080/
```

Expected response:
```json
{
  "success": true,
  "message": "Instagram User Feed REST API",
  "version": "1.0.0"
}
```

### Get a Profile

```bash
curl http://localhost:8080/api/profile/robertdowneyjr
```

### Get User's Medias

```bash
curl http://localhost:8080/api/profile/robertdowneyjr/medias
```

### Like a Post

```bash
curl -X POST http://localhost:8080/api/media/2307655221969878423/like
```

## 6. Use with Your Application

### Python Example

```python
import requests

# Get profile
response = requests.get('http://localhost:8080/api/profile/robertdowneyjr')
data = response.json()

if data['success']:
    profile = data['data']
    print(f"Username: {profile['username']}")
    print(f"Followers: {profile['followers']}")
else:
    print(f"Error: {data['error']['message']}")
```

### JavaScript Example

```javascript
// Get profile
fetch('http://localhost:8080/api/profile/robertdowneyjr')
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      console.log('Username:', data.data.username);
      console.log('Followers:', data.data.followers);
    } else {
      console.error('Error:', data.error.message);
    }
  });
```

## Common Commands

```bash
# Start the API
docker-compose up -d

# Stop the API
docker-compose down

# View logs
docker-compose logs -f

# Restart the API
docker-compose restart

# Rebuild after code changes
docker-compose build --no-cache
docker-compose up -d

# Remove everything (including volumes)
docker-compose down -v
```

## Troubleshooting

### "Authentication failed"

- Check your Instagram credentials in `.env`
- Ensure your Instagram account doesn't have 2FA enabled
- Try logging into Instagram from a browser first

### "Port 8080 is already in use"

Change the port in `.env`:
```bash
API_PORT=9000
```

### "Container won't start"

Check logs:
```bash
docker-compose logs
```

### "Permission denied on cache directory"

```bash
chmod -R 775 cache/
```

## Next Steps

- Read the [Complete Docker Guide](README-DOCKER.md)
- Check the [API Documentation](API-DOCUMENTATION.md) for all endpoints
- See [examples/](examples/) for more code examples
- Run the test script: `./test-docker-api.sh`

## Security Notes

⚠️ **Important Security Considerations:**

1. **Never expose the API publicly** without proper authentication
2. **Use a dedicated Instagram account** - not your personal account
3. **Respect Instagram's Terms of Service** - this is for educational/personal use
4. **Rate limiting** - Instagram will ban your account if you make too many requests
5. **Don't commit credentials** - never push your `.env` file to Git

## Support

- 📖 [Full Documentation](README-DOCKER.md)
- 🔧 [API Reference](API-DOCUMENTATION.md)
- 🐛 [Report Issues](https://github.com/Thirumurugan-12/instagram-user-feed/issues)

---

**Happy coding! 🚀**

# Docker Setup Guide

This guide will help you set up and run the Instagram User Feed API using Docker.

## Prerequisites

- Docker installed on your system
- Docker Compose installed (usually comes with Docker Desktop)
- Instagram account credentials

## Quick Start

### 1. Clone the Repository

```bash
git clone https://github.com/Thirumurugan-12/instagram-user-feed.git
cd instagram-user-feed
```

### 2. Configure Environment Variables

Copy the example environment file and update it with your Instagram credentials:

```bash
cp .env.example .env
```

Edit `.env` and set your credentials:

```env
INSTAGRAM_USERNAME=your_instagram_username
INSTAGRAM_PASSWORD=your_instagram_password
API_PORT=8080
CACHE_DIR=/var/www/html/cache
```

### 3. Build and Run with Docker Compose

```bash
docker-compose up -d
```

This will:
- Build the Docker image
- Start the API server on port 8080 (or your configured port)
- Mount the cache directory for session persistence

### 4. Verify the API is Running

```bash
curl http://localhost:8080/
```

You should see a JSON response:

```json
{
    "success": true,
    "message": "Instagram User Feed REST API",
    "version": "1.0.0"
}
```

## Docker Commands

### Build the Docker Image

```bash
docker build -t instagram-feed-api .
```

### Run with Docker (without Docker Compose)

```bash
docker run -d \
  -p 8080:80 \
  -e INSTAGRAM_USERNAME=your_username \
  -e INSTAGRAM_PASSWORD=your_password \
  -v $(pwd)/cache:/var/www/html/cache \
  --name instagram-api \
  instagram-feed-api
```

### View Logs

```bash
# Docker Compose
docker-compose logs -f

# Docker
docker logs -f instagram-api
```

### Stop the Container

```bash
# Docker Compose
docker-compose down

# Docker
docker stop instagram-api
docker rm instagram-api
```

### Restart the Container

```bash
# Docker Compose
docker-compose restart

# Docker
docker restart instagram-api
```

## Configuration

### Environment Variables

| Variable | Description | Default |
|----------|-------------|---------|
| `INSTAGRAM_USERNAME` | Your Instagram username | Required |
| `INSTAGRAM_PASSWORD` | Your Instagram password | Required |
| `API_PORT` | Port to expose the API on | 8080 |
| `CACHE_DIR` | Directory for caching session data | /var/www/html/cache |

### Volume Mounting

The cache directory is mounted as a volume to persist Instagram session data between container restarts. This is important because:

- It prevents repeated logins to Instagram
- Reduces the risk of rate limiting
- Instagram sessions can last up to 1 year

```yaml
volumes:
  - ./cache:/var/www/html/cache
```

### Port Configuration

By default, the API is exposed on port 8080. You can change this by:

1. Updating the `API_PORT` in your `.env` file
2. Or modifying the `ports` section in `docker-compose.yml`:

```yaml
ports:
  - "9000:80"  # Expose on port 9000 instead
```

## Health Checks

The Docker container includes health checks to ensure the API is running properly:

```yaml
healthcheck:
  test: ["CMD", "curl", "-f", "http://localhost/"]
  interval: 30s
  timeout: 3s
  retries: 3
  start_period: 10s
```

Check the health status:

```bash
docker-compose ps
```

## Troubleshooting

### Container Won't Start

1. Check the logs:
   ```bash
   docker-compose logs
   ```

2. Verify your credentials are correct in `.env`

3. Ensure the cache directory has proper permissions:
   ```bash
   chmod -R 775 cache/
   ```

### Authentication Errors

If you see "Authentication failed" errors:

1. Verify your Instagram credentials are correct
2. Check if your Instagram account requires 2FA
3. Try logging in to Instagram from a browser first
4. Clear the cache directory and restart:
   ```bash
   rm -rf cache/*
   docker-compose restart
   ```

### Port Already in Use

If port 8080 is already in use:

1. Change the `API_PORT` in `.env` to a different port
2. Or stop the service using port 8080

### Cache Permission Issues

If you encounter permission errors with the cache directory:

```bash
# On Linux/Mac
sudo chown -R 33:33 cache/  # www-data user in container

# Or make it writable by all (less secure)
chmod -R 777 cache/
```

### Instagram Rate Limiting

Instagram may rate limit your requests. To avoid this:

1. Use the cache effectively (don't delete cache files)
2. Add delays between requests
3. Don't make too many requests in a short period
4. Consider using a proxy (see examples/using-proxies.php)

## Advanced Configuration

### Using a Custom Dockerfile

If you need to customize the Docker image:

1. Edit the `Dockerfile`
2. Rebuild the image:
   ```bash
   docker-compose build --no-cache
   ```

### Multi-Stage Builds

For production, you might want to optimize the image size using multi-stage builds. The current Dockerfile uses `--no-dev` flag to exclude development dependencies.

### Running in Production

For production deployments:

1. Use environment variable secrets management (AWS Secrets Manager, HashiCorp Vault, etc.)
2. Set up proper logging and monitoring
3. Use a reverse proxy (nginx, Traefik) in front of the API
4. Enable HTTPS/SSL
5. Implement rate limiting at the proxy level
6. Set appropriate restart policies

Example with nginx as reverse proxy:

```yaml
version: '3.8'

services:
  instagram-api:
    build: .
    environment:
      - INSTAGRAM_USERNAME=${INSTAGRAM_USERNAME}
      - INSTAGRAM_PASSWORD=${INSTAGRAM_PASSWORD}
    volumes:
      - ./cache:/var/www/html/cache
    restart: unless-stopped

  nginx:
    image: nginx:alpine
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./nginx.conf:/etc/nginx/nginx.conf
      - ./ssl:/etc/nginx/ssl
    depends_on:
      - instagram-api
    restart: unless-stopped
```

## Platform-Specific Notes

### Linux

Should work out of the box. Make sure Docker is properly installed and your user is in the `docker` group.

### macOS

Docker Desktop for Mac handles volume mounts and networking automatically. No additional configuration needed.

### Windows

When using Docker Desktop for Windows:

1. Ensure WSL2 backend is enabled
2. Use WSL2 paths for volume mounts if possible
3. Line endings: Set `git config core.autocrlf false` before cloning

## Security Considerations

⚠️ **Important Security Notes:**

1. **Never commit your `.env` file** - It contains sensitive credentials
2. **Use environment variables** - Don't hardcode credentials in the code
3. **Rotate credentials regularly** - Change your Instagram password periodically
4. **Use a dedicated account** - Consider using a separate Instagram account for API access
5. **Limit network exposure** - Don't expose the API to the public internet without proper authentication
6. **Monitor for suspicious activity** - Check your Instagram account for unusual login attempts

## Next Steps

- See [API-DOCUMENTATION.md](API-DOCUMENTATION.md) for available endpoints
- Check out usage examples in the main [README.md](README.md)
- Review Instagram's Terms of Service regarding automated access

## Support

If you encounter issues:

1. Check the [troubleshooting section](#troubleshooting)
2. Review the logs: `docker-compose logs`
3. Open an issue on [GitHub](https://github.com/Thirumurugan-12/instagram-user-feed/issues)

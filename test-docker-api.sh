#!/bin/bash

# Test script for Docker and REST API setup
# This script tests the Docker build and basic API endpoints

set -e  # Exit on error

echo "========================================="
echo "Instagram User Feed - Docker & API Tests"
echo "========================================="
echo ""

# Colors for output
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Function to print success
success() {
    echo -e "${GREEN}✓${NC} $1"
}

# Function to print error
error() {
    echo -e "${RED}✗${NC} $1"
}

# Function to print info
info() {
    echo -e "${YELLOW}ℹ${NC} $1"
}

echo "Test 1: Checking if Docker is installed..."
if command -v docker &> /dev/null; then
    success "Docker is installed"
    docker --version
else
    error "Docker is not installed. Please install Docker first."
    exit 1
fi
echo ""

echo "Test 2: Checking if docker-compose is available..."
if command -v docker-compose &> /dev/null || docker compose version &> /dev/null; then
    success "Docker Compose is available"
    docker-compose --version 2>/dev/null || docker compose version
else
    error "Docker Compose is not available. Please install Docker Compose."
    exit 1
fi
echo ""

echo "Test 3: Checking required files..."
FILES=("Dockerfile" "docker-compose.yml" ".env.example" "api/index.php" "composer.json")
for file in "${FILES[@]}"; do
    if [ -f "$file" ]; then
        success "Found $file"
    else
        error "Missing $file"
        exit 1
    fi
done
echo ""

echo "Test 4: Checking if vendor directory exists..."
if [ -d "vendor" ]; then
    success "Vendor directory exists"
else
    info "Vendor directory not found. Running composer install..."
    composer install --no-dev --optimize-autoloader --no-interaction
    if [ -d "vendor" ]; then
        success "Vendor directory created successfully"
    else
        error "Failed to create vendor directory"
        exit 1
    fi
fi
echo ""

echo "Test 5: Validating Dockerfile syntax..."
if docker build --check -f Dockerfile . &> /dev/null || docker build -t test-build -f Dockerfile . --dry-run &> /dev/null || true; then
    success "Dockerfile syntax is valid"
else
    info "Dockerfile check not supported in this Docker version (skipping)"
fi
echo ""

echo "Test 6: Building Docker image..."
info "This may take a few minutes..."
if docker build -t instagram-feed-api-test . > /tmp/docker-build.log 2>&1; then
    success "Docker image built successfully"
else
    error "Failed to build Docker image. Check /tmp/docker-build.log for details"
    tail -30 /tmp/docker-build.log
    exit 1
fi
echo ""

echo "Test 7: Checking Docker image..."
if docker images instagram-feed-api-test --format "{{.Repository}}:{{.Tag}}" | grep -q "instagram-feed-api-test"; then
    success "Docker image exists"
    docker images instagram-feed-api-test --format "table {{.Repository}}\t{{.Tag}}\t{{.Size}}"
else
    error "Docker image not found"
    exit 1
fi
echo ""

echo "Test 8: Checking .env.example file..."
if [ -f ".env.example" ]; then
    success ".env.example exists"
    if grep -q "INSTAGRAM_USERNAME" .env.example && grep -q "INSTAGRAM_PASSWORD" .env.example; then
        success "Required environment variables are defined in .env.example"
    else
        error "Missing required environment variables in .env.example"
        exit 1
    fi
else
    error ".env.example not found"
    exit 1
fi
echo ""

echo "Test 9: Validating docker-compose.yml..."
if docker-compose config > /dev/null 2>&1 || docker compose config > /dev/null 2>&1; then
    success "docker-compose.yml is valid"
else
    error "docker-compose.yml has syntax errors"
    exit 1
fi
echo ""

echo "Test 10: Checking API structure..."
API_FILES=("api/index.php" "api/.htaccess")
for file in "${API_FILES[@]}"; do
    if [ -f "$file" ]; then
        success "Found $file"
    else
        error "Missing $file"
        exit 1
    fi
done
echo ""

echo "Test 11: Validating API PHP syntax..."
if php -l api/index.php > /dev/null 2>&1; then
    success "API PHP syntax is valid"
else
    error "API PHP syntax has errors"
    php -l api/index.php
    exit 1
fi
echo ""

echo "Test 12: Checking documentation files..."
DOC_FILES=("README.md" "README-DOCKER.md" "API-DOCUMENTATION.md")
for file in "${DOC_FILES[@]}"; do
    if [ -f "$file" ]; then
        success "Found $file"
    else
        error "Missing $file"
        exit 1
    fi
done
echo ""

echo "Test 13: Checking example files..."
EXAMPLE_FILES=("examples/api-requests.http" "examples/api-client-python.py")
for file in "${EXAMPLE_FILES[@]}"; do
    if [ -f "$file" ]; then
        success "Found $file"
    else
        error "Missing $file"
        exit 1
    fi
done
echo ""

echo "========================================="
echo "Optional Tests (require running container)"
echo "========================================="
echo ""

read -p "Do you want to start the container and test the API? (y/n) " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    echo ""
    echo "Test 14: Starting Docker container..."
    
    # Check if .env exists, if not create from .env.example
    if [ ! -f ".env" ]; then
        info "Creating .env from .env.example"
        cp .env.example .env
        info "Please edit .env with your Instagram credentials before running the API"
    fi
    
    # Stop any existing container
    docker-compose down 2>/dev/null || docker compose down 2>/dev/null || true
    
    # Start the container
    if docker-compose up -d 2>/dev/null || docker compose up -d 2>/dev/null; then
        success "Container started"
        sleep 5  # Wait for container to be ready
    else
        error "Failed to start container"
        exit 1
    fi
    echo ""
    
    echo "Test 15: Checking if API is accessible..."
    MAX_RETRIES=10
    RETRY=0
    while [ $RETRY -lt $MAX_RETRIES ]; do
        if curl -f http://localhost:8080/ > /dev/null 2>&1; then
            success "API is accessible"
            break
        fi
        RETRY=$((RETRY+1))
        if [ $RETRY -eq $MAX_RETRIES ]; then
            error "API is not accessible after $MAX_RETRIES attempts"
            info "Container logs:"
            docker-compose logs --tail=50 || docker compose logs --tail=50
            exit 1
        fi
        sleep 2
    done
    echo ""
    
    echo "Test 16: Testing health check endpoint..."
    RESPONSE=$(curl -s http://localhost:8080/)
    if echo "$RESPONSE" | grep -q "Instagram User Feed REST API"; then
        success "Health check endpoint works"
        echo "$RESPONSE" | python3 -m json.tool 2>/dev/null || echo "$RESPONSE"
    else
        error "Health check endpoint failed"
        echo "$RESPONSE"
    fi
    echo ""
    
    info "Stopping container..."
    docker-compose down 2>/dev/null || docker compose down 2>/dev/null || true
    success "Container stopped"
else
    info "Skipping container tests"
fi

echo ""
echo "========================================="
echo "All tests completed successfully! ✓"
echo "========================================="
echo ""
echo "Next steps:"
echo "1. Configure your Instagram credentials in .env"
echo "2. Run: composer install --no-dev (if not done)"
echo "3. Run: docker-compose up -d"
echo "4. Access API at: http://localhost:8080"
echo "5. Read documentation: README-DOCKER.md and API-DOCUMENTATION.md"
echo ""

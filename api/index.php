<?php

declare(strict_types=1);

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', '0');

// Set content type
header('Content-Type: application/json');

// CORS headers
// Note: In production, replace '*' with your specific domain(s) for better security
// Example: header('Access-Control-Allow-Origin: https://yourdomain.com');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../vendor/autoload.php';

use Instagram\Api;
use Instagram\Exception\InstagramException;
use Instagram\Exception\InstagramAuthException;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

/**
 * Send JSON response
 */
function sendResponse(int $statusCode, array $data): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_PRETTY_PRINT);
    exit();
}

/**
 * Send error response
 */
function sendError(int $statusCode, string $message, ?string $details = null): void
{
    $response = [
        'success' => false,
        'error' => [
            'message' => $message,
            'code' => $statusCode
        ]
    ];
    
    if ($details !== null) {
        $response['error']['details'] = $details;
    }
    
    sendResponse($statusCode, $response);
}

/**
 * Get API instance with authentication
 */
function getApi(): Api
{
    static $api = null;
    
    if ($api !== null) {
        return $api;
    }
    
    $cacheDir = getenv('CACHE_DIR') ?: __DIR__ . '/../cache';
    $cachePool = new FilesystemAdapter('Instagram', 0, $cacheDir);
    
    $api = new Api($cachePool);
    
    // Get credentials from environment variables or headers
    $username = getenv('INSTAGRAM_USERNAME');
    $password = getenv('INSTAGRAM_PASSWORD');
    
    // Check for credentials in Authorization header
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (empty($username) && !empty($authHeader) && strpos($authHeader, 'Basic ') === 0) {
        $credentials = base64_decode(substr($authHeader, 6));
        // Validate that credentials contain a colon separator
        if (strpos($credentials, ':') !== false) {
            list($username, $password) = explode(':', $credentials, 2);
        } else {
            sendError(401, 'Invalid Authorization header', 'Credentials must be in "username:password" format');
        }
    }
    
    if (empty($username) || empty($password)) {
        sendError(401, 'Authentication required', 'Instagram credentials not provided');
    }
    
    try {
        $api->login($username, $password);
    } catch (InstagramAuthException $e) {
        sendError(401, 'Authentication failed', $e->getMessage());
    } catch (InstagramException $e) {
        sendError(500, 'Instagram API error', $e->getMessage());
    }
    
    return $api;
}

/**
 * Parse request path and method
 */
function parseRequest(): array
{
    $path = $_SERVER['PATH_INFO'] ?? $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($path, PHP_URL_PATH);
    $path = trim($path, '/');
    
    // Remove 'api/' prefix if present
    if (strpos($path, 'api/') === 0) {
        $path = substr($path, 4);
    }
    
    $method = $_SERVER['REQUEST_METHOD'];
    $parts = explode('/', $path);
    
    return [
        'method' => $method,
        'path' => $path,
        'parts' => $parts
    ];
}

/**
 * Get POST data
 */
function getPostData(): array
{
    $input = file_get_contents('php://input');
    return json_decode($input, true) ?? [];
}

// Main routing logic
try {
    $request = parseRequest();
    $method = $request['method'];
    $parts = $request['parts'];
    
    // Health check endpoint
    if (empty($parts[0]) || $parts[0] === '') {
        sendResponse(200, [
            'success' => true,
            'message' => 'Instagram User Feed REST API',
            'version' => '1.0.0'
        ]);
    }
    
    // Login endpoint - POST /api/login
    if ($parts[0] === 'login' && $method === 'POST') {
        $data = getPostData();
        $username = $data['username'] ?? '';
        $password = $data['password'] ?? '';
        
        if (empty($username) || empty($password)) {
            sendError(400, 'Bad Request', 'Username and password required');
        }
        
        $cacheDir = getenv('CACHE_DIR') ?: __DIR__ . '/../cache';
        $cachePool = new FilesystemAdapter('Instagram', 0, $cacheDir);
        $api = new Api($cachePool);
        
        try {
            $api->login($username, $password);
            sendResponse(200, [
                'success' => true,
                'message' => 'Login successful'
            ]);
        } catch (InstagramAuthException $e) {
            sendError(401, 'Authentication failed', $e->getMessage());
        }
    }
    
    $api = getApi();
    
    // Profile endpoints
    if ($parts[0] === 'profile' && isset($parts[1])) {
        $username = $parts[1];
        
        // GET /api/profile/{username}
        if ($method === 'GET' && count($parts) === 2) {
            try {
                $profile = $api->getProfile($username);
                sendResponse(200, [
                    'success' => true,
                    'data' => [
                        'id' => $profile->getId(),
                        'username' => $profile->getUserName(),
                        'full_name' => $profile->getFullName(),
                        'biography' => $profile->getBiography(),
                        'followers' => $profile->getFollowers(),
                        'following' => $profile->getFollowing(),
                        'profile_picture' => $profile->getProfilePicture(),
                        'external_url' => $profile->getExternalUrl(),
                        'is_private' => $profile->isPrivate(),
                        'is_verified' => $profile->isVerified(),
                        'media_count' => $profile->getMediaCount()
                    ]
                ]);
            } catch (InstagramException $e) {
                sendError(404, 'Profile not found', $e->getMessage());
            }
        }
        
        // GET /api/profile/{username}/medias
        if ($method === 'GET' && isset($parts[2]) && $parts[2] === 'medias') {
            try {
                $profile = $api->getProfile($username);
                $cursor = $_GET['cursor'] ?? null;
                
                if ($cursor) {
                    $profile = $api->getMoreMediasWithCursor($profile->getId(), $cursor);
                } else {
                    $profile = $api->getMoreMedias($profile);
                }
                
                $medias = array_map(function($media) {
                    return [
                        'id' => $media->getId(),
                        'type' => $media->getTypeName(),
                        'thumbnail' => $media->getThumbnailSrc(),
                        'display_url' => $media->getDisplaySrc(),
                        'link' => $media->getLink(),
                        'caption' => $media->getCaption(),
                        'likes' => $media->getLikes(),
                        'comments' => $media->getComments(),
                        'date' => $media->getDate()->format('c'),
                        'width' => $media->getWidth(),
                        'height' => $media->getHeight(),
                        'video_url' => $media->getVideoUrl()
                    ];
                }, $profile->getMedias());
                
                sendResponse(200, [
                    'success' => true,
                    'data' => [
                        'medias' => $medias,
                        'has_more' => $profile->hasMoreMedias(),
                        'end_cursor' => $profile->hasMoreMedias() ? 'available' : null
                    ]
                ]);
            } catch (InstagramException $e) {
                sendError(404, 'Medias not found', $e->getMessage());
            }
        }
        
        // GET /api/profile/{userId}/stories
        if ($method === 'GET' && isset($parts[2]) && $parts[2] === 'stories') {
            try {
                $userId = (int)$username; // Treat username as userId for this endpoint
                $feedStories = $api->getStories($userId);
                
                $stories = array_map(function($story) {
                    return [
                        'id' => $story->getId(),
                        'type' => $story->getTypeName(),
                        'display_url' => $story->getDisplayUrl(),
                        'video_url' => $story->getVideoUrl(),
                        'expiring_at' => $story->getExpiringAt(),
                        'taken_at' => $story->getTakenAt()
                    ];
                }, $feedStories->getStories());
                
                sendResponse(200, [
                    'success' => true,
                    'data' => [
                        'stories' => $stories
                    ]
                ]);
            } catch (InstagramException $e) {
                sendError(404, 'Stories not found', $e->getMessage());
            }
        }
        
        // GET /api/profile/{userId}/highlights
        if ($method === 'GET' && isset($parts[2]) && $parts[2] === 'highlights') {
            try {
                $userId = (int)$username; // Treat username as userId for this endpoint
                $highlights = $api->getStoryHighlightsFolder($userId);
                
                $folders = array_map(function($folder) {
                    return [
                        'id' => $folder->getId(),
                        'title' => $folder->getTitle(),
                        'cover_media' => $folder->getCoverMedia()
                    ];
                }, $highlights->getFolders());
                
                sendResponse(200, [
                    'success' => true,
                    'data' => [
                        'highlights' => $folders
                    ]
                ]);
            } catch (InstagramException $e) {
                sendError(404, 'Highlights not found', $e->getMessage());
            }
        }
    }
    
    // Media endpoints
    if ($parts[0] === 'media' && isset($parts[1])) {
        $mediaId = $parts[1];
        
        // GET /api/media/{mediaId}
        if ($method === 'GET' && count($parts) === 2) {
            try {
                // Create a media object from ID
                $media = new \Instagram\Model\Media();
                $media->setId($mediaId);
                
                $mediaDetailed = $api->getMediaDetailed($media);
                
                sendResponse(200, [
                    'success' => true,
                    'data' => [
                        'id' => $mediaDetailed->getId(),
                        'type' => $mediaDetailed->getTypeName(),
                        'shortcode' => $mediaDetailed->getShortCode(),
                        'display_url' => $mediaDetailed->getDisplaySrc(),
                        'video_url' => $mediaDetailed->getVideoUrl(),
                        'caption' => $mediaDetailed->getCaption(),
                        'likes' => $mediaDetailed->getLikes(),
                        'comments' => $mediaDetailed->getComments(),
                        'date' => $mediaDetailed->getDate()->format('c'),
                        'owner' => [
                            'id' => $mediaDetailed->getOwnerId(),
                            'username' => $mediaDetailed->getOwnerUsername()
                        ],
                        'location' => $mediaDetailed->getLocationName()
                    ]
                ]);
            } catch (InstagramException $e) {
                sendError(404, 'Media not found', $e->getMessage());
            }
        }
        
        // POST /api/media/{mediaId}/like
        if ($method === 'POST' && isset($parts[2]) && $parts[2] === 'like') {
            try {
                $postId = (int)$mediaId;
                $result = $api->like($postId);
                sendResponse(200, [
                    'success' => true,
                    'message' => 'Media liked successfully',
                    'data' => ['status' => $result]
                ]);
            } catch (InstagramException $e) {
                sendError(400, 'Failed to like media', $e->getMessage());
            }
        }
        
        // POST /api/media/{mediaId}/unlike
        if ($method === 'POST' && isset($parts[2]) && $parts[2] === 'unlike') {
            try {
                $postId = (int)$mediaId;
                $result = $api->unlike($postId);
                sendResponse(200, [
                    'success' => true,
                    'message' => 'Media unliked successfully',
                    'data' => ['status' => $result]
                ]);
            } catch (InstagramException $e) {
                sendError(400, 'Failed to unlike media', $e->getMessage());
            }
        }
        
        // POST /api/media/{mediaId}/comment
        if ($method === 'POST' && isset($parts[2]) && $parts[2] === 'comment') {
            try {
                $data = getPostData();
                $message = $data['message'] ?? '';
                
                if (empty($message)) {
                    sendError(400, 'Bad Request', 'Comment message required');
                }
                
                $postId = (int)$mediaId;
                $result = $api->commentPost($postId, $message);
                sendResponse(200, [
                    'success' => true,
                    'message' => 'Comment posted successfully',
                    'data' => ['status' => $result]
                ]);
            } catch (InstagramException $e) {
                sendError(400, 'Failed to post comment', $e->getMessage());
            }
        }
    }
    
    // User follow/unfollow endpoints
    if ($parts[0] === 'user' && isset($parts[1])) {
        $userId = (int)$parts[1];
        
        // POST /api/user/{userId}/follow
        if ($method === 'POST' && isset($parts[2]) && $parts[2] === 'follow') {
            try {
                $result = $api->follow($userId);
                sendResponse(200, [
                    'success' => true,
                    'message' => 'User followed successfully',
                    'data' => ['status' => $result]
                ]);
            } catch (InstagramException $e) {
                sendError(400, 'Failed to follow user', $e->getMessage());
            }
        }
        
        // POST /api/user/{userId}/unfollow
        if ($method === 'POST' && isset($parts[2]) && $parts[2] === 'unfollow') {
            try {
                $result = $api->unfollow($userId);
                sendResponse(200, [
                    'success' => true,
                    'message' => 'User unfollowed successfully',
                    'data' => ['status' => $result]
                ]);
            } catch (InstagramException $e) {
                sendError(400, 'Failed to unfollow user', $e->getMessage());
            }
        }
        
        // GET /api/user/{userId}/followers
        if ($method === 'GET' && isset($parts[2]) && $parts[2] === 'followers') {
            try {
                $endCursor = $_GET['cursor'] ?? null;
                
                if ($endCursor) {
                    $followerFeed = $api->getMoreFollowers($userId, $endCursor);
                } else {
                    $followerFeed = $api->getFollowers($userId);
                }
                
                $followers = array_map(function($user) {
                    return [
                        'id' => $user->getId(),
                        'username' => $user->getUserName(),
                        'full_name' => $user->getFullName(),
                        'profile_picture' => $user->getProfilePicUrl(),
                        'is_verified' => $user->getVerified()
                    ];
                }, $followerFeed->getUsers());
                
                sendResponse(200, [
                    'success' => true,
                    'data' => [
                        'followers' => $followers,
                        'has_more' => $followerFeed->hasNextPage(),
                        'end_cursor' => $followerFeed->getEndCursor()
                    ]
                ]);
            } catch (InstagramException $e) {
                sendError(404, 'Followers not found', $e->getMessage());
            }
        }
        
        // GET /api/user/{userId}/following
        if ($method === 'GET' && isset($parts[2]) && $parts[2] === 'following') {
            try {
                $endCursor = $_GET['cursor'] ?? null;
                
                if ($endCursor) {
                    $followingFeed = $api->getMoreFollowings($userId, $endCursor);
                } else {
                    $followingFeed = $api->getFollowings($userId);
                }
                
                $following = array_map(function($user) {
                    return [
                        'id' => $user->getId(),
                        'username' => $user->getUserName(),
                        'full_name' => $user->getFullName(),
                        'profile_picture' => $user->getProfilePicUrl(),
                        'is_verified' => $user->getVerified()
                    ];
                }, $followingFeed->getUsers());
                
                sendResponse(200, [
                    'success' => true,
                    'data' => [
                        'following' => $following,
                        'has_more' => $followingFeed->hasNextPage(),
                        'end_cursor' => $followingFeed->getEndCursor()
                    ]
                ]);
            } catch (InstagramException $e) {
                sendError(404, 'Following not found', $e->getMessage());
            }
        }
    }
    
    // If no route matched
    sendError(404, 'Endpoint not found', 'The requested API endpoint does not exist');
    
} catch (Exception $e) {
    sendError(500, 'Internal Server Error', $e->getMessage());
}

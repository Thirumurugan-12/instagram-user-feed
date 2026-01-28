#!/usr/bin/env python3
"""
Instagram User Feed API - Python Example
Demonstrates how to use the REST API from Python
"""

import requests
import time
from typing import Dict, List, Optional

BASE_URL = "http://localhost:8080"


class InstagramAPI:
    """Simple wrapper for Instagram User Feed REST API"""
    
    def __init__(self, base_url: str = BASE_URL):
        self.base_url = base_url.rstrip('/')
        self.session = requests.Session()
    
    def _get(self, endpoint: str, params: Optional[Dict] = None) -> Dict:
        """Make GET request to API"""
        url = f"{self.base_url}/{endpoint.lstrip('/')}"
        response = self.session.get(url, params=params)
        response.raise_for_status()
        return response.json()
    
    def _post(self, endpoint: str, data: Optional[Dict] = None) -> Dict:
        """Make POST request to API"""
        url = f"{self.base_url}/{endpoint.lstrip('/')}"
        response = self.session.post(url, json=data)
        response.raise_for_status()
        return response.json()
    
    def login(self, username: str, password: str) -> Dict:
        """Login to Instagram"""
        return self._post('/api/login', {
            'username': username,
            'password': password
        })
    
    def get_profile(self, username: str) -> Dict:
        """Get user profile information"""
        return self._get(f'/api/profile/{username}')
    
    def get_medias(self, username: str, cursor: Optional[str] = None) -> Dict:
        """Get user's media posts"""
        params = {'cursor': cursor} if cursor else None
        return self._get(f'/api/profile/{username}/medias', params)
    
    def get_all_medias(self, username: str, max_pages: int = 10) -> List[Dict]:
        """Get all user's medias with pagination"""
        all_medias = []
        cursor = None
        page = 0
        
        while page < max_pages:
            result = self.get_medias(username, cursor)
            medias = result['data']['medias']
            all_medias.extend(medias)
            
            print(f"Fetched page {page + 1}, total medias: {len(all_medias)}")
            
            if not result['data']['has_more']:
                break
            
            cursor = result['data']['end_cursor']
            page += 1
            time.sleep(2)  # Rate limiting
        
        return all_medias
    
    def get_stories(self, user_id: int) -> Dict:
        """Get user's stories"""
        return self._get(f'/api/profile/{user_id}/stories')
    
    def get_highlights(self, user_id: int) -> Dict:
        """Get user's story highlights"""
        return self._get(f'/api/profile/{user_id}/highlights')
    
    def get_media_details(self, media_id: str) -> Dict:
        """Get detailed media information"""
        return self._get(f'/api/media/{media_id}')
    
    def like_media(self, media_id: int) -> Dict:
        """Like a media post"""
        return self._post(f'/api/media/{media_id}/like')
    
    def unlike_media(self, media_id: int) -> Dict:
        """Unlike a media post"""
        return self._post(f'/api/media/{media_id}/unlike')
    
    def comment_media(self, media_id: int, message: str) -> Dict:
        """Comment on a media post"""
        return self._post(f'/api/media/{media_id}/comment', {
            'message': message
        })
    
    def follow_user(self, user_id: int) -> Dict:
        """Follow a user"""
        return self._post(f'/api/user/{user_id}/follow')
    
    def unfollow_user(self, user_id: int) -> Dict:
        """Unfollow a user"""
        return self._post(f'/api/user/{user_id}/unfollow')
    
    def get_followers(self, user_id: int, cursor: Optional[str] = None) -> Dict:
        """Get user's followers"""
        params = {'cursor': cursor} if cursor else None
        return self._get(f'/api/user/{user_id}/followers', params)
    
    def get_following(self, user_id: int, cursor: Optional[str] = None) -> Dict:
        """Get user's following"""
        params = {'cursor': cursor} if cursor else None
        return self._get(f'/api/user/{user_id}/following', params)


def main():
    """Example usage"""
    
    # Initialize API client
    api = InstagramAPI()
    
    # Example 1: Get profile information
    print("=" * 60)
    print("Example 1: Get Profile Information")
    print("=" * 60)
    
    try:
        result = api.get_profile('robertdowneyjr')
        if result['success']:
            profile = result['data']
            print(f"Username: {profile['username']}")
            print(f"Full Name: {profile['full_name']}")
            print(f"Followers: {profile['followers']:,}")
            print(f"Following: {profile['following']}")
            print(f"Posts: {profile['media_count']}")
            print(f"Verified: {profile['is_verified']}")
            print(f"Private: {profile['is_private']}")
    except Exception as e:
        print(f"Error: {e}")
    
    print()
    
    # Example 2: Get recent medias
    print("=" * 60)
    print("Example 2: Get Recent Medias")
    print("=" * 60)
    
    try:
        result = api.get_medias('robertdowneyjr')
        if result['success']:
            medias = result['data']['medias']
            print(f"Found {len(medias)} recent posts")
            
            for i, media in enumerate(medias[:5], 1):  # Show first 5
                print(f"\nPost {i}:")
                print(f"  ID: {media['id']}")
                print(f"  Type: {media['type']}")
                print(f"  Likes: {media['likes']:,}")
                print(f"  Comments: {media['comments']:,}")
                print(f"  Date: {media['date']}")
                print(f"  Caption: {media['caption'][:100]}..." if media['caption'] else "  Caption: None")
    except Exception as e:
        print(f"Error: {e}")
    
    print()
    
    # Example 3: Get all medias with pagination
    print("=" * 60)
    print("Example 3: Get All Medias (with pagination)")
    print("=" * 60)
    
    try:
        # This will fetch up to 10 pages (120 posts)
        all_medias = api.get_all_medias('robertdowneyjr', max_pages=3)
        print(f"\nTotal medias fetched: {len(all_medias)}")
        
        # Calculate statistics
        total_likes = sum(m['likes'] for m in all_medias)
        total_comments = sum(m['comments'] for m in all_medias)
        avg_likes = total_likes / len(all_medias) if all_medias else 0
        avg_comments = total_comments / len(all_medias) if all_medias else 0
        
        print(f"Average likes per post: {avg_likes:,.0f}")
        print(f"Average comments per post: {avg_comments:,.0f}")
    except Exception as e:
        print(f"Error: {e}")


if __name__ == '__main__':
    main()

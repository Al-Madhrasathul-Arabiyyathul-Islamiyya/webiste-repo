<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Support\Str;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')
            ->scopes(['email', 'profile'])
            ->redirect();
    }

    public function callback()
    {
        try {
            // Check if we have the required parameters
            if (!request()->has('code')) {
                return redirect('/admin/login')->with('error', 'Google OAuth callback missing authorization code.');
            }

            $googleUser = Socialite::driver('google')->stateless()->user();
            
            if (!$googleUser || !$googleUser->getEmail()) {
                return redirect('/admin/login')->with('error', 'Unable to retrieve Google user information.');
            }
            
            // Check if user exists in database and is active
            $user = User::where('email', $googleUser->getEmail())
                       ->where('is_active', true)
                       ->first();
            
            if (!$user) {
                // User not found in database or not active - deny access
                return redirect('/admin/login')->with('error', 
                    'Access denied. Your email address is not authorized to access this admin panel. Please contact your system administrator.'
                );
            }
            
            // Download and store the avatar for existing authorized user
            if ($googleUser->getAvatar()) {
                $this->downloadAndStoreAvatarAsMedia($user, $googleUser->getAvatar(), $googleUser->getId());
            }

            // Update existing user with Google info
            $updateData = [
                'google_id' => $googleUser->getId(),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ];
            
            $user->update($updateData);

            Auth::login($user, true); // Remember the user

            return redirect()->intended('/admin');
            
        } catch (\Exception $e) {
            // Log the error
            \Log::error('Google OAuth Error: ' . $e->getMessage());
            
            return redirect('/admin/login')->with('error', 'Google authentication failed. Please try again.');
        }
    }

    /**
     * Download and store Google avatar image using the media system
     */
    private function downloadAndStoreAvatarAsMedia(User $user, $avatarUrl, $googleId)
    {
        try {
            // Get a higher resolution version of the avatar
            $avatarUrl = str_replace('=s96-c', '=s200-c', $avatarUrl);
            
            // Download the image
            $response = Http::timeout(10)->get($avatarUrl);
            
            if (!$response->successful()) {
                return null;
            }

            // Generate unique filename
            $originalName = 'google_avatar_' . $googleId;
            $extension = 'jpg'; // Google avatars are typically JPG
            $fileName = Str::random(40) . '.' . $extension;
            
            // Store the file in the media directory
            $path = 'media/' . $fileName;
            Storage::disk('public')->put($path, $response->body());
            
            // Remove existing avatar media for this user
            $user->clearMediaCollection('avatar');
            
            // Create media record
            $media = Media::create([
                'name' => $originalName,
                'file_name' => $fileName,
                'mime_type' => 'image/jpeg',
                'disk' => 'public',
                'size' => strlen($response->body()),
                'collection_name' => 'avatar',
                'manipulations' => [],
                'custom_properties' => [
                    'source' => 'google_oauth',
                    'google_id' => $googleId,
                ],
                'generated_conversions' => [],
                'responsive_images' => [],
                'order_column' => 1,
            ]);
            
            // Associate media with user
            $user->addMedia($media->id, 'avatar', 0);
            
            return $media;
            
        } catch (\Exception $e) {
            // Log the error but don't fail the authentication
            \Log::warning('Failed to download Google avatar: ' . $e->getMessage());
            return null;
        }
    }
}
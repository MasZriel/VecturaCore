<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use App\Events\UserProfileUpdated;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        
        // Only update these specific fields to avoid 'Column not found' errors
        $user->fill($request->only(['full_name', 'username', 'email']));

        // Handle Image Deletion
        if ($request->boolean('delete_image')) {
            if ($user->image && $user->image !== 'user.png') {
                Storage::disk('public')->delete($user->image);
            }
            $user->image = 'user.png';
        }

        // Handle Image Upload
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            
            // Delete old image if exists and not default
            if ($user->image && $user->image !== 'user.png') {
                Storage::disk('public')->delete($user->image);
            }
            
            // Generate a unique filename
            $filename = uniqid() . '.jpg';
            $path = 'profile-images/' . $filename;
            
            // Use GD to compress the image
            $source = $this->createImageFromSource($image);
            
            if ($source) {
                // Create a temporary file to hold the compressed image
                $tempFile = tempnam(sys_get_temp_dir(), 'profile_');
                
                // Save with 70% quality as JPG (balance between size and quality)
                imagejpeg($source, $tempFile, 70);
                
                // Store the compressed file
                Storage::disk('public')->put($path, file_get_contents($tempFile));
                
                // Clean up GD and temp file
                imagedestroy($source);
                unlink($tempFile);
                
                $user->image = $path;
            } else {
                // Fallback to normal store if GD fails
                $path = $image->store('profile-images', 'public');
                $user->image = $path;
            }
        }

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        // Unset temporary 'role' attribute added by middleware to prevent SQL error
        unset($user->role);

        $user->save();

        broadcast(new UserProfileUpdated($user->id, $user->image))->toOthers();

        return Redirect::route('profile.edit')->with('success', 'Profil Anda berhasil diperbarui!');
    }

    /**
     * Helper to create GD image resource from uploaded file.
     */
    private function createImageFromSource($file)
    {
        $mime = $file->getMimeType();
        $path = $file->getRealPath();

        return match ($mime) {
            'image/jpeg', 'image/jpg' => imagecreatefromjpeg($path),
            'image/png' => imagecreatefrompng($path),
            'image/gif' => imagecreatefromgif($path),
            'image/webp' => imagecreatefromwebp($path),
            default => null,
        };
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}

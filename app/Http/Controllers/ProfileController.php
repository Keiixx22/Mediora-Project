<?php

namespace App\Http\Controllers;

use App\Http\Requests\PatientProfileRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class ProfileController
{
    private const AVATAR_DIR = 'uploads/avatars';

    public function edit(Request $request)
    {
        return view('pages.profile', ['user' => $request->user()]);
    }

    public function update(PatientProfileRequest $request)
    {
        $request->user()->update($request->validated());

        return back()->with('ok', 'Profile updated.');
    }

    public function updateAvatar(Request $request)
    {
        $request->validate([
            'avatar' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.mimes' => 'The picture must be a JPG, PNG or WEBP image.',
            'avatar.max' => 'The picture may not be larger than 2 MB.',
        ]);

        $user = $request->user();
        $file = $request->file('avatar');

        $dir = public_path(self::AVATAR_DIR);
        File::ensureDirectoryExists($dir);

        // Random name: never trust the client's filename, and a new name busts the browser cache.
        $name = Str::random(40).'.'.$file->guessExtension();
        $file->move($dir, $name);

        $this->removeFile($user->avatar);
        $user->update(['avatar' => self::AVATAR_DIR.'/'.$name]);

        return back()->with('ok', 'Profile picture updated.');
    }

    public function deleteAvatar(Request $request)
    {
        $user = $request->user();

        $this->removeFile($user->avatar);
        $user->update(['avatar' => null]);

        return back()->with('ok', 'Profile picture removed.');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $request->user()->update(['password' => $data['password']]); // "hashed" cast

        return back()->with('ok', 'Password changed.');
    }

    /** Only ever deletes files inside the avatar folder. */
    private function removeFile(?string $path): void
    {
        if ($path && str_starts_with($path, self::AVATAR_DIR.'/') && ! str_contains($path, '..')) {
            File::delete(public_path($path));
        }
    }
}

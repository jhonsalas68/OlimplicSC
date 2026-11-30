<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Traits\FileStorageHelper;

class ProfileController extends Controller
{
    use FileStorageHelper;
    /**
     * Show the profile edit form.
     */
    public function edit()
    {
        $user = Auth::user();
        return view('profile.edit', compact('user'));
    }

    /**
     * Update the user's profile using Cloudflare R2 storage.
     */
    public function update(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'avatar' => 'nullable|image|max:5120',
        ]);

        $user = auth()->user();
        $user->name = $request->name;

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                $this->deleteFile($user->avatar);
            }
            $user->avatar = $this->uploadOptimizedImage($request->file('avatar'), 'avatars', 'avatar', 1200, 85);
        }

        $user->save();

        return back()->with('status', '¡Imagen guardada para siempre!');
    }
}

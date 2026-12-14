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

        return back()->with('success', 'Perfil actualizado correctamente.');
    }

    /**
     * Allow any authenticated user (including SuperAdmin) to securely rotate their own password.
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'La contraseña actual no es correcta.',
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
            'remember_token' => null,
        ])->save();

        $currentSessionId = $request->session()->getId();
        if (config('session.driver') === 'database') {
            \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSessionId)
                ->delete();
        }

        $request->session()->regenerate();

        \App\Services\ActivityLogger::log('cambio_contrasena', 'El usuario actualizó su propia contraseña.');

        return back()->with('success', 'Contraseña actualizada correctamente.');
    }
}

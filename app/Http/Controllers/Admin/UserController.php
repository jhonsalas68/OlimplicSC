<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Storage;
use App\Traits\FileStorageHelper;

class UserController extends Controller
{
    use FileStorageHelper;
    public function index(Request $request)
    {
        if (!$request->has('role_id') && !$request->has('search')) {
            $roles = Role::whereNotIn('name', ['Student'])->withCount('users')->get();
            return view('admin.users.roles', compact('roles'));
        }

        $query = User::query();

        if ($request->filled('role_id')) {
            $query->whereHas('roles', function($q) use ($request) {
                $q->where('id', $request->role_id);
            });
            $selectedRole = Role::find($request->role_id);
        } else {
            $selectedRole = null;
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $op = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($search, $op) {
                $q->where('name', $op, '%' . $search . '%')
                  ->orWhere('username', $op, '%' . $search . '%')
                  ->orWhere('email', $op, '%' . $search . '%')
                  ->orWhere('ci', $op, '%' . $search . '%');
            });
        }

        $users = $query->with('roles')->latest()->paginate(10);
        return view('admin.users.index', compact('users', 'selectedRole'));
    }

    public function create()
    {
        $roles = Role::whereNotIn('name', ['SuperAdmin', 'Student'])->get();
        $categories = Category::orderBy('edad_min')->get();
        return view('admin.users.create', compact('roles', 'categories'));
    }

    public function store(Request $request)
    {
        $cleanCategoryIds = $request->input('role') === 'Coach'
            ? array_values(array_filter((array) $request->input('category_ids', []), fn ($v) => $v !== null && $v !== ''))
            : [];
        $request->merge(['category_ids' => $cleanCategoryIds]);

        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'apellido_paterno'=> 'required|string|max:255',
            'apellido_materno'=> 'nullable|string|max:255',
            'ci'              => 'required|string|max:20|unique:users,ci',
            'email'           => 'required|email|unique:users,email',
            'is_active'       => 'boolean',
            'role'            => 'required|string|exists:roles,name|not_in:SuperAdmin,Student',
            'category_ids'    => 'nullable|array',
            'category_ids.*'  => 'exists:categories,id',
            'avatar'          => 'nullable|image|max:5120',
            'telefono'        => 'nullable|string|max:20',
            'foto_carnet'     => 'nullable|image|max:5120',
        ]);

        $initials = collect([$validated['name'], $validated['apellido_paterno'], $validated['apellido_materno']])
            ->filter()
            ->map(fn($part) => strtoupper(substr($part, 0, 1)))
            ->implode('');

        $username = $initials;
        if (User::where('username', $username)->exists()) {
            $counter = 1;
            while (User::where('username', $username)->exists()) {
                // Si las iniciales ya existen, añadimos 01, 02, etc.
                $username = $initials . str_pad($counter++, 2, '0', STR_PAD_LEFT);
            }
        }

        $avatarUrl = null;
        if ($request->hasFile('avatar')) {
            $avatarUrl = $this->uploadOptimizedImage($request->file('avatar'), 'avatars', 'avatar', 1200, 85);
        }

        $fotoCarnetUrl = null;
        if ($request->hasFile('foto_carnet')) {
            $fotoCarnetUrl = $this->uploadOptimizedImage($request->file('foto_carnet'), 'user_cis', 'carnet', 1600, 88);
        }

        $user = User::create([
            'name'             => $validated['name'],
            'apellido_paterno' => $validated['apellido_paterno'],
            'apellido_materno' => $validated['apellido_materno'],
            'username'         => $username,
            'email'            => $validated['email'],
            'ci'               => $validated['ci'],
            'password'         => Hash::make($validated['ci']),
            'is_active'        => $request->boolean('is_active', true),
            'category_id'      => $validated['category_ids'][0] ?? null,
            'avatar'           => $avatarUrl,
            'telefono'         => $validated['telefono'] ?? null,
            'foto_carnet'      => $fotoCarnetUrl,
        ]);

        $user->syncRoles([$validated['role']]);
        
        // Sincronizar las categorías si es coach
        if ($request->filled('category_ids') && $request->role === 'Coach') {
            $user->categories()->sync($validated['category_ids']);
        }

        \App\Services\ActivityLogger::log(
            'creacion_usuario', 
            "Nuevo usuario creado: {$user->name} con el rol {$validated['role']}.",
            $user,
            ['rol' => $validated['role'], 'username' => $username]
        );

        return redirect()->route('users.index')->with('success', "Usuario creado. Username: $username | Clave inicial: " . $validated['ci']);
    }

    public function edit(User $user)
    {
        if ($user->hasRole('SuperAdmin')) {
            return back()->with('error', 'La cuenta de SuperAdmin es intocable y no puede ser editada.');
        }
        if ($user->hasRole('Admin') && !auth()->user()->hasRole('SuperAdmin') && $user->id !== auth()->id()) {
            return back()->with('error', 'Solo un SuperAdmin puede editar otras cuentas de Administrador.');
        }

        $user->load(['roles', 'categories']); // Aseguramos carga de relaciones
        $roles = Role::whereNotIn('name', ['SuperAdmin', 'Student'])->get();
        $categories = Category::orderBy('edad_min')->get();
        return view('admin.users.edit', compact('user', 'roles', 'categories'));
    }

    public function update(Request $request, User $user)
    {
        if ($user->hasRole('SuperAdmin')) {
            return back()->with('error', 'La cuenta de SuperAdmin es intocable y no puede ser editada.');
        }
        if ($user->hasRole('Admin') && !auth()->user()->hasRole('SuperAdmin') && $user->id !== auth()->id()) {
            return back()->with('error', 'Solo un SuperAdmin puede modificar otras cuentas de Administrador.');
        }

        $cleanCategoryIds = $request->input('role') === 'Coach'
            ? array_values(array_filter((array) $request->input('category_ids', []), fn ($v) => $v !== null && $v !== ''))
            : [];
        $request->merge(['category_ids' => $cleanCategoryIds]);

        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'apellido_paterno' => 'required|string|max:255',
            'apellido_materno' => 'nullable|string|max:255',
            'email'            => 'required|email|unique:users,email,' . $user->id,
            'ci'               => 'required|string|max:20|unique:users,ci,' . $user->id,
            'password'         => 'nullable|string|min:6|confirmed',
            'role'             => 'required|string|exists:roles,name|not_in:SuperAdmin,Student',
            'category_ids'     => 'nullable|array',
            'category_ids.*'   => 'exists:categories,id',
            'avatar'           => 'nullable|image|max:5120',
            'telefono'         => 'nullable|string|max:20',
            'foto_carnet'      => 'nullable|image|max:5120',
        ]);

        $wasActive = (bool) $user->is_active;
        $newIsActive = $request->has('is_active');
        $roleChanged = !$user->hasRole($validated['role']);
        $passwordChanged = $request->filled('password');

        $userData = [
            'name'             => $validated['name'],
            'apellido_paterno' => $validated['apellido_paterno'],
            'apellido_materno' => $validated['apellido_materno'],
            'email'            => $validated['email'],
            'ci'               => $validated['ci'],
            'is_active'        => $newIsActive,
            'category_id'      => $validated['category_ids'][0] ?? null,
            'telefono'         => $validated['telefono'] ?? null,
        ];
        
        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                $this->deleteFile($user->avatar);
            }
            $userData['avatar'] = $this->uploadOptimizedImage($request->file('avatar'), 'avatars', 'avatar', 1200, 85);
        }

        if ($request->hasFile('foto_carnet')) {
            if ($user->foto_carnet) {
                $this->deleteFile($user->foto_carnet);
            }
            $userData['foto_carnet'] = $this->uploadOptimizedImage($request->file('foto_carnet'), 'user_cis', 'carnet', 1600, 88);
        }

        if ($passwordChanged) {
            $userData['password'] = Hash::make($validated['password']);
        }

        $user->update($userData);
        $user->syncRoles([$validated['role']]);

        // Revocar sesiones activas y remember_token si se desactiva, cambia contraseña o cambia rol
        if (($wasActive && !$newIsActive) || $passwordChanged || $roleChanged) {
            $user->forceFill(['remember_token' => null])->save();
            if (config('session.driver') === 'database') {
                \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->id)
                    ->delete();
            }
        }
        
        // Sincronizar o limpiar las categorías según el rol
        if ($validated['role'] === 'Coach') {
            $user->categories()->sync($validated['category_ids'] ?? []);
        } else {
            $user->categories()->detach();
        }

        \App\Services\ActivityLogger::log(
            'edicion_usuario', 
            "Usuario actualizado: {$user->name}. Rol asignado: {$validated['role']}.",
            $user,
            ['rol' => $validated['role']]
        );

        return redirect()->route('users.index')->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(User $user)
    {
        if ($user->hasRole('SuperAdmin')) {
            return back()->with('error', 'La cuenta de SuperAdmin es intocable y no puede ser eliminada.');
        }
        if ($user->hasRole('Admin') && !auth()->user()->hasRole('SuperAdmin')) {
            return back()->with('error', 'Solo un SuperAdmin puede eliminar cuentas de Administrador.');
        }
        if ($user->id === auth()->id()) {
            return back()->with('error', 'No puedes eliminarte a ti mismo.');
        }
        if ($user->avatar) {
            $this->deleteFile($user->avatar);
        }
        if ($user->foto_carnet) {
            $this->deleteFile($user->foto_carnet);
        }
        
        \App\Services\ActivityLogger::log(
            'eliminacion_usuario', 
            "Usuario eliminado del sistema: {$user->name} ({$user->username}).",
            null,
            ['nombre' => $user->name, 'username' => $user->username]
        );

        $user->delete();
        return redirect()->route('users.index')->with('success', 'Usuario eliminado.');
    }

    public function resetPasswordToCi(User $user)
    {
        if ($user->hasRole('SuperAdmin')) {
            return back()->with('error', 'La cuenta de SuperAdmin no puede restablecerse desde este panel.');
        }
        if ($user->hasRole('Admin') && !auth()->user()->hasRole('SuperAdmin')) {
            return back()->with('error', 'Solo un SuperAdmin puede restablecer la contraseña de otro Administrador.');
        }
        if (empty(trim((string) $user->ci))) {
            return back()->with('error', 'Este usuario no tiene un número de C.I. registrado.');
        }

        $user->forceFill([
            'password' => Hash::make($user->ci),
            'remember_token' => null,
        ])->save();

        if (config('session.driver') === 'database') {
            \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->delete();
        }

        \App\Services\ActivityLogger::log(
            'restablecimiento_contrasena',
            "Contraseña restablecida al C.I. para el usuario {$user->name} ({$user->username}).",
            $user
        );

        return back()->with('success', "Contraseña de {$user->name} restablecida a su C.I. correctamente.");
    }
}

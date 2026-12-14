<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Training;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use App\Notifications\TrainingUploaded;
use App\Traits\FileStorageHelper;
use Illuminate\Support\Facades\Notification;

class TrainingController extends Controller
{
    use FileStorageHelper;
    public function index(Request $request)
    {

        $query = Training::with(['category', 'coach']);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $trainings = $query->latest()->paginate(10);
        $categories = Category::all();
        
        return view('admin.trainings.index', compact('trainings', 'categories'));
    }

    public function create()
    {
        $categories = Category::all();
        return view('admin.trainings.create', compact('categories'));
    }

    private function authorizeCategoryAccess(int $categoryId): void
    {
        $user = auth()->user();
        if ($user->hasAnyRole(['Admin', 'SuperAdmin'])) {
            return;
        }
        if (!$user->hasRole('Coach') || !$user->categories()->where('categories.id', $categoryId)->exists()) {
            abort(403, 'No tienes permiso para gestionar planificaciones en esta categoría.');
        }
    }

    private function authorizeTrainingOwner(Training $training): void
    {
        $user = auth()->user();
        if ($user->hasAnyRole(['Admin', 'SuperAdmin'])) {
            return;
        }
        if (!$user->hasRole('Coach') || (int) $training->coach_id !== (int) $user->id) {
            abort(403, 'No tienes permiso para modificar o eliminar esta planificación.');
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'fecha' => 'required|date',
            'pdf' => 'nullable|file|mimes:pdf|max:5120',
        ]);

        $this->authorizeCategoryAccess((int) $validated['category_id']);

        $data = [
            'category_id' => $validated['category_id'],
            'fecha' => $validated['fecha'],
            'coach_id' => auth()->id(),
        ];

        if ($request->hasFile('pdf')) {
            $path = Storage::disk('r2')->putFile('trainings', $request->file('pdf'));
            $data['file_path_pdf'] = Storage::disk('r2')->url($path);
        }

        try {
            $training = Training::create($data);

            // Notificar solo a Admin/SuperAdmin activos y Coaches activos asignados a esta categoría (sin incluir al autor)
            $categoryId = (int) $validated['category_id'];
            $uploaderId = (int) auth()->id();

            $admins = User::role(['Admin', 'SuperAdmin'])
                ->where('is_active', true)
                ->where('id', '!=', $uploaderId)
                ->get();

            $coaches = User::role('Coach')
                ->where('is_active', true)
                ->where('id', '!=', $uploaderId)
                ->where(function ($q) use ($categoryId) {
                    $q->whereHas('categories', fn ($sub) => $sub->where('categories.id', $categoryId))
                      ->orWhere('category_id', $categoryId);
                })
                ->get();

            $usersToNotify = $admins->merge($coaches)->unique('id');
            $coachName = auth()->user()->name;
            $categoryName = Category::find($categoryId)->nombre ?? '—';

            if ($usersToNotify->isNotEmpty()) {
                Notification::send($usersToNotify, new TrainingUploaded($training, $coachName, $categoryName));
            }

            \App\Services\ActivityLogger::log(
                'subida_planificacion', 
                "Nueva planificación subida para la categoría {$categoryName}.",
                $training
            );

            $route = auth()->user()->hasRole('Coach') ? 'coach.planificaciones' : 'trainings.index';
            return redirect()->route($route)->with('success', 'Planificación registrada correctamente.');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error en TrainingController@store: ' . $e->getMessage());
            return redirect()->back()->withInput()->with('error', 'No se pudo registrar la planificación. Intenta nuevamente.');
        }
    }

    public function edit(Training $training)
    {
        $this->authorizeTrainingOwner($training);
        $categories = Category::all();
        return view('admin.trainings.edit', compact('training', 'categories'));
    }

    public function update(Request $request, Training $training)
    {
        $this->authorizeTrainingOwner($training);

        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'fecha' => 'required|date',
            'pdf' => 'nullable|file|mimes:pdf|max:5120',
        ]);

        $this->authorizeCategoryAccess((int) $validated['category_id']);

        $data = [
            'category_id' => $validated['category_id'],
            'fecha' => $validated['fecha'],
        ];

        if ($request->hasFile('pdf')) {
            if ($training->file_path_pdf) {
                $this->deleteFile($training->file_path_pdf);
            }
            
            $path = Storage::disk('r2')->putFile('trainings', $request->file('pdf'));
            $data['file_path_pdf'] = Storage::disk('r2')->url($path);
        }

        $training->update($data);

        $categoryName = $training->category->nombre ?? '—';
        \App\Services\ActivityLogger::log(
            'edicion_planificacion', 
            "Planificación actualizada para la categoría {$categoryName} (Fecha: {$training->fecha}).",
            $training
        );

        $route = auth()->user()->hasRole('Coach') ? 'coach.planificaciones' : 'trainings.index';
        return redirect()->route($route)->with('success', 'Planificación actualizada correctamente.');
    }

    public function destroy(Training $training)
    {
        $this->authorizeTrainingOwner($training);

        if ($training->file_path_pdf) {
            $this->deleteFile($training->file_path_pdf);
        }
        
        $categoryName = $training->category->nombre ?? '—';
        \App\Services\ActivityLogger::log(
            'eliminacion_planificacion', 
            "Planificación eliminada de la categoría {$categoryName} (Fecha: {$training->fecha}).",
            null,
            ['categoria' => $categoryName, 'fecha' => $training->fecha]
        );

        $training->delete();

        $route = auth()->user()->hasRole('Coach') ? 'coach.planificaciones' : 'trainings.index';
        return redirect()->route($route)->with('success', 'Planificación eliminada.');
    }
}

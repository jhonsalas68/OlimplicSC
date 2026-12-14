<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Athlete;
use App\Models\Payment;
use App\Services\ActivityLogger;
use App\Traits\FileStorageHelper;

class TrashController extends Controller
{
    use FileStorageHelper;

    public function index()
    {
        $athletes = Athlete::onlyTrashed()
            ->with('category')
            ->latest('deleted_at')
            ->get();

        $payments = Payment::onlyTrashed()
            ->with([
                'athlete' => fn($q) => $q->withTrashed(),
                'cobrador',
            ])
            ->latest('deleted_at')
            ->get();

        return view('admin.superadmin.papelera', compact('athletes', 'payments'));
    }

    public function restoreAthlete(int $id)
    {
        $athlete = Athlete::onlyTrashed()->findOrFail($id);
        $athlete->restore();

        ActivityLogger::log(
            'restauracion_atleta',
            "Atleta restaurado desde la papelera: {$athlete->nombre} {$athlete->apellido_paterno} (CI: {$athlete->ci}).",
            $athlete
        );

        return back()->with('success', "Atleta {$athlete->nombre} {$athlete->apellido_paterno} restaurado correctamente.");
    }

    public function forceDeleteAthlete(int $id)
    {
        $athlete = Athlete::onlyTrashed()->findOrFail($id);

        foreach (['foto', 'foto_formulario', 'ci_anverso', 'ci_reverso', 'carnet_atleta_anverso', 'carnet_atleta_reverso'] as $field) {
            if ($athlete->$field) {
                $this->deleteFile($athlete->$field);
            }
        }

        $nombre = trim("{$athlete->nombre} {$athlete->apellido_paterno}");
        $ci = $athlete->ci;
        $athlete->forceDelete();

        ActivityLogger::log(
            'eliminacion_definitiva_atleta',
            "Atleta eliminado definitivamente de la papelera: {$nombre} (CI: {$ci}).",
            null,
            ['nombre' => $nombre, 'ci' => $ci]
        );

        return back()->with('success', "Atleta {$nombre} eliminado definitivamente.");
    }

    public function restorePayment(int $id)
    {
        $payment = Payment::onlyTrashed()->findOrFail($id);

        if ($payment->payment_group_id) {
            Payment::onlyTrashed()->where('payment_group_id', $payment->payment_group_id)->restore();
        } else {
            $payment->restore();
        }

        ActivityLogger::log(
            'restauracion_pago',
            "Pago restaurado desde la papelera (ID #{$payment->id}, Bs. " . number_format($payment->monto, 2) . ").",
            $payment
        );

        return back()->with('success', 'Pago restaurado correctamente.');
    }

    public function forceDeletePayment(int $id)
    {
        $payment = Payment::onlyTrashed()->findOrFail($id);
        $meta = ['payment_id' => $payment->id, 'monto' => $payment->monto, 'group_id' => $payment->payment_group_id];

        if ($payment->payment_group_id) {
            Payment::onlyTrashed()->where('payment_group_id', $payment->payment_group_id)->forceDelete();
        } else {
            $payment->forceDelete();
        }

        ActivityLogger::log(
            'eliminacion_definitiva_pago',
            "Pago eliminado definitivamente de la papelera (ID #{$meta['payment_id']}, Bs. " . number_format($meta['monto'], 2) . ").",
            null,
            $meta
        );

        return back()->with('success', 'Pago eliminado definitivamente.');
    }
}

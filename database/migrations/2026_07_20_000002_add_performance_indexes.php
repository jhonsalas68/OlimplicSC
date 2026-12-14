<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->index(['estado_pago', 'created_at'], 'payments_estado_created_idx');
            $table->index('mes_correspondiente', 'payments_mes_idx');
            $table->index('payment_group_id', 'payments_group_idx');
        });

        Schema::table('athletes', function (Blueprint $table) {
            $table->index('fecha_vencimiento_habilitacion', 'athletes_vencimiento_idx');
            $table->index('deleted_at', 'athletes_deleted_at_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index('created_at', 'activity_logs_created_at_idx');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_estado_created_idx');
            $table->dropIndex('payments_mes_idx');
            $table->dropIndex('payments_group_idx');
        });

        Schema::table('athletes', function (Blueprint $table) {
            $table->dropIndex('athletes_vencimiento_idx');
            $table->dropIndex('athletes_deleted_at_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('activity_logs_created_at_idx');
        });
    }
};

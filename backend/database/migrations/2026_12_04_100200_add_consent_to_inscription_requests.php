<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Constancia de aceptación del Reglamento de Investigación (Res. 617/2024)
 * y de la autorización de tratamiento de datos personales (Ley 1581 de 2012).
 * Nulas en las solicitudes de prueba, que no pasaron por el formulario.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inscription_requests', function (Blueprint $table) {
            $table->timestampTz('terms_accepted_at')->nullable()->after('observations');
            $table->timestampTz('data_policy_accepted_at')->nullable()->after('terms_accepted_at');
            $table->string('submitted_ip', 45)->nullable()->after('data_policy_accepted_at');
        });
    }

    public function down(): void
    {
        Schema::table('inscription_requests', function (Blueprint $table) {
            $table->dropColumn(['terms_accepted_at', 'data_policy_accepted_at', 'submitted_ip']);
        });
    }
};

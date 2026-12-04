<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Solicitudes de opción de grado (preinscripciones) y sus detalles.
 *
 * Cada solicitud guarda una copia de los datos del estudiante en el momento de radicar:
 * es un registro histórico y no debe cambiar si luego cambia el perfil académico.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inscription_requests', function (Blueprint $table) {
            $table->string('id', 20)->primary();               // SOL-2026-0158
            $table->string('radicado', 20)->unique();          // OG-2026-0158
            $table->string('student_id', 20)->nullable()->index();

            // Copia del perfil del estudiante al radicar
            $table->string('student_name');
            $table->string('student_code', 20)->index();
            $table->string('document_number', 30);
            $table->string('student_email');
            $table->string('program');
            $table->string('faculty_code', 10)->index();
            $table->string('faculty');
            $table->string('study_mode', 30);
            $table->string('level', 20);
            $table->decimal('gpa', 3, 2);
            $table->unsignedSmallInteger('academic_progress');
            $table->decimal('research_grade', 3, 2)->nullable();

            // Modalidad y datos de la base de seguimiento
            $table->string('modality_id', 20)->index();
            $table->string('period', 10)->index();
            $table->string('course')->nullable();              // Procesos Investigativos / Trabajo de Grado I…
            $table->string('nrc', 20)->nullable();
            $table->string('academic_endorsement', 20)->default('pendiente');  // pendiente | aprobado | no_aprobado
            $table->string('financial_endorsement', 20)->default('pendiente');
            $table->string('advisor_id', 20)->nullable();

            $table->string('status', 20)->default('pendiente')->index();
            $table->text('observations')->nullable();
            $table->timestampTz('submitted_at');
            $table->timestampsTz();

            $table->foreign('student_id')->references('id')->on('students')->nullOnDelete();
            $table->foreign('modality_id')->references('id')->on('modalities')->restrictOnDelete();
            $table->foreign('advisor_id')->references('id')->on('advisors')->nullOnDelete();
        });

        // Valores permitidos, garantizados por la propia base de datos.
        DB::statement("ALTER TABLE inscription_requests ADD CONSTRAINT inscription_requests_status_check
            CHECK (status IN ('pendiente','en_revision','devuelta','aprobada','rechazada'))");
        DB::statement("ALTER TABLE inscription_requests ADD CONSTRAINT inscription_requests_endorsements_check
            CHECK (academic_endorsement IN ('pendiente','aprobado','no_aprobado')
               AND financial_endorsement IN ('pendiente','aprobado','no_aprobado'))");

        // Res. 617/2024, art. 25 parágrafo 1: una sola opción de grado activa por estudiante.
        DB::statement("CREATE UNIQUE INDEX inscription_requests_one_active_per_student
            ON inscription_requests (student_code)
            WHERE status IN ('pendiente','en_revision','aprobada')");

        // Consecutivo del radicado. El seeder lo ajusta al último número cargado.
        // OWNED BY: se elimina junto con la tabla (migrate:fresh no borra secuencias sueltas).
        DB::statement('DROP SEQUENCE IF EXISTS inscription_request_number_seq');
        DB::statement('CREATE SEQUENCE inscription_request_number_seq START 1 OWNED BY inscription_requests.id');

        Schema::create('inscription_request_fields', function (Blueprint $table) {
            $table->id();
            $table->string('inscription_request_id', 20);
            $table->string('key', 60);
            $table->string('label');
            $table->text('value');
            $table->unsignedSmallInteger('position')->default(0);
            $table->foreign('inscription_request_id')->references('id')->on('inscription_requests')->cascadeOnDelete();
            $table->unique(['inscription_request_id', 'key']);
        });

        Schema::create('inscription_request_documents', function (Blueprint $table) {
            $table->id();
            $table->string('inscription_request_id', 20)->index();
            $table->string('key', 60);
            $table->string('label');
            $table->string('file_name');
            $table->string('path')->nullable();                // ruta en el disco privado; null en datos de prueba
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size');
            $table->string('status', 20)->default('pendiente'); // pendiente | validado | rechazado
            $table->timestampsTz();
            $table->foreign('inscription_request_id')->references('id')->on('inscription_requests')->cascadeOnDelete();
        });

        Schema::create('inscription_request_requirements', function (Blueprint $table) {
            $table->id();
            $table->string('inscription_request_id', 20);
            $table->string('requirement_id', 40);
            $table->string('name');                            // copia al radicar
            $table->string('expected');
            $table->string('status', 20);                      // cumple | pendiente | no_cumple
            $table->unsignedSmallInteger('position')->default(0);
            $table->foreign('inscription_request_id')->references('id')->on('inscription_requests')->cascadeOnDelete();
            $table->foreign('requirement_id')->references('id')->on('requirements')->restrictOnDelete();
            $table->unique(['inscription_request_id', 'requirement_id']);
        });

        Schema::create('inscription_request_history', function (Blueprint $table) {
            $table->id();
            $table->string('inscription_request_id', 20)->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('performed_by');                    // nombre visible ("by" en el frontend)
            $table->text('comment')->nullable();
            $table->timestampTz('created_at');
            $table->foreign('inscription_request_id')->references('id')->on('inscription_requests')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscription_request_history');
        Schema::dropIfExists('inscription_request_requirements');
        Schema::dropIfExists('inscription_request_documents');
        Schema::dropIfExists('inscription_request_fields');
        DB::statement('DROP SEQUENCE IF EXISTS inscription_request_number_seq');
        Schema::dropIfExists('inscription_requests');
    }
};

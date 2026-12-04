<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catálogos: estudiantes (perfil académico), docentes asesores, requisitos y modalidades.
 * Las claves primarias son los mismos ids de texto que usa el frontend (EST-001, DOC-01, REQ-…, MOD-…).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->string('id', 20)->primary();               // EST-001
            $table->string('code', 20)->unique();              // código institucional
            $table->string('document_type', 5);
            $table->string('document_number', 30);
            $table->string('full_name');
            $table->string('email')->unique();
            $table->string('phone', 30)->nullable();
            $table->string('faculty_code', 10)->index();
            $table->string('faculty');
            $table->string('program');
            $table->string('level', 20);                       // pregrado | posgrado
            $table->string('study_mode', 30);
            $table->unsignedSmallInteger('semester')->nullable();
            $table->decimal('gpa', 3, 2);                      // promedio acumulado (0,00 – 5,00)
            $table->unsignedSmallInteger('academic_progress'); // % de avance del plan de estudios
            $table->string('research_course')->nullable();
            $table->string('research_course_status', 20);      // cursando | aprobado | pendiente
            $table->unsignedSmallInteger('seedbed_periods')->default(0);
            $table->string('academic_period', 10);             // 202620
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('student_id', 20)->nullable()->unique()->after('role');
            $table->foreign('student_id')->references('id')->on('students')->nullOnDelete();
        });

        Schema::create('advisors', function (Blueprint $table) {
            $table->string('id', 20)->primary();               // DOC-01
            $table->string('name');
            $table->string('faculty_code', 10)->index();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('requirements', function (Blueprint $table) {
            $table->string('id', 40)->primary();               // REQ-AVANCE-60
            $table->string('name');
            $table->text('description');
            $table->string('source');
            $table->string('type', 10);                        // auto | manual
            $table->boolean('mandatory')->default(true);
            $table->string('unit', 10)->nullable();
            $table->string('expected');
            $table->jsonb('rule')->nullable();                 // { field, op, value } solo si type = auto
            $table->timestamps();
        });

        Schema::create('modalities', function (Blueprint $table) {
            $table->string('id', 20)->primary();               // MOD-PP
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->string('short_name');
            $table->text('description');
            $table->string('icon', 40);
            $table->string('duration');
            $table->string('members');
            $table->string('legal_basis');
            $table->jsonb('levels');                           // ["pregrado","posgrado"]
            $table->jsonb('exclude_faculties');                // ["FE"]
            $table->unsignedSmallInteger('slots')->nullable(); // null = sin límite de cupos
            $table->unsignedSmallInteger('slots_taken')->default(0);
            $table->jsonb('fields');                           // campos dinámicos del paso 3
            $table->jsonb('documents');                        // soportes del paso 3
            $table->jsonb('final_requirements');               // requisitos de finalización
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);   // orden en el paso 1
            $table->timestamps();
        });

        Schema::create('modality_requirement', function (Blueprint $table) {
            $table->string('modality_id', 20);
            $table->string('requirement_id', 40);
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['modality_id', 'requirement_id']);
            $table->foreign('modality_id')->references('id')->on('modalities')->cascadeOnDelete();
            $table->foreign('requirement_id')->references('id')->on('requirements')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('modality_requirement');
        Schema::dropIfExists('modalities');
        Schema::dropIfExists('requirements');
        Schema::dropIfExists('advisors');
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropColumn('student_id');
        });
        Schema::dropIfExists('students');
    }
};

<?php

namespace Database\Seeders;

use App\Models\Advisor;
use App\Models\Modality;
use App\Models\Requirement;
use App\Models\Student;
use Database\Seeders\Concerns\ReadsSeedData;
use Illuminate\Database\Seeder;

/** Catálogos: requisitos, modalidades, docentes asesores y perfiles de estudiantes. */
class CatalogSeeder extends Seeder
{
    use ReadsSeedData;

    public function run(): void
    {
        foreach ($this->seedData('requisitos') as $r) {
            Requirement::updateOrCreate(['id' => $r['id']], [
                'name' => $r['name'],
                'description' => $r['description'],
                'source' => $r['source'],
                'type' => $r['type'],
                'mandatory' => $r['mandatory'],
                'unit' => $r['unit'] ?? null,
                'expected' => $r['expected'],
                'rule' => $r['rule'] ?? null,
            ]);
        }

        foreach ($this->seedData('modalidades') as $order => $m) {
            $modality = Modality::updateOrCreate(['id' => $m['id']], [
                'code' => $m['code'],
                'name' => $m['name'],
                'short_name' => $m['shortName'],
                'description' => $m['description'],
                'icon' => $m['icon'],
                'duration' => $m['duration'],
                'members' => $m['members'],
                'legal_basis' => $m['legalBasis'],
                'levels' => $m['levels'] ?? [],
                'exclude_faculties' => $m['excludeFaculties'] ?? [],
                'slots' => $m['slots'],
                'slots_taken' => $m['slotsTaken'] ?? 0,
                'fields' => $m['fields'],
                'documents' => $m['documents'],
                'final_requirements' => $m['finalRequirements'] ?? [],
                'sort_order' => $order,
            ]);

            $modality->requirements()->sync(
                collect($m['requirementIds'])->mapWithKeys(fn ($id, $i) => [$id => ['position' => $i]])->all()
            );
        }

        foreach ($this->seedData('docentes') as $d) {
            Advisor::updateOrCreate(['id' => $d['id']], [
                'name' => $d['name'],
                'faculty_code' => $d['facultyCode'],
            ]);
        }

        foreach ($this->seedData('estudiantes') as $s) {
            Student::updateOrCreate(['id' => $s['id']], [
                'code' => $s['code'],
                'document_type' => $s['documentType'],
                'document_number' => $s['documentNumber'],
                'full_name' => $s['fullName'],
                'email' => $s['email'],
                'phone' => $s['phone'] ?? null,
                'faculty_code' => $s['facultyCode'],
                'faculty' => $s['faculty'],
                'program' => $s['program'],
                'level' => $s['level'],
                'study_mode' => $s['studyMode'],
                'semester' => $s['semester'] ?? null,
                'gpa' => $s['gpa'],
                'academic_progress' => $s['academicProgress'],
                'research_course' => $s['researchCourse'] ?? null,
                'research_course_status' => $s['researchCourseStatus'],
                'seedbed_periods' => $s['seedbedPeriods'] ?? 0,
                'academic_period' => $s['academicPeriod'],
            ]);
        }
    }
}

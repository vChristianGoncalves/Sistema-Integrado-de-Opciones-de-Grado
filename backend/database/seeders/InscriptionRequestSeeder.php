<?php

namespace Database\Seeders;

use App\Models\Advisor;
use App\Models\InscriptionRequest;
use App\Models\Student;
use Database\Seeders\Concerns\ReadsSeedData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Solicitudes de ejemplo para la bandeja de la coordinación. */
class InscriptionRequestSeeder extends Seeder
{
    use ReadsSeedData;

    public function run(): void
    {
        $advisors = Advisor::pluck('id', 'name');
        $students = Student::pluck('id', 'code');

        foreach ($this->seedData('solicitudes') as $r) {
            DB::transaction(function () use ($r, $advisors, $students) {
                InscriptionRequest::whereKey($r['id'])->delete();

                $request = InscriptionRequest::create([
                    'id' => $r['id'],
                    'radicado' => $r['radicado'],
                    'student_id' => $students[$r['studentCode']] ?? null,
                    'student_name' => $r['studentName'],
                    'student_code' => $r['studentCode'],
                    'document_number' => $r['documentNumber'],
                    'student_email' => $r['studentEmail'],
                    'program' => $r['program'],
                    'faculty_code' => $r['facultyCode'],
                    'faculty' => $r['faculty'],
                    'study_mode' => $r['studyMode'],
                    'level' => $r['level'],
                    'gpa' => $r['gpa'],
                    'academic_progress' => $r['academicProgress'],
                    'research_grade' => $r['researchGrade'],
                    'modality_id' => $r['modalityId'],
                    'period' => $r['period'],
                    'course' => $r['course'],
                    'nrc' => $r['nrc'] !== null ? (string) $r['nrc'] : null,
                    'academic_endorsement' => $r['academicEndorsement'],
                    'financial_endorsement' => $r['financialEndorsement'],
                    'advisor_id' => $r['advisor'] ? ($advisors[$r['advisor']] ?? null) : null,
                    'status' => $r['status'],
                    'observations' => $r['observations'] ?? '',
                    'submitted_at' => Carbon::parse($r['submittedAt']),
                    'created_at' => Carbon::parse($r['submittedAt']),
                    'updated_at' => Carbon::parse($r['updatedAt']),
                ]);

                foreach ($r['details'] as $i => $d) {
                    $request->details()->create([...$d, 'position' => $i]);
                }

                foreach ($r['documents'] as $d) {
                    $request->documents()->create([
                        'key' => $d['key'],
                        'label' => $d['label'],
                        'file_name' => $d['fileName'],
                        'size' => $d['size'],
                        'status' => $d['status'],
                    ]);
                }

                foreach ($r['requirements'] as $i => $req) {
                    $request->requirementResults()->create([
                        'requirement_id' => $req['id'],
                        'name' => $req['name'],
                        'expected' => $req['expected'],
                        'status' => $req['status'],
                        'position' => $i,
                    ]);
                }

                foreach ($r['history'] as $h) {
                    $request->history()->create([
                        'action' => $h['action'],
                        'performed_by' => $h['by'],
                        'comment' => $h['comment'],
                        'created_at' => Carbon::parse($h['date']),
                    ]);
                }
            });
        }

        // El próximo radicado continúa después del último cargado (OG-2026-0158 → 0159).
        $last = InscriptionRequest::pluck('radicado')
            ->map(fn ($radicado) => (int) substr($radicado, strrpos($radicado, '-') + 1))
            ->max() ?? 0;
        DB::statement('SELECT setval(?, ?, ?)', ['inscription_request_number_seq', max($last, 1), $last > 0]);
    }
}

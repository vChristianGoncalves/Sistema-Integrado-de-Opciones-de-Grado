<?php

namespace App\Http\Resources;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Student — forma de src/simulados/estudiantes.json. */
class StudentProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'documentType' => $this->document_type,
            'documentNumber' => $this->document_number,
            'fullName' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'facultyCode' => $this->faculty_code,
            'faculty' => $this->faculty,
            'program' => $this->program,
            'level' => $this->level,
            'studyMode' => $this->study_mode,
            'semester' => $this->semester,
            'gpa' => $this->gpa,
            'academicProgress' => $this->academic_progress,
            'researchCourse' => $this->research_course,
            'researchCourseStatus' => $this->research_course_status,
            'seedbedPeriods' => $this->seedbed_periods,
            'academicPeriod' => $this->academic_period,
        ];
    }
}

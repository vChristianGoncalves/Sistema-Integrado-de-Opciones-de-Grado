<?php

namespace App\Http\Resources;

use App\Models\Advisor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Advisor — forma de src/simulados/docentes.json. */
class AdvisorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'facultyCode' => $this->faculty_code,
        ];
    }
}

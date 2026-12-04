<?php

namespace App\Http\Resources;

use App\Models\Modality;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Modality — forma de src/simulados/modalidades.json. */
class ModalityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'shortName' => $this->short_name,
            'description' => $this->description,
            'icon' => $this->icon,
            'duration' => $this->duration,
            'members' => $this->members,
            'legalBasis' => $this->legal_basis,
            'levels' => $this->levels,
            'excludeFaculties' => $this->exclude_faculties,
            'slots' => $this->slots,
            'slotsTaken' => $this->slots_taken,
            'requirementIds' => $this->whenLoaded('requirements', fn () => $this->requirements->pluck('id')->values()),
            'fields' => $this->fields,
            'documents' => $this->documents,
            'finalRequirements' => $this->final_requirements,
        ];
    }
}

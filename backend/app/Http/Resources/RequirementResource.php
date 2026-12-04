<?php

namespace App\Http\Resources;

use App\Models\Requirement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Requirement — forma de src/simulados/requisitos.json. */
class RequirementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return array_filter([
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'source' => $this->source,
            'type' => $this->type,
            'mandatory' => $this->mandatory,
            'unit' => $this->unit,
            'expected' => $this->expected,
            'rule' => $this->rule,
        ], fn ($value) => $value !== null); // unit y rule solo cuando existen, como en el JSON
    }
}

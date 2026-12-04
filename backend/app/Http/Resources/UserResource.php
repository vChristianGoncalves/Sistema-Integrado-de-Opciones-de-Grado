<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User — forma de src/simulados/usuarios.json (sin contraseña). */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'position' => $this->position,
            'studentId' => $this->when($this->student_id !== null, $this->student_id),
        ];
    }
}

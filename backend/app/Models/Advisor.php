<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Docente asesor de opción de grado. */
#[Fillable(['id', 'name', 'faculty_code', 'active'])]
class Advisor extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}

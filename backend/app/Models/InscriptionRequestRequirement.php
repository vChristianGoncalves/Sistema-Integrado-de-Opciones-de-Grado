<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Resultado de un requisito para una solicitud (copia al radicar + estado actual). */
#[Fillable(['inscription_request_id', 'requirement_id', 'name', 'expected', 'status', 'position'])]
class InscriptionRequestRequirement extends Model
{
    public $timestamps = false;
}

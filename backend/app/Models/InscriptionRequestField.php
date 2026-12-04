<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Valor de un campo dinámico del paso 3 ("details" en el frontend). */
#[Fillable(['inscription_request_id', 'key', 'label', 'value', 'position'])]
class InscriptionRequestField extends Model
{
    public $timestamps = false;
}

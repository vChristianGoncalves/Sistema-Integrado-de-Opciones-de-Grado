<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Entrada del historial de una solicitud. */
#[Fillable(['inscription_request_id', 'user_id', 'action', 'performed_by', 'comment', 'created_at'])]
class InscriptionRequestHistory extends Model
{
    protected $table = 'inscription_request_history';

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}

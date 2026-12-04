<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Documento adjunto a una solicitud. El archivo vive en el disco privado. */
#[Fillable(['inscription_request_id', 'key', 'label', 'file_name', 'path', 'mime_type', 'size', 'status'])]
#[Hidden(['path'])]
class InscriptionRequestDocument extends Model
{
    protected function casts(): array
    {
        return ['size' => 'integer'];
    }

    public function inscriptionRequest(): BelongsTo
    {
        return $this->belongsTo(InscriptionRequest::class);
    }
}

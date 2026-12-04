<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ModalityResource;
use App\Http\Resources\RequirementResource;
use App\Models\Modality;
use App\Models\Requirement;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * GET /modalidades  -> catálogo de modalidades (el frontend filtra por nivel y facultad;
 *                      el backend vuelve a comprobarlo al radicar)
 * GET /requisitos   -> catálogo de requisitos con sus reglas
 */
class CatalogController extends Controller
{
    public function modalities(): AnonymousResourceCollection
    {
        $modalities = Modality::query()
            ->where('active', true)
            ->with('requirements:id')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return ModalityResource::collection($modalities);
    }

    public function requirements(): AnonymousResourceCollection
    {
        return RequirementResource::collection(Requirement::orderBy('id')->get());
    }
}

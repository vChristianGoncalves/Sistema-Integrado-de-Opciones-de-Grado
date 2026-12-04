<?php

namespace App\Http\Controllers\Api\Coordination;

use App\Http\Controllers\Controller;
use App\Http\Resources\AdvisorResource;
use App\Models\Advisor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** GET /coordinacion/docentes?faculty= -> docentes asesores activos */
class AdvisorController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $advisors = Advisor::query()
            ->where('active', true)
            ->when($request->string('faculty')->toString(), fn ($q, $v) => $q->where('faculty_code', $v))
            ->orderBy('faculty_code')
            ->orderBy('name')
            ->get();

        return AdvisorResource::collection($advisors);
    }
}

<?php

/*
| Convocatoria de opción de grado vigente (equivale a src/utilidades/institucion.js → CONVOCATORIA).
*/

return [
    // Último día para radicar (AAAA-MM-DD, hora de Colombia). Vacío = sin fecha límite.
    // La convocatoria 2026-20 cerró el 2026-08-14; en desarrollo se deja vacío para poder probar.
    'deadline' => env('INSCRIPTION_DEADLINE') ?: null,

    // Texto que se muestra al estudiante cuando la convocatoria está cerrada.
    'deadline_text' => env('INSCRIPTION_DEADLINE_TEXT', '14 de agosto de 2026'),

    // Prefijos del consecutivo: SOL-2026-0159 (id interno) y OG-2026-0159 (radicado).
    'request_prefix' => 'SOL',
    'radicado_prefix' => 'OG',

    // Asignaturas del componente investigativo (src/utilidades/institucion.js → ASIGNATURAS).
    'courses' => ['Procesos Investigativos', 'Trabajo de Grado I', 'Trabajo de Grado II'],

    // Disco privado donde se guardan los soportes.
    'documents_disk' => env('INSCRIPTION_DOCUMENTS_DISK', 'local'),
];

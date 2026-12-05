<?php

/*
| Convocatoria de opción de grado vigente. Única fuente: el frontend la lee de GET /api/convocatoria
| (src/estado/estadoConvocatoria.js). Para abrir una convocatoria nueva basta cambiar el .env.
*/

return [
    // Nombre de la convocatoria y periodos académicos que cubre (se muestran al estudiante y a la coordinación).
    'title' => env('CONVOCATORIA_TITLE', 'Inscripción Opciones de grado programas virtuales y presenciales'),
    'periods' => env('CONVOCATORIA_PERIODS', '2027-10 · 2027-14-24 · P1'),

    // Último día para radicar (AAAA-MM-DD, hora de Colombia; ese día completo cuenta). Vacío = sin fecha límite.
    'deadline' => env('INSCRIPTION_DEADLINE') ?: null,

    // Aclaración que acompaña a la fecha límite.
    'note' => env(
        'CONVOCATORIA_NOTE',
        'Este proceso de inscripción es válido para iniciar la opción de grado en los periodos señalados según modalidad. '.
        'Si no se matricula o aplaza el desarrollo de la opción de grado deberá volver a realizar el proceso.',
    ),

    // Quién firma los correos y a dónde llegan las respuestas del estudiante (reply-to).
    'coordination_name' => 'Coordinación de Investigación y Creación',
    'contact_email' => env('CONVOCATORIA_CONTACT_EMAIL', 'coord.investigaciones@academico.ibero.edu.co'),

    // Dirección del frontend: los correos enlazan a "Mis solicitudes".
    'frontend_url' => rtrim(env('FRONTEND_URL', 'http://localhost:5173'), '/'),

    // Prefijos del consecutivo: SOL-2026-0159 (id interno) y OG-2026-0159 (radicado).
    'request_prefix' => 'SOL',
    'radicado_prefix' => 'OG',

    // Asignaturas del componente investigativo (src/utilidades/institucion.js → ASIGNATURAS).
    'courses' => ['Procesos Investigativos', 'Trabajo de Grado I', 'Trabajo de Grado II'],

    // Disco privado donde se guardan los soportes.
    'documents_disk' => env('INSCRIPTION_DOCUMENTS_DISK', 'local'),
];

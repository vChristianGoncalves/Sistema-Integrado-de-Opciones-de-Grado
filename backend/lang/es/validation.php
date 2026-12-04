<?php

/*
| Mensajes de validación en español para las reglas que usa SIA-OG.
| Si se usa una regla que no está aquí, Laravel muestra el mensaje en inglés (APP_FALLBACK_LOCALE).
*/

return [
    'accepted' => 'Debes aceptar :attribute.',
    'array' => ':Attribute no tiene un formato válido.',
    'boolean' => ':Attribute debe ser verdadero o falso.',
    'date' => ':Attribute no es una fecha válida.',
    'digits_between' => ':Attribute debe tener entre :min y :max dígitos.',
    'email' => ':Attribute debe ser un correo válido.',
    'enum' => 'El valor de :attribute no es válido.',
    'exists' => 'El valor de :attribute no existe.',
    'file' => ':Attribute debe ser un archivo.',
    'in' => 'El valor de :attribute no es válido.',
    'integer' => ':Attribute debe ser un número entero.',
    'max' => [
        'array' => ':Attribute no puede tener más de :max elementos.',
        'file' => ':Attribute no puede pesar más de :max kilobytes.',
        'numeric' => ':Attribute no puede ser mayor que :max.',
        'string' => ':Attribute no puede tener más de :max caracteres.',
    ],
    'mimes' => ':Attribute debe ser un archivo de tipo: :values.',
    'extensions' => ':Attribute debe tener una de estas extensiones: :values.',
    'min' => [
        'array' => ':Attribute debe tener al menos :min elementos.',
        'file' => ':Attribute debe pesar al menos :min kilobytes.',
        'numeric' => ':Attribute debe ser al menos :min.',
        'string' => ':Attribute debe tener al menos :min caracteres.',
    ],
    'numeric' => ':Attribute debe ser un número.',
    'present' => ':Attribute debe estar presente.',
    'regex' => 'El formato de :attribute no es válido.',
    'required' => ':Attribute es obligatorio.',
    'required_if' => ':Attribute es obligatorio cuando :other es :value.',
    'string' => ':Attribute debe ser texto.',
    'uploaded' => 'No fue posible subir :attribute.',

    'attributes' => [
        'email' => 'el correo',
        'password' => 'la contraseña',
        'modality_id' => 'la modalidad',
        'observations' => 'las observaciones',
        'accept_terms' => 'el Reglamento de Investigación (Res. 617 de 2024)',
        'accept_data_policy' => 'la autorización de tratamiento de datos personales',
        'academic_endorsement' => 'el aval académico',
        'financial_endorsement' => 'el aval financiero',
        'advisor' => 'el docente asesor',
        'course' => 'la asignatura',
        'nrc' => 'el NRC',
        'status' => 'el estado',
        'comment' => 'el comentario',
    ],
];

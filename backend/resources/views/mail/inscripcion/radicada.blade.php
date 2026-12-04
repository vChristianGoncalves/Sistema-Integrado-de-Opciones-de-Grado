<x-mail::message>
# Recibimos tu preinscripción

Hola, {{ $inscription->student_name }}:

Tu preinscripción a opción de grado quedó **radicada**. Guarda el número de radicado: lo necesitarás para cualquier consulta.

<x-mail::table>
| | |
|:--|:--|
| **Radicado** | {{ $inscription->radicado }} |
| **Modalidad** | {{ $inscription->modality?->name }} |
| **Fecha** | {{ $inscription->submitted_at->locale('es')->translatedFormat('j \d\e F \d\e Y, g:i a') }} |
| **Estado** | Preinscrita |
</x-mail::table>

**¿Qué sigue?**

1. Tu programa valida tu estado académico (aval académico) y el área financiera tu aval financiero.
2. La {{ $coordination }} asigna tu docente asesor y solicita la creación del aula virtual.
3. Te avisaremos por este medio cada vez que cambie el estado de tu solicitud.

<x-mail::button :url="$url">
Ver el estado de mi solicitud
</x-mail::button>

Si tienes dudas, responde a este correo.

{{ $coordination }}<br>
Dirección de Investigación y Transferencia
</x-mail::message>

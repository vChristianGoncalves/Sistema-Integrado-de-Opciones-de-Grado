<x-mail::message>
# {{ $text['title'] }}

Hola, {{ $inscription->student_name }}:

{{ $text['detail'] }}

<x-mail::table>
| | |
|:--|:--|
| **Radicado** | {{ $inscription->radicado }} |
| **Modalidad** | {{ $inscription->modality?->name }} |
@if ($status === 'aprobada' && $advisor)
| **Docente asesor** | {{ $advisor }} |
@endif
</x-mail::table>

@if ($comment)
<x-mail::panel>
**Comentario de la Coordinación:**
{{ $comment }}
</x-mail::panel>
@endif

<x-mail::button :url="$url">
Ver el detalle de mi solicitud
</x-mail::button>

Si tienes dudas, responde a este correo.

{{ $coordination }}<br>
Dirección de Investigación y Transferencia
</x-mail::message>

<?php

namespace App\Mail;

use App\Enums\RequestStatus;
use App\Models\InscriptionRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Aviso al estudiante cuando la coordinación cambia el estado de su solicitud.
 * El estado, el comentario y el docente se guardan al crear el correo: si la solicitud vuelve a cambiar
 * antes de que la cola lo envíe, el correo sigue contando lo que pasó en ese momento.
 */
class InscriptionStatusChanged extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Textos para el estudiante (equivalen a STUDENT_STATUS_GUIDE del frontend). */
    private const TEXTS = [
        'en_revision' => [
            'subject' => 'Tu solicitud :radicado está en validación',
            'title' => 'Tu programa está validando tu solicitud',
            'detail' => 'Tu programa académico revisa tu estado académico (aval académico) y el área financiera tu aval financiero. Después la Coordinación asignará tu docente asesor. No tienes que hacer nada por ahora.',
        ],
        'aprobada' => [
            'subject' => 'Tu opción de grado fue aprobada · :radicado',
            'title' => '¡Tu opción de grado fue aprobada!',
            'detail' => 'Ya tienes docente asesor asignado. La Coordinación solicitará la creación de tu aula virtual y te enviará los formatos y la ruta de tu modalidad.',
        ],
        'devuelta' => [
            'subject' => 'Tu solicitud :radicado requiere ajustes',
            'title' => 'La Coordinación solicitó ajustes',
            'detail' => 'Revisa el comentario de la Coordinación y radica una nueva preinscripción con la información corregida.',
        ],
        'rechazada' => [
            'subject' => 'Tu solicitud :radicado no cumple los requisitos',
            'title' => 'Tu solicitud no cumple los requisitos',
            'detail' => 'Revisa el motivo indicado por la Coordinación. Puedes radicar una nueva preinscripción en otra modalidad o participar como asistente de proyecto docente según disponibilidad (art. 28, parágrafo 5).',
        ],
    ];

    public string $status;

    public function __construct(
        public InscriptionRequest $inscription,
        RequestStatus $status,
        public ?string $comment = null,
        public ?string $advisor = null,
    ) {
        $this->status = $status->value;
        $this->afterCommit();
    }

    /** Estados que se notifican al estudiante (devuelta → pendiente no lo usa la interfaz). */
    public static function notifies(RequestStatus $status): bool
    {
        return array_key_exists($status->value, self::TEXTS);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address(config('convocatoria.contact_email'), config('convocatoria.coordination_name'))],
            subject: str_replace(':radicado', $this->inscription->radicado, self::TEXTS[$this->status]['subject']),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.inscripcion.estado',
            with: [
                'inscription' => $this->inscription->loadMissing('modality'),
                'text' => self::TEXTS[$this->status],
                'status' => $this->status,
                'url' => config('convocatoria.frontend_url').'/estudiante/mis-solicitudes',
                'coordination' => config('convocatoria.coordination_name'),
            ],
        );
    }
}

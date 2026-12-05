<?php

namespace App\Mail;

use App\Models\InscriptionRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Confirmación al estudiante: su preinscripción quedó radicada. Se envía por la cola. */
class InscriptionReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public InscriptionRequest $inscription)
    {
        // Solo se encola cuando la transacción que creó la solicitud ya se confirmó.
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address(config('convocatoria.contact_email'), config('convocatoria.coordination_name'))],
            subject: "Preinscripción radicada · {$this->inscription->radicado}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.inscripcion.radicada',
            with: [
                'inscription' => $this->inscription->loadMissing('modality'),
                'url' => config('convocatoria.frontend_url').'/estudiante/mis-solicitudes',
                'coordination' => config('convocatoria.coordination_name'),
            ],
        );
    }
}

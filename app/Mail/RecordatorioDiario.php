<?php

namespace App\Mail;

use App\Models\Estudio;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class RecordatorioDiario extends Mailable
{
    use Queueable;

    public function __construct(public Estudio $estudio, public string $nombre, public Collection $recordatorios)
    {
    }

    public function envelope(): Envelope
    {
        $cantidad = fn (int $n, string $uno, string $varios) => $n ? "{$n} " . ($n === 1 ? $uno : $varios) : null;

        $resumen = implode(' y ', array_filter([
            $cantidad($this->recordatorios->where('tipo', 'audiencia')->count(), 'audiencia', 'audiencias'),
            $cantidad($this->recordatorios->where('tipo', 'plazo')->count(), 'plazo', 'plazos'),
        ]));

        return new Envelope(
            from: new Address(config('mail.from.address'), $this->estudio->nombre),
            subject: "Recordatorio: {$resumen}",
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.recordatorio-diario', with: ['grupos' => $this->recordatorios->groupBy->grupo()]);
    }
}

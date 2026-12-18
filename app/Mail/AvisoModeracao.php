<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Aviso ao aluno quando o admin bloqueia/desbloqueia o acesso ou desativa/reativa o site. */
class AvisoModeracao extends Mailable
{
    use Queueable;

    const ASSUNTOS = [
        'bloqueio' => 'Seu acesso ao portal foi bloqueado',
        'desbloqueio' => 'Seu acesso ao portal foi liberado',
        'desativacao' => 'Seu site no portal foi desativado',
        'reativacao' => 'Seu site no portal foi reativado',
    ];

    public function __construct(
        public string $tipo,
        public string $nome,
        public ?string $motivo = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: self::ASSUNTOS[$this->tipo].' - '.config('app.name'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.moderacao', with: ['unidade' => config('discentes.unidade')]);
    }
}

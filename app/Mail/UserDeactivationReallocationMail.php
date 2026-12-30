<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class UserDeactivationReallocationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $deactivatedUser,
        public User $hierarchyUser,
        public string $dataType,
        public int $allocatedCount,
        public array $itemSummaries = [],
        public ?User $performedBy = null,
    ) {}

    public function envelope(): Envelope
    {
        $typeLabel = $this->dataType === 'leads' ? 'Leads' : 'Projects';

        return new Envelope(
            subject: "Action Required: {$this->allocatedCount} {$typeLabel} Reallocated from {$this->deactivatedUser->name}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.user_deactivation_reallocation',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

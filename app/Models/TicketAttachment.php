<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'ticket_id',
    'ticket_reply_id',
    'filename',
    'disk',
    'original_name',
    'mime_type',
    'size',
])]
class TicketAttachment extends Model
{
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function reply(): BelongsTo
    {
        return $this->belongsTo(TicketReply::class, 'ticket_reply_id');
    }

    public function url(): string
    {
        return $this->downloadUrl();
    }

    public function downloadUrl(?string $publicToken = null): string
    {
        if ($publicToken) {
            return route('tickets.public.attachments.download', [$publicToken, $this]);
        }

        return route('tickets.attachments.download', [$this->ticket_id, $this]);
    }

    public function previewUrl(?string $publicToken = null): string
    {
        if ($publicToken) {
            return route('tickets.public.attachments.preview', [$publicToken, $this]);
        }

        return route('tickets.attachments.preview', [$this->ticket_id, $this]);
    }

    public function isImage(): bool
    {
        return in_array(strtolower((string) $this->mime_type), [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
        ], true);
    }
}
<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class TicketAttachmentController extends Controller
{
    public function download(Ticket $ticket, TicketAttachment $attachment): Response
    {
        $this->authorizeAttachment($ticket, $attachment);

        return $this->serveAttachment($attachment, inline: false);
    }

    public function preview(Ticket $ticket, TicketAttachment $attachment): Response
    {
        $this->authorizeAttachment($ticket, $attachment);

        abort_unless($attachment->isImage(), 404);

        return $this->serveAttachment($attachment, inline: true);
    }

    public function publicDownload(string $token, TicketAttachment $attachment): Response
    {
        $ticket = Ticket::query()->where('token', $token)->firstOrFail();
        abort_unless($attachment->ticket_id === $ticket->id, 404);

        return $this->serveAttachment($attachment, inline: false);
    }

    public function publicPreview(string $token, TicketAttachment $attachment): Response
    {
        $ticket = Ticket::query()->where('token', $token)->firstOrFail();
        abort_unless($attachment->ticket_id === $ticket->id && $attachment->isImage(), 404);

        return $this->serveAttachment($attachment, inline: true);
    }

    private function serveAttachment(TicketAttachment $attachment, bool $inline): Response
    {
        $diskName = $attachment->disk ?: 'local';
        $disk = Storage::disk($diskName);

        abort_unless($disk->exists($attachment->filename), 404);

        $safeName = preg_replace('/[^\w.\-\s()]/u', '_', basename((string) $attachment->original_name)) ?: 'attachment';
        $disposition = $inline ? 'inline' : 'attachment';

        if ($diskName === 's3') {
            try {
                $signedUrl = $disk->temporaryUrl($attachment->filename, now()->addMinutes(5), [
                    'ResponseContentDisposition' => "{$disposition}; filename=\"{$safeName}\"",
                ]);

                return redirect()->away($signedUrl);
            } catch (\Throwable) {
                // Fall back to direct streaming if the configured S3 driver does not support temporaryUrl
            }
        }

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ];

        if ($inline) {
            return $disk->response($attachment->filename, $safeName, $headers, 'inline');
        }

        return $disk->download($attachment->filename, $safeName, $headers);
    }

    private function authorizeAttachment(Ticket $ticket, TicketAttachment $attachment): void
    {
        abort_unless($attachment->ticket_id === $ticket->id, 404);

        $user = request()->user();

        if ($user && ($user->isAdmin() || $user->isTicketManager() || $ticket->user_id === $user->id)) {
            return;
        }

        abort(403);
    }
}
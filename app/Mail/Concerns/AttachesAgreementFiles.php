<?php

namespace App\Mail\Concerns;

use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Turns the `attachments` list on the mail payload into real mail attachments.
 *
 * The workflow service puts one entry per stored document (agreement
 * attachment, legal review document, countersigned copy) on the payload:
 *
 *     ['disk' => 'local', 'path' => 'agreements/1/x.pdf', 'name' => 'nda.pdf', 'mime' => 'application/pdf']
 *
 * Files that are missing from disk are skipped so a stale record can never
 * break the notification itself.
 */
trait AttachesAgreementFiles
{
    /**
     * @return array<int, Attachment>
     */
    protected function agreementAttachments(): array
    {
        $attachments = [];

        foreach ((array) ($this->details['attachments'] ?? []) as $file) {
            if (! is_array($file) || empty($file['path'])) {
                continue;
            }

            $disk = (string) ($file['disk'] ?? config('agreement.disk', 'local'));
            $path = (string) $file['path'];

            try {
                if (! Storage::disk($disk)->exists($path)) {
                    continue;
                }
            } catch (Throwable $exception) {
                continue;
            }

            $name = trim((string) ($file['name'] ?? '')) ?: basename($path);

            $attachment = Attachment::fromStorageDisk($disk, $path)->as($name);

            if (! empty($file['mime'])) {
                $attachment = $attachment->withMime((string) $file['mime']);
            }

            $attachments[] = $attachment;
        }

        return $attachments;
    }
}
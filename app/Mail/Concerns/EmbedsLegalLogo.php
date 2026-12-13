<?php

namespace App\Mail\Concerns;

/**
 * Embeds the legal lady logo inline in agreement emails.
 *
 * The logo is referenced by the HTML templates as <img src="cid:legal_logo">.
 * Symfony Mailer matches that CID against an inline attachment whose name is
 * "legal_logo" and rewrites it to the generated content id automatically.
 *
 * The embed is registered inside build(), which Laravel calls at delivery
 * time. Doing it there (instead of the constructor) keeps queued mailables
 * safe, because no closure has to be serialized onto the queue.
 */
trait EmbedsLegalLogo
{
    /**
     * Resolve the absolute path of the legal lady logo.
     */
    protected function legalLogoPath(): ?string
    {
        $candidates = [
            public_path('images/logo/legal-lady.jpg'),
            base_path('../public/images/logo/legal-lady.jpg'),
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Embed the legal logo as an inline (CID) image.
     */
    public function build(): static
    {
        $logoPath = $this->legalLogoPath();

        if ($logoPath !== null) {
            $this->withSymfonyMessage(function ($message) use ($logoPath) {
                $message->embedFromPath($logoPath, 'legal_logo', 'image/jpeg');
            });
        }

        return $this;
    }
}

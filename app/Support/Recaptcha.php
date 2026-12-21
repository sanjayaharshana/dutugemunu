<?php

namespace App\Support;

use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Google reCAPTCHA v2 ("I'm not a robot"), which the bank requires before its payment page.
 *
 * The keys come from https://www.google.com/recaptcha/admin and go in .env (see config/services.php).
 */
class Recaptcha
{
    public function isConfigured(): bool
    {
        return filled($this->siteKey()) && filled(config('services.recaptcha.secret_key'));
    }

    /** The public key the tick box on the page needs. */
    public function siteKey(): ?string
    {
        return config('services.recaptcha.site_key');
    }

    /**
     * Whether Google accepts the answer the tick box put in the form.
     *
     * @throws HttpClientException when Google cannot be asked
     */
    public function passes(?string $answer): bool
    {
        if (blank($answer)) {
            return false;
        }

        $result = Http::asForm()->connectTimeout(5)->timeout(10)
            ->post('https://www.google.com/recaptcha/api/siteverify', [
                'secret' => config('services.recaptcha.secret_key'),
                'response' => $answer,
            ])->throw();

        if (in_array('invalid-input-secret', $result->json('error-codes') ?? [], true)) {
            Log::error('Google does not recognise RECAPTCHA_SECRET_KEY, so nobody can pay by card. Check it in .env.');
        }

        return $result->json('success') === true;
    }
}

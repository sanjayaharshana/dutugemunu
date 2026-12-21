<?php

namespace App\Support;

use App\Models\TicketPayment;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Mastercard Payment Gateway Services (MPGS), "Hosted Checkout" integration.
 *
 * The payer types their card details on the bank's payment page, so card numbers never
 * reach this website. The merchant account comes from Bank of Ceylon; its details go in .env
 * (see config/services.php). Card payment stays switched off until they are filled in.
 *
 * API reference: https://test-bankofceylon.mtf.gateway.mastercard.com/api/documentation/
 */
class MastercardGateway
{
    /** Seconds the payer has to finish paying. The gateway allows 600 to 1800. */
    public const CHECKOUT_TIMEOUT = 1800;

    public function isConfigured(): bool
    {
        return filled($this->config('url')) && filled($this->config('merchant_id')) && filled($this->config('api_password'));
    }

    /** Whether this is the bank's test account, where only its test cards work and no money moves. */
    public function isTestMode(): bool
    {
        return str_starts_with((string) $this->config('merchant_id'), 'TEST');
    }

    /**
     * Whether every visitor may pay, signed in or not: always with the live account, and with the
     * test account only while it is switched on for testing, as its public test cards give free seats.
     */
    public function isOpenToEveryone(): bool
    {
        return ! $this->isTestMode() || (bool) config('services.mastercard.test_payments_for_everyone');
    }

    public function currency(): string
    {
        return $this->config('currency');
    }

    /** The gateway's JavaScript library, which sends the payer to the payment page. */
    public function scriptUrl(): string
    {
        return $this->baseUrl().'/static/checkout/checkout.min.js';
    }

    /**
     * Register an order with the gateway, ready to be paid on its payment page.
     *
     * @return string the checkout session ID to hand to the JavaScript library
     *
     * @throws GatewayException
     */
    public function initiateCheckout(TicketPayment $payment, string $description, string $returnUrl): string
    {
        $order = [
            'id' => $payment->order_id,
            'reference' => $payment->booking->reference,
            'amount' => number_format($payment->amount, 2, '.', ''),
            'currency' => $payment->currency,
            'description' => mb_substr($description, 0, 127),
        ];

        // The gateway only accepts this once webhooks are enabled for the merchant, over HTTPS.
        $webhookUrl = route('payments.mastercard.webhook');

        if (filled($this->config('webhook_secret')) && str_starts_with($webhookUrl, 'https://')) {
            $order['notificationUrl'] = $webhookUrl;
        }

        $response = $this->send(fn (PendingRequest $http) => $http->post('session', [
            'apiOperation' => 'INITIATE_CHECKOUT',
            'checkoutMode' => 'WEBSITE',
            'interaction' => [
                'operation' => 'PURCHASE',
                'merchant' => ['name' => mb_substr($this->config('merchant_name') ?: config('association.short_name'), 0, 40)],
                'returnUrl' => $returnUrl,
                'cancelUrl' => $returnUrl,
                'timeoutUrl' => $returnUrl,
                'timeout' => self::CHECKOUT_TIMEOUT,
                'displayControl' => ['billingAddress' => 'HIDE'],
            ],
            'order' => $order,
        ])->throw()->json());

        $sessionId = data_get($response, 'session.id');

        if (data_get($response, 'result') !== 'SUCCESS' || ! is_string($sessionId) || $sessionId === '') {
            throw new GatewayException("The payment gateway did not open a checkout session for order {$payment->order_id}.");
        }

        return $sessionId;
    }

    /**
     * What the gateway knows about an order, or null when the payer never submitted a card for it.
     *
     * @return array<string, mixed>|null
     *
     * @throws GatewayException
     */
    public function retrieveOrder(string $orderId): ?array
    {
        return $this->send(function (PendingRequest $http) use ($orderId) {
            $response = $http->get('order/'.rawurlencode($orderId));

            // An order the gateway has not seen yet is reported as an invalid request (400). A wrong
            // password is too, but with 401, and must fail loudly instead of looking like "not paid yet".
            if ($response->status() === 400 && $response->json('error.cause') === 'INVALID_REQUEST') {
                Log::info("Payment gateway has no order {$orderId}.", ['explanation' => $response->json('error.explanation')]);

                return null;
            }

            return $response->throw()->json() ?? throw new GatewayException("The payment gateway gave an empty answer for order {$orderId}.");
        });
    }

    /** Whether a webhook really comes from the gateway. Always false until a secret is configured. */
    public function isWebhookSecret(?string $secret): bool
    {
        $expected = $this->config('webhook_secret');

        return filled($expected) && filled($secret) && hash_equals($expected, $secret);
    }

    /**
     * @param  callable(PendingRequest): (array<string, mixed>|null)  $request
     * @return array<string, mixed>|null
     *
     * @throws GatewayException
     */
    protected function send(callable $request): ?array
    {
        $merchantId = $this->config('merchant_id');

        try {
            return $request(
                Http::baseUrl("{$this->baseUrl()}/api/rest/version/{$this->config('api_version')}/merchant/{$merchantId}")
                    ->withBasicAuth("merchant.{$merchantId}", $this->config('api_password'))
                    ->withOptions(['crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT]) // TLS 1.2 or newer
                    ->acceptJson()
                    ->connectTimeout(5)
                    ->timeout(20)
            );
        } catch (HttpClientException $e) {
            throw new GatewayException('Payment gateway request failed: '.$e->getMessage(), previous: $e);
        }
    }

    protected function baseUrl(): string
    {
        return rtrim($this->config('url'), '/');
    }

    protected function config(string $key): ?string
    {
        return config("services.mastercard.{$key}");
    }
}

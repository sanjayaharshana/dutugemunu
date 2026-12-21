<?php

namespace App\Console\Commands;

use App\Support\MastercardGateway;
use App\Support\TicketCheckout;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:check-payments')]
#[Description('Ask the bank about card payments whose payer never came back, and release seats not paid in time')]
class CheckTicketPayments extends Command
{
    public function handle(MastercardGateway $gateway, TicketCheckout $checkout): int
    {
        if ($gateway->isConfigured()) {
            $this->info("{$checkout->settleOverdue()} payment(s) turned out to be paid.");
        }

        $this->info("{$checkout->releaseExpiredHolds(askBank: $gateway->isConfigured())} unpaid booking(s) released.");

        return self::SUCCESS;
    }
}

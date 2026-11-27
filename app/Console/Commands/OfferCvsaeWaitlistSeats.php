<?php

namespace App\Console\Commands;

use App\Models\TradeCapacity;
use App\Services\Cvsae\TradeAllocationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('cvsae:offer-waitlist-seats')]
#[Description('Offer available trade places to the earliest eligible students on the waitlist.')]
class OfferCvsaeWaitlistSeats extends Command
{
    public function handle(TradeAllocationService $allocation): int
    {
        $offered = 0;

        TradeCapacity::query()->each(function (TradeCapacity $capacity) use ($allocation, &$offered): void {
            $offered += $allocation->offerAvailablePlaces((int) $capacity->academic_session_id, (int) $capacity->trade_id);
        });

        $this->info("Created {$offered} seat offer(s).");

        return self::SUCCESS;
    }
}

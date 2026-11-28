<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use App\Services\InstallmentService;
use Illuminate\Console\Command;

class DailyMaintenance extends Command
{
    protected $signature = 'lanskap:daily-maintenance';

    protected $description = 'Lepas unit yang holdnya habis dan tandai tagihan yang lewat jatuh tempo';

    public function handle(BookingService $bookings, InstallmentService $installments): int
    {
        $this->info('Hold kedaluwarsa: '.$bookings->expireHolds());
        $this->info('Tagihan terlambat: '.$installments->markOverdue());

        return self::SUCCESS;
    }
}

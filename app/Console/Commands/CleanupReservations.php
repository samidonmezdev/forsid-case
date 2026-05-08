<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class CleanupReservations extends Command
{
    protected $signature = 'reservations:cleanup';
    protected $description = 'Süresi dolmuş rezervasyonları temizler (expired olarak işaretler).';

    public function handle(ReservationService $service): void
    {
        $count = $service->cleanupExpiredReservations();
        $this->info("{$count} adet süresi dolmuş rezervasyon temizlendi.");
    }
}

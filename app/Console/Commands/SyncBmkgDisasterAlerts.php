<?php

namespace App\Console\Commands;

use App\Services\BmkgWeatherAlertMonitor;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bmkg:sync-disaster-alerts')]
#[Description('Refresh BMKG weather alerts and disaster rescheduling state')]
class SyncBmkgDisasterAlerts extends Command
{
    public function handle(BmkgWeatherAlertMonitor $monitor): int
    {
        $status = $monitor->refresh();

        if ($status['status'] !== 'available') {
            $this->error($status['error'] ?? 'Status BMKG tidak tersedia.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'BMKG checked: %d active Sumatera Barat alert(s). Extended rescheduling: %s.',
            count($status['alerts']),
            $status['extended_reschedule_active'] ? 'active' : 'inactive',
        ));

        return self::SUCCESS;
    }
}

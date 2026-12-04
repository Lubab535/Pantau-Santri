<?php

namespace App\Console\Commands;

use App\Services\ScheduledTaskService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pantau:process-scheduled-tasks')]
#[Description('Memproses pengingat tagihan dan izin yang melewati batas kembali.')]
class ProcessScheduledTasks extends Command
{
    public function handle(ScheduledTaskService $scheduledTaskService): int
    {
        $results = $scheduledTaskService->process();

        $this->info("Pengingat tagihan terkirim: {$results['reminders_sent']}");
        $this->info("Tagihan ditandai terlambat: {$results['payments_marked_overdue']}");
        $this->info("Izin ditandai terlambat: {$results['permissions_marked_overdue']}");

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Clergy;
use App\Models\User;
use App\Notifications\ClergyReachedServiceNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ClergiesSyncStatus extends Command
{
    protected $signature = 'clergies:sync-status';

    protected $description = 'Set active clergies whose end_at has been reached to former, then notify active admins.';

    public function handle(): int
    {
        // Select at update sa iisang transaction (lockForUpdate) para walang race sa edit ng admin.
        $flipped = DB::transaction(function () {
            $due = Clergy::query()
                ->where('status', 'active')
                ->where('end_at', '<=', today()->toDateString())
                ->lockForUpdate()
                ->get(['id', 'clergy_name']);

            if ($due->isNotEmpty()) {
                Clergy::query()->whereIn('id', $due->pluck('id'))->update(['status' => 'former']);
            }

            return $due;
        });

        if ($flipped->isEmpty()) {
            $this->info('No clergies reached their end of service.');

            return self::SUCCESS;
        }

        $this->info("Set {$flipped->count()} clergy record(s) to former.");

        $admins = User::query()
            ->where('status', User::STATUS_ACTIVE)
            ->whereNotNull('email_verified_at')
            ->get();

        if ($admins->isEmpty()) {
            Log::warning('clergies:sync-status: no active and verified admin to notify.', [
                'clergy_ids' => $flipped->pluck('id')->all(),
            ]);
            $this->warn('No active and verified admin to notify.');

            return self::SUCCESS;
        }

        $sent = 0;
        $failed = 0;

        // Nag-flip lang sa run na ito ang ino-notify, kaya isang beses lang bawat clergy.
        foreach ($flipped as $clergy) {
            foreach ($admins as $admin) {
                try {
                    $admin->notify(new ClergyReachedServiceNotification($clergy->id, $clergy->clergy_name));
                    $sent++;
                } catch (Throwable $e) {
                    $failed++;
                    Log::error('clergies:sync-status: notification failed.', [
                        'clergy_id' => $clergy->id,
                        'admin_id' => $admin->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $this->info("Notifications sent: {$sent}, failed: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
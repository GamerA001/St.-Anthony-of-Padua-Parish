<?php

namespace App\Console\Commands;

use App\Models\OtpCode;
use Illuminate\Console\Command;

class OtpPrune extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'otp:prune';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete used or expired OTP records (backup cleanup).';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $deleted = OtpCode::where('is_used', true)
            ->orWhere('expires_at', '<=', now())
            ->delete();

        $this->info("Pruned {$deleted} OTP record(s).");

        return self::SUCCESS;
    }
}

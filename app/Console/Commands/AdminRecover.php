<?php

namespace App\Console\Commands;

use App\Models\OtpCode;
use App\Models\User;
use App\Support\Normalizer;
use App\Support\PasswordRule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

class AdminRecover extends Command
{
    protected $signature = 'admin:recover {email : Current email of the admin account to recover}';

    protected $description = 'Break-glass: reset an admin to pending/unverified with a new email and password.';

    public function handle(): int
    {
        // (1) Safeguard: tanggihan kung may active at verified na admin.
        if ($this->activeAdminExists()) {
            $this->error('Refused: an active and verified admin already exists.');

            return self::FAILURE;
        }

        // (2) Hanapin ang user.
        $email = Normalizer::normalizeEmail((string) $this->argument('email'));
        $user = User::where('email', $email)->first();

        if ($user === null) {
            $this->error('No admin account found with that email.');

            return self::FAILURE;
        }

        if (! $this->confirm("Reset {$user->email} to pending/unverified and wipe its sessions and OTP codes?", false)) {
            $this->info('Cancelled.');

            return self::SUCCESS;
        }

        // (3) Bagong email at password.
        $new_email = $this->askValidEmail($user);
        if ($new_email === null) {
            $this->error('Too many invalid inputs. Aborted.');

            return self::FAILURE;
        }

        $password = $this->askValidPassword();
        if ($password === null) {
            $this->error('Too many invalid inputs. Aborted.');

            return self::FAILURE;
        }

        // (4) Transaction.
        try {
            DB::transaction(function () use ($user, $new_email, $password): void {
                if ($this->activeAdminExists()) {
                    throw new RuntimeException('Refused: an active and verified admin already exists.');
                }

                $locked = User::lockForUpdate()->findOrFail($user->id);

                $locked->fill([
                    'status' => User::STATUS_PENDING,
                    'email_verified_at' => null,
                    'email' => $new_email,
                    'password' => $password, // hashed via model cast
                ])->save();

                OtpCode::where('user_id', $locked->id)->delete();
                DB::table('sessions')->where('user_id', $locked->id)->delete();
            });
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Done. {$new_email} is now pending/unverified. Log in to complete email verification.");

        return self::SUCCESS;
    }

    private function activeAdminExists(): bool
    {
        return User::where('status', User::STATUS_ACTIVE)
            ->whereNotNull('email_verified_at')
            ->exists();
    }

    private function askValidEmail(User $user): ?string
    {
        for ($i = 0; $i < 3; $i++) {
            $value = Normalizer::normalizeEmail((string) $this->ask('New email'));

            $validator = Validator::make(
                ['email' => $value],
                ['email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)]]
            );

            if (! $validator->fails()) {
                return $value;
            }

            $this->error($validator->errors()->first('email'));
        }

        return null;
    }

    private function askValidPassword(): ?string
    {
        for ($i = 0; $i < 3; $i++) {
            $password = (string) $this->secret('New password');
            $confirmation = (string) $this->secret('Confirm new password');

            if ($password !== $confirmation) {
                $this->error('Passwords do not match.');

                continue;
            }

            $validator = Validator::make(
                ['password' => $password],
                ['password' => ['required', PasswordRule::make()]]
            );

            if (! $validator->fails()) {
                return $password;
            }

            $this->error($validator->errors()->first('password'));
        }

        return null;
    }
}
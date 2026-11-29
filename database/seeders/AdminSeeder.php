<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Normalizer;
use App\Support\PasswordRule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $config = config('parish.seed_admin');

        $data = [
            'email' => Normalizer::normalizeEmail((string) ($config['email'] ?? '')),
            'firstname' => trim((string) ($config['firstname'] ?? '')),
            'lastname' => trim((string) ($config['lastname'] ?? '')),
            'password' => (string) ($config['password'] ?? ''),
        ];

        $validator = Validator::make($data, [
            'email' => ['required', 'email', 'max:255'],
            'firstname' => ['required', 'max:200'],
            'lastname' => ['required', 'max:150'],
            'password' => ['required', PasswordRule::make()],
        ]);

        if ($validator->fails()) {
            throw new RuntimeException(
                'Invalid ADMIN_SEED_* values in .env: '.implode(' ', $validator->errors()->all())
            );
        }

        // Pending at unverified: dadaan ang unang login sa forced email verification.
        User::firstOrCreate(
            ['email' => $data['email']],
            [
                'firstname' => $data['firstname'],
                'lastname' => $data['lastname'],
                'password' => $data['password'], // hashed via model cast
                'status' => User::STATUS_PENDING,
                'email_verified_at' => null,
            ]
        );

        $this->command?->info('Initial admin ready (status=pending, email not verified).');
    }
}
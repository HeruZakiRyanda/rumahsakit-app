<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('app:create-petugas-user')]
#[Description('Create or promote an account that can verify registrations')]
class CreatePetugasUser extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = trim((string) $this->ask('Nama petugas'));
        $email = mb_strtolower(trim((string) $this->ask('Email petugas')));
        $password = (string) $this->secret('Kata sandi (minimal 12 karakter)');
        $passwordConfirmation = (string) $this->secret('Ulangi kata sandi');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        if (! hash_equals($password, $passwordConfirmation)) {
            $this->error('Konfirmasi kata sandi tidak cocok.');

            return self::FAILURE;
        }

        $user = User::query()->firstOrNew(['email' => $email]);

        if ($user->exists && ! $this->confirm("Jadikan {$email} sebagai akun petugas?", false)) {
            $this->info('Tidak ada perubahan.');

            return self::SUCCESS;
        }

        $user->forceFill([
            'name' => $name,
            'password' => $password,
            'role' => 'petugas',
        ])->save();

        $this->info("Akun petugas {$email} siap digunakan.");

        return self::SUCCESS;
    }
}

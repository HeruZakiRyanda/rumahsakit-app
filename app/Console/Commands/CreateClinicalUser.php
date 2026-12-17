<?php

namespace App\Console\Commands;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

#[Signature('app:create-clinical-user {role : Either dokter or farmasi}')]
#[Description('Create a doctor or pharmacy account')]
class CreateClinicalUser extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $role = (string) $this->argument('role');

        if (! in_array($role, ['dokter', 'farmasi'], true)) {
            $this->error('Role harus dokter atau farmasi.');

            return self::FAILURE;
        }

        $staff = null;

        if ($role === 'dokter') {
            $doctors = Staff::query()
                ->where('posisi', 'Dokter')
                ->orderBy('nama')
                ->get(['id', 'nama']);

            if ($doctors->isEmpty()) {
                $this->error('Belum ada data dokter di tabel staffs.');

                return self::FAILURE;
            }

            $this->table(['ID', 'Nama dokter'], $doctors->toArray());
            $staffId = $this->ask('Masukkan ID dokter');
            $staff = $doctors->firstWhere('id', (int) $staffId);

            if ($staff === null) {
                $this->error('ID dokter tidak ditemukan pada daftar di atas.');

                return self::FAILURE;
            }
        }

        $name = trim((string) $this->ask('Nama pengguna'));
        $email = mb_strtolower(trim((string) $this->ask('Email')));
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

        if ($user->exists && ! $this->confirm("Ubah akun {$email} menjadi {$role}?", false)) {
            $this->info('Tidak ada perubahan.');

            return self::SUCCESS;
        }

        if ($staff !== null) {
            $existingStaffUserQuery = User::query()->where('staff_id', $staff->id);

            if ($user->exists) {
                $existingStaffUserQuery->where('id', '!=', $user->id);
            }

            if ($existingStaffUserQuery->exists()) {
                $this->error('Dokter tersebut sudah memiliki akun pengguna.');

                return self::FAILURE;
            }
        }

        $user->forceFill([
            'name' => $name,
            'password' => $password,
            'role' => $role,
            'staff_id' => $staff?->id,
        ])->save();

        $this->info("Akun {$role} {$email} siap digunakan.");

        return self::SUCCESS;
    }
}

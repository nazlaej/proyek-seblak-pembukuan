<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateBookkeepingUser extends Command
{
    protected $signature = 'pembukuan:user {name} {email} {role : pembukuan atau pemilik}';

    protected $description = 'Membuat akun lokal Pembukuan atau Pemilik';

    public function handle(): int
    {
        $role = (string) $this->argument('role');
        if (! in_array($role, ['pembukuan', 'pemilik'], true)) {
            $this->error('Role harus pembukuan atau pemilik.');

            return self::FAILURE;
        }
        $password = $this->secret('Kata sandi (minimal 12 karakter)');
        if (! is_string($password) || strlen($password) < 12) {
            $this->error('Kata sandi minimal 12 karakter.');

            return self::FAILURE;
        }
        User::query()->updateOrCreate(
            ['email' => $this->argument('email')],
            ['name' => $this->argument('name'), 'role' => $role, 'password' => Hash::make($password)],
        );
        $this->info('Akun Pembukuan berhasil disimpan.');

        return self::SUCCESS;
    }
}

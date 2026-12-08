<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;
use RuntimeException;

class E2eFixtureSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureE2eDatabase();

        $email = config('e2e.accounts.pembukuan.email');
        $password = config('e2e.accounts.pembukuan.password');

        if (! is_string($email) || ! str_ends_with($email, '@example.invalid')
            || ! is_string($password) || $password === '') {
            throw new RuntimeException('Konfigurasi akun Pembukuan E2E tidak valid.');
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Akun Pembukuan E2E',
                'password' => $password,
                'role' => 'pembukuan',
            ],
        );
    }

    private function ensureE2eDatabase(): void
    {
        if (! app()->environment('e2e')
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.host') !== 'mysql-pembukuan'
            || config('database.connections.mysql.database') !== 'pembukuan_e2e') {
            throw new LogicException('Seeder fixture hanya boleh dijalankan pada database Pembukuan E2E.');
        }
    }
}

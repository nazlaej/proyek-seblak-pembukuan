<?php

namespace Tests\Feature;

use App\Models\Pengeluaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PengeluaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembukuan_user_can_create_update_and_delete_an_expense(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pembukuan']));
        $payload = ['tanggal' => '2026-11-12', 'nama' => 'Gas dapur', 'kategori' => 'Operasional', 'nominal' => 85000, 'catatan' => 'Tabung 12 kg'];

        $created = $this->postJson(route('pengeluaran.store'), $payload);

        $created->assertCreated()
            ->assertJsonPath('pengeluaran.nama', 'Gas dapur')
            ->assertJsonPath('pengeluaran.nominal', 85000);
        $expense = Pengeluaran::sole();
        $this->assertDatabaseHas('pengeluaran', ['id' => $expense->id, 'tanggal' => '2026-11-12 00:00:00', 'kategori' => 'Operasional', 'nominal' => 85000]);

        $this->putJson(route('pengeluaran.update', $expense), array_merge($payload, ['nama' => 'Gas dapur baru', 'nominal' => 90000]))
            ->assertOk()
            ->assertJsonPath('pengeluaran.nama', 'Gas dapur baru')
            ->assertJsonPath('pengeluaran.nominal', 90000);
        $this->assertDatabaseHas('pengeluaran', ['id' => $expense->id, 'nominal' => 90000]);

        $this->deleteJson(route('pengeluaran.destroy', $expense))->assertNoContent();
        $this->assertDatabaseMissing('pengeluaran', ['id' => $expense->id]);
    }

    public function test_guest_and_cashier_cannot_manage_expenses(): void
    {
        $this->getJson(route('pengeluaran.index'))->assertUnauthorized();
        $cashier = User::factory()->create(['role' => 'kasir']);
        $this->actingAs($cashier)->postJson(route('pengeluaran.store'), [
            'tanggal' => '2026-11-12', 'nama' => 'Biaya', 'kategori' => 'Operasional', 'nominal' => 1000,
        ])->assertForbidden();
    }

    public function test_invalid_expense_fields_are_rejected_without_persisting(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pemilik']));

        $this->postJson(route('pengeluaran.store'), [
            'tanggal' => 'tanggal salah', 'nama' => '', 'kategori' => '', 'nominal' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors(['tanggal', 'nama', 'kategori', 'nominal']);

        $this->assertDatabaseCount('pengeluaran', 0);
    }

    public function test_expense_search_category_and_date_filters_return_only_matching_records(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pemilik']));
        Pengeluaran::query()->create(['tanggal' => '2026-11-10', 'nama' => 'Gas dapur', 'kategori' => 'Operasional', 'nominal' => 50000]);
        Pengeluaran::query()->create(['tanggal' => '2026-11-11', 'nama' => 'Listrik', 'kategori' => 'Utilitas', 'nominal' => 100000]);
        Pengeluaran::query()->create(['tanggal' => '2026-12-01', 'nama' => 'Gas cadangan', 'kategori' => 'Operasional', 'nominal' => 75000]);

        $this->getJson(route('pengeluaran.index', ['dari' => '2026-11-01', 'sampai' => '2026-11-30', 'kategori' => 'Operasional', 'q' => 'gas']))
            ->assertOk()
            ->assertJsonCount(1, 'pengeluaran')
            ->assertJsonPath('pengeluaran.0.nama', 'Gas dapur')
            ->assertJsonPath('total_filter', 50000);
    }

    public function test_created_expense_is_visible_in_the_filtered_table_response(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pemilik']));
        $payload = [
            'tanggal' => '2026-11-12',
            'nama' => 'Belanja bahan dapur',
            'kategori' => 'Bahan baku',
            'nominal' => 125000,
            'catatan' => 'Belanja harian',
        ];

        $this->postJson(route('pengeluaran.store'), $payload)->assertCreated();

        $this->getJson(route('pengeluaran.index', ['dari' => '2026-11-12', 'sampai' => '2026-11-12']))
            ->assertOk()
            ->assertJsonCount(1, 'pengeluaran')
            ->assertJsonPath('pengeluaran.0.nama', 'Belanja bahan dapur')
            ->assertJsonPath('pengeluaran.0.kategori', 'Bahan baku')
            ->assertJsonPath('total_filter', 125000);
    }
}

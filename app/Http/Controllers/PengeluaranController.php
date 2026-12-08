<?php

namespace App\Http\Controllers;

use App\Models\Pengeluaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengeluaranController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'kategori' => ['nullable', 'string', 'max:80'],
            'q' => ['nullable', 'string', 'max:160'],
            'cursor' => ['nullable', 'string', 'max:512'],
        ]);
        [$dari, $sampai] = $this->dateRange($validated);
        $query = Pengeluaran::query()
            ->whereDate('tanggal', '>=', $dari)
            ->whereDate('tanggal', '<=', $sampai)
            ->when($validated['kategori'] ?? null, fn ($builder, string $kategori) => $builder->where('kategori', $kategori))
            ->when($validated['q'] ?? null, function ($builder, string $keyword): void {
                $builder->where(function ($matches) use ($keyword): void {
                    $matches->where('nama', 'like', '%'.$keyword.'%')
                        ->orWhere('catatan', 'like', '%'.$keyword.'%');
                });
            })
            ->orderByDesc('tanggal')
            ->orderByDesc('id');
        $totalFilter = (int) (clone $query)->sum('nominal');
        $page = $query->cursorPaginate(50, ['*'], 'cursor', $validated['cursor'] ?? null);

        return response()->json([
            'pengeluaran' => $page->items(),
            'next_cursor' => $page->nextCursor()?->encode(),
            'kategori' => Pengeluaran::query()->distinct()->orderBy('kategori')->pluck('kategori'),
            'total_filter' => $totalFilter,
            'total_harian' => (int) Pengeluaran::query()->whereDate('tanggal', now(config('app.timezone'))->toDateString())->sum('nominal'),
            'total_bulanan' => (int) Pengeluaran::query()->whereDate('tanggal', '>=', now(config('app.timezone'))->startOfMonth()->toDateString())->whereDate('tanggal', '<=', now(config('app.timezone'))->toDateString())->sum('nominal'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $pengeluaran = Pengeluaran::query()->create($this->validatedData($request));

        return response()->json(['pengeluaran' => $pengeluaran], 201);
    }

    public function update(Request $request, Pengeluaran $pengeluaran): JsonResponse
    {
        $pengeluaran->update($this->validatedData($request));

        return response()->json(['pengeluaran' => $pengeluaran->refresh()]);
    }

    public function destroy(Pengeluaran $pengeluaran): JsonResponse
    {
        $pengeluaran->delete();

        return response()->json([], 204);
    }

    /** @return array{tanggal: string, nama: string, kategori: string, nominal: int, catatan: ?string} */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'nama' => ['required', 'string', 'max:160'],
            'kategori' => ['required', 'string', 'max:80'],
            'nominal' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    /** @param array{dari?: string, sampai?: string} $filters
     * @return array{string, string}
     */
    private function dateRange(array $filters): array
    {
        $today = now(config('app.timezone'))->toDateString();

        return [
            $filters['dari'] ?? now(config('app.timezone'))->startOfMonth()->toDateString(),
            $filters['sampai'] ?? $today,
        ];
    }
}

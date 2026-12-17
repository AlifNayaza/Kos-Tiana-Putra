<?php

namespace Tests\Feature;

use App\Models\CatalogItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesKosFixtures;
use Tests\TestCase;

class DemoDataCommandTest extends TestCase
{
    use RefreshDatabase, CreatesKosFixtures;

    private function prepare(): array
    {
        $this->makeUser('pengelola');
        $this->makeUser('petugas');
        $this->makeTenant();
        $this->makeTenant();

        return [
            $this->makeGalon(['stock' => 10, 'minimum_stock' => 3]),
            $this->makeItem(['name' => 'Nasi Goreng Uji', 'stock' => 8, 'minimum_stock' => 4]),
            $this->makeItem(['name' => 'Kopi Susu Uji', 'category' => 'minuman', 'unit' => 'gelas', 'stock' => 5, 'minimum_stock' => 5]),
        ];
    }

    public function test_demo_data_keeps_stock_consistent_and_creates_bills(): void
    {
        $items = $this->prepare();
        $initial = collect($items)->mapWithKeys(fn ($i) => [$i->id => $i->stock]);

        $this->artisan('data:demo', ['--dari' => '2026-11-01', '--sampai' => '2026-12-17 10:30', '--tanpa-prediksi' => true])
            ->assertSuccessful();

        $this->assertGreaterThan(200, DB::table('orders')->count());
        $this->assertSame(0, DB::table('orders')->where('status', '!=', 'selesai')->count());
        $this->assertSame(0, DB::table('orders')->where('created_at', '>', '2026-12-17 10:30:00')->count());

        foreach (CatalogItem::all() as $item) {
            $this->assertGreaterThanOrEqual(0, $item->stock);
            $in = (int) DB::table('stock_logs')->where('catalog_item_id', $item->id)->where('type', 'in')->sum('quantity');
            $out = (int) DB::table('stock_logs')->where('catalog_item_id', $item->id)->where('type', 'out')->sum('quantity');
            $this->assertSame($initial[$item->id] + $in - $out, $item->stock, "Stok {$item->name} tidak cocok dengan log");
        }

        $this->assertSame(
            (int) DB::table('order_items')->sum('quantity'),
            (int) DB::table('stock_logs')->where('reference_type', 'order')->sum('quantity'),
        );

        // November dan Desember untuk 2 penghuni
        $this->assertSame(4, DB::table('rent_bills')->count());
        $this->assertSame(0, DB::table('rent_bills')->where('status', 'menunggu')->where('due_date', '<', '2026-12-17')->count());
    }

    public function test_refuses_to_fill_a_period_that_already_has_orders(): void
    {
        $this->prepare();
        $args = ['--dari' => '2026-12-10', '--sampai' => '2026-12-17 10:30', '--tanpa-prediksi' => true];

        $this->artisan('data:demo', $args)->assertSuccessful();
        $count = DB::table('orders')->count();

        $this->artisan('data:demo', $args)->assertFailed();
        $this->assertSame($count, DB::table('orders')->count());
    }

    public function test_same_seed_gives_same_data(): void
    {
        $items = $this->prepare();
        $args = ['--dari' => '2026-12-10', '--sampai' => '2026-12-17 10:30', '--tanpa-prediksi' => true];

        $this->artisan('data:demo', $args)->assertSuccessful();
        $first = DB::table('order_items')->orderBy('id')->get(['catalog_item_id', 'quantity'])->toJson();

        DB::table('stock_logs')->delete();
        DB::table('order_items')->delete();
        DB::table('orders')->delete();
        foreach ($items as $item) {
            DB::table('catalog_items')->where('id', $item->id)->update(['stock' => $item->stock]);
        }

        $this->artisan('data:demo', $args)->assertSuccessful();
        $second = DB::table('order_items')->orderBy('id')->get(['catalog_item_id', 'quantity'])->toJson();

        $this->assertSame($first, $second);
    }
}

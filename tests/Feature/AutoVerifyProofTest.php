<?php

namespace Tests\Feature;

use App\Models\RentBill;
use App\Models\User;
use App\Services\ProofReader;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesKosFixtures;
use Tests\TestCase;

/** Teks foto diganti dengan data uji, sehingga aturan diuji tanpa menjalankan Python. */
class AutoVerifyProofTest extends TestCase
{
    use RefreshDatabase, CreatesKosFixtures;

    private User $tenant;

    private RentBill $bill;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Carbon::setTestNow('2026-12-23 10:30:00');
        config([
            'kos.auto_verify.enabled' => true,
            'kos.payment.account_no' => '7700-8899-21',
            'kos.payment.account_name' => 'H. Tiana Sutisna',
            'kos.payment.qris_name' => 'KOS TIANA PUTRA 1',
        ]);
        $this->tenant = $this->makeTenant();
        $this->bill = $this->makeBill($this->tenant, ['amount' => 1150000, 'due_date' => '2026-12-10', 'status' => 'menunggak']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private static function lines(array $replace = []): array
    {
        return array_values(array_filter($replace + [
            'judul' => 'Transfer Berhasil', 'tanggal' => 'Tanggal  23Desember202610:21', 'rek' => 'Rekening tujuan  7700889921',
            'nama' => 'Nama penerima  H.TIANA SUTISNA', 'nominal' => 'Nominal  Rp 1.150.000', 'ref' => 'No.Referensi  261223102145',
        ]));
    }

    private function upload(?array $lines, ?RentBill $bill = null, ?User $as = null, string $method = 'Transfer BCA', int $size = 200)
    {
        $this->mock(ProofReader::class, fn ($m) => $m->shouldReceive('read')->andReturn($lines));

        return $this->actingAs($as ?? $this->tenant)->post(
            route('penghuni.tagihan.upload_proof', ($bill ?? $this->bill)->id),
            ['payment_method' => $method, 'payment_proof' => UploadedFile::fake()->image('bukti.jpg', $size, 200)],
        );
    }

    private function failed(): array
    {
        return array_column(array_filter($this->bill->fresh()->proof_checks, fn ($c) => !$c['ok']), 'key');
    }

    public static function acceptedProofs(): array
    {
        return [
            'lengkap' => [self::lines()],
            'nominal pakai desimal' => [self::lines(['nominal' => 'Rp1.150.000,00'])],
            'nominal gaya Inggris' => [self::lines(['nominal' => 'IDR 1,150,000.00'])],
            'ada biaya admin' => [self::lines(['nominal' => 'Nominal Rp 1.150.000 Admin Rp 2.500 Total Rp 1.152.500'])],
            'm-BCA tanpa tahun dan tanpa referensi' => [['m-Transfer', 'BERHASIL', '23/12 10:21:45', 'Ke 7700889921', 'H TIANA SUTISNA', 'Rp 1.150.000,00']],
            'QRIS' => [['Pembayaran sukses', 'KOS TIANA PUTRA 1', '2026-12-23 10:21', 'Rp 1.150.000', 'RRN', '635710214512']],
            'dibayar sebelum jatuh tempo' => [self::lines(['tanggal' => '01 Des 2026'])],
        ];
    }

    #[DataProvider('acceptedProofs')]
    public function test_matching_proof_is_paid_without_pengelola(array $lines): void
    {
        $this->makeUser('pengelola');
        $this->upload($lines)->assertRedirect(route('penghuni.tagihan', ['bill' => $this->bill->id]))->assertSessionHas('success');

        $bill = $this->bill->fresh();
        $this->assertSame([], $this->failed());
        $this->assertSame('lunas', $bill->status);
        $this->assertTrue($bill->auto_verified);
        $this->assertNull($bill->confirmed_by);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->tenant->id, 'title' => 'Pembayaran Sewa Terverifikasi Lunas!']);
    }

    public static function rejectedProofs(): array
    {
        return [
            'nominal kurang' => [self::lines(['nominal' => 'Nominal Rp 150.000']), 'nominal'],
            'nominal menempel angka lain' => [self::lines(['nominal' => 'Nominal Rp 11.150.000']), 'nominal'],
            'penerima lain' => [self::lines(['rek' => 'Rekening tujuan 1234567890', 'nama' => 'BUDI']), 'penerima'],
            'tanggal lama' => [self::lines(['tanggal' => '23 Oktober 2026']), 'tanggal'],
            'tanggal di masa depan' => [self::lines(['tanggal' => '25 Desember 2026']), 'tanggal'],
            'masih diproses' => [self::lines(['judul' => 'Transfer sedang diproses']), 'status'],
            'tanpa referensi' => [self::lines(['ref' => null]), 'referensi'],
        ];
    }

    #[DataProvider('rejectedProofs')]
    public function test_doubtful_proof_goes_to_pengelola_with_the_reason(array $lines, string $expected): void
    {
        $pengelola = $this->makeUser('pengelola');
        $this->upload($lines);

        $this->assertSame([$expected], $this->failed());
        $this->assertSame('menunggu_verifikasi', $this->bill->fresh()->effective_status);
        $this->assertDatabaseHas('notifications', ['user_id' => $pengelola->id, 'type' => 'rent']);
        $this->actingAs($pengelola)->get(route('pengelola.tagihan.index', ['status' => 'periksa']))
            ->assertOk()->assertSee($this->bill->bill_code);
    }

    public function test_unreadable_photo_goes_to_pengelola(): void
    {
        $this->upload(null);
        $this->assertSame('menunggu_verifikasi', $this->bill->fresh()->effective_status);
        $this->assertSame(['terbaca'], $this->failed());
    }

    public function test_same_reference_or_same_photo_cannot_pay_two_bills(): void
    {
        $this->upload(self::lines());
        $other = $this->makeTenant();

        $second = $this->makeBill($other, ['amount' => 1150000, 'due_date' => '2026-12-10']);
        $this->upload(self::lines(), $second, $other, size: 300); // foto berbeda, nomor referensi sama
        $this->assertSame('menunggu', $second->fresh()->status);

        $third = $this->makeBill($other, ['amount' => 1150000, 'due_date' => '2026-12-10', 'month' => 1]);
        $this->upload(self::lines(['ref' => 'No. Referensi 999988887777']), $third, $other); // foto sama persis
        $this->assertSame('menunggu', $third->fresh()->status);
    }

    public function test_cash_and_disabled_feature_never_read_the_photo(): void
    {
        $this->mock(ProofReader::class, fn ($m) => $m->shouldNotReceive('read'));
        $send = fn ($method) => $this->actingAs($this->tenant)->post(route('penghuni.tagihan.upload_proof', $this->bill->id), [
            'payment_method' => $method, 'payment_proof' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $send('Tunai / Cash');
        config(['kos.auto_verify.enabled' => false]);
        $send('QRIS');

        $this->assertSame('menunggu_verifikasi', $this->bill->fresh()->effective_status);
    }

    public function test_sample_image_is_refused_outside_demo_mode(): void
    {
        config(['kos.demo_login' => false]);
        $this->upload(['CONTOH - BUKAN BUKTIASLI', ...self::lines()]);
        $this->assertSame(['status'], $this->failed());
    }

    public function test_pengelola_can_revoke_and_the_same_proof_does_not_pass_again(): void
    {
        $pengelola = $this->makeUser('pengelola');
        $this->upload(self::lines());

        $this->actingAs($this->tenant)->post(route('pengelola.tagihan.revoke', $this->bill))->assertRedirect(route('penghuni.beranda'));
        $this->assertSame('lunas', $this->bill->fresh()->status);
        $this->actingAs($pengelola)->post(route('pengelola.tagihan.revoke', $this->bill))->assertSessionHas('warning');
        $this->assertSame('menunggak', $this->bill->fresh()->status);

        $this->upload(self::lines());
        $this->assertSame('menunggak', $this->bill->fresh()->status);

        // Setelah dikonfirmasi manual, tidak ada lagi yang bisa dibatalkan lewat jalur otomatis.
        $this->actingAs($pengelola)->post(route('pengelola.tagihan.confirm', $this->bill));
        $this->post(route('pengelola.tagihan.revoke', $this->bill))->assertSessionHas('info');
        $this->assertSame('lunas', $this->bill->fresh()->status);
    }

    public function test_pengelola_is_told_when_a_bill_is_paid_automatically(): void
    {
        $pengelola = $this->makeUser('pengelola');

        $this->upload(self::lines())->assertRedirect(route('penghuni.tagihan', ['bill' => $this->bill->id]));

        $this->assertDatabaseHas('notifications', ['user_id' => $pengelola->id, 'type' => 'rent']);
        $this->assertStringContainsString('lunas otomatis', \DB::table('notifications')->where('user_id', $pengelola->id)->value('title'));
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rent_bills', function (Blueprint $table) {
            $table->char('proof_hash', 64)->nullable()->index()->after('payment_proof'); // sidik jari berkas bukti (SHA-256)
            $table->string('proof_reference', 80)->nullable()->index()->after('proof_hash'); // nomor referensi yang terbaca
            $table->json('proof_check')->nullable()->after('proof_reference'); // hasil tiap pemeriksaan otomatis
            $table->boolean('auto_verified')->default(false)->after('proof_check'); // lunas tanpa konfirmasi manual
        });
    }

    public function down(): void
    {
        Schema::table('rent_bills', function (Blueprint $table) {
            $table->dropIndex(['proof_hash']);
            $table->dropIndex(['proof_reference']);
            $table->dropColumn(['proof_hash', 'proof_reference', 'proof_check', 'auto_verified']);
        });
    }
};

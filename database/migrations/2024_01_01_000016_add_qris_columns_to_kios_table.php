<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan kolom pengaturan QRIS per kios pada tabel kios.
     */
    public function up(): void
    {
        Schema::table('kios', function (Blueprint $table) {
            if (! Schema::hasColumn('kios', 'qris_payload')) {
                $table->text('qris_payload')->nullable()->after('no_telepon');
            }
            if (! Schema::hasColumn('kios', 'qris_merchant_name')) {
                $table->string('qris_merchant_name', 150)->nullable()->after('qris_payload');
            }
            if (! Schema::hasColumn('kios', 'qris_image_path')) {
                $table->string('qris_image_path', 255)->nullable()->after('qris_merchant_name');
            }
        });
    }

    /**
     * Batalkan penambahan kolom QRIS pada tabel kios.
     */
    public function down(): void
    {
        Schema::table('kios', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['qris_payload', 'qris_merchant_name', 'qris_image_path'],
                fn (string $col) => Schema::hasColumn('kios', $col)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};

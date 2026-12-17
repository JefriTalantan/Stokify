<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tambah kolom langganan pada tabel kios
        Schema::table('kios', function (Blueprint $table) {
            if (! Schema::hasColumn('kios', 'tipe_langganan')) {
                $table->string('tipe_langganan', 30)->default('unlimited')->after('status');
            }
            if (! Schema::hasColumn('kios', 'langganan_berakhir_pada')) {
                $table->dateTime('langganan_berakhir_pada')->nullable()->after('tipe_langganan');
            }
        });

        // 2. Tambah penanda Super Admin pada tabel users
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'is_superadmin')) {
                $table->boolean('is_superadmin')->default(false)->after('is_aktif');
            }
        });

        // 3. Tabel pengaturan global langganan & QRIS Super Admin
        if (! Schema::hasTable('pengaturan_langganan')) {
            Schema::create('pengaturan_langganan', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('hari_trial')->default(7);
                $table->unsignedBigInteger('harga_1_bulan')->default(35000);
                $table->unsignedBigInteger('harga_6_bulan')->default(159000);
                $table->unsignedBigInteger('harga_1_tahun')->default(299000);
                $table->text('qris_payload')->nullable();
                $table->string('qris_image_path')->nullable();
                $table->string('qris_merchant_name')->nullable();
                $table->string('nama_bank', 100)->nullable();
                $table->string('nomor_rekening', 100)->nullable();
                $table->string('atas_nama_rekening', 150)->nullable();
                $table->string('email_admin', 150)->default('stokify.app27@gmail.com');
                $table->timestamps();
            });
        }

        // 4. Tabel tagihan langganan per kios (tenant table)
        if (! Schema::hasTable('tagihan_langganan')) {
            Schema::create('tagihan_langganan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kios_id')->constrained('kios')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('nomor_tagihan', 50)->unique();
                $table->string('paket', 30);
                $table->string('nama_paket', 100);
                $table->unsignedInteger('durasi_hari');
                $table->unsignedBigInteger('harga_dasar');
                $table->unsignedSmallInteger('kode_unik');
                $table->unsignedBigInteger('total_bayar');
                $table->text('qris_dinamis')->nullable();
                $table->string('bukti_bayar')->nullable();
                $table->string('bukti_hash', 64)->nullable()->index();
                $table->string('status', 40)->default('menunggu_pembayaran')->index();
                $table->string('catatan_admin', 255)->nullable();
                $table->dateTime('diunggah_pada')->nullable();
                $table->dateTime('diverifikasi_pada')->nullable();
                $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['kios_id', 'status']);
            });
        }

        // 5. Pastikan akun resmi pemilik aplikasi (stokify.app27@gmail.com) otomatis menjadi Super Admin & Gratis Selamanya
        $ownerUsers = DB::table('users')
            ->whereRaw('LOWER(email) = ?', ['stokify.app27@gmail.com'])
            ->get();

        foreach ($ownerUsers as $owner) {
            DB::table('users')->where('id', $owner->id)->update(['is_superadmin' => true]);
            DB::table('kios')->where('id', $owner->kios_id)->update([
                'tipe_langganan' => 'unlimited',
                'langganan_berakhir_pada' => null,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tagihan_langganan');
        Schema::dropIfExists('pengaturan_langganan');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'is_superadmin')) {
                $table->dropColumn('is_superadmin');
            }
        });

        Schema::table('kios', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('kios', 'tipe_langganan')) {
                $cols[] = 'tipe_langganan';
            }
            if (Schema::hasColumn('kios', 'langganan_berakhir_pada')) {
                $cols[] = 'langganan_berakhir_pada';
            }
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

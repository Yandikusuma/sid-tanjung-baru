<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_surat', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pengajuan', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('penduduk_id')->constrained('penduduk')->restrictOnDelete();
            $table->foreignId('jenis_surat_id')->constrained('jenis_surat')->restrictOnDelete();
            $table->text('keperluan');
            $table->json('data_isian');
            $table->enum('status', [
                'menunggu_verifikasi',
                'perlu_perbaikan',
                'menunggu_persetujuan',
                'disetujui',
                'ditolak',
            ])->default('menunggu_verifikasi')->index();
            $table->text('catatan_staf')->nullable();
            $table->text('catatan_kades')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_at')->nullable();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('disetujui_at')->nullable();
            $table->string('nomor_surat', 120)->nullable()->unique();
            $table->char('qr_token', 36)->nullable()->unique();
            $table->string('kode_cetak', 10)->nullable()->unique();
            $table->string('file_pdf_path', 255)->nullable();
            $table->unsignedInteger('dicetak_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_surat');
    }
};

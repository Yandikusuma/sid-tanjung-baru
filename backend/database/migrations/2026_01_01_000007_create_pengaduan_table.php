<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaduan', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pengaduan', 30)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('kategori', 60)->index();
            $table->string('judul', 160);
            $table->text('deskripsi');
            $table->string('lokasi', 255);
            $table->string('rt', 5)->nullable();
            $table->string('dusun', 60)->nullable();
            $table->string('foto_awal_path', 255)->nullable();
            $table->enum('status', ['baru', 'didisposisikan', 'diproses', 'selesai', 'ditolak'])->default('baru')->index();
            $table->foreignId('ditugaskan_ke')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('didisposisikan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('didisposisikan_at')->nullable();
            $table->text('catatan_disposisi')->nullable();
            $table->text('catatan_penolakan')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();

            $table->index('ditugaskan_ke');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaduan');
    }
};

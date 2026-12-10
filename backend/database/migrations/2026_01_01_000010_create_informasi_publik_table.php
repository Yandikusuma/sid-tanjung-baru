<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('informasi_publik', function (Blueprint $table) {
            $table->id();
            $table->string('judul', 200);
            $table->string('slug', 220)->unique();
            $table->enum('kategori', ['berita', 'pengumuman', 'kegiatan', 'agenda', 'layanan'])->index();
            $table->text('ringkasan')->nullable();
            $table->longText('konten');
            $table->string('gambar_path', 255)->nullable();
            $table->enum('status', ['draft', 'terbit', 'arsip'])->default('terbit')->index();
            $table->date('tanggal_kegiatan')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->foreignId('penulis_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('informasi_publik');
    }
};

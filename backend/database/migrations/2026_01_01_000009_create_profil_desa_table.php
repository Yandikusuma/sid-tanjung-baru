<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profil_desa', function (Blueprint $table) {
            $table->id();
            $table->string('nama_desa', 120);
            $table->string('kode_desa', 30)->nullable();
            $table->string('kecamatan', 100);
            $table->string('kabupaten', 100);
            $table->string('provinsi', 100);
            $table->string('kode_pos', 10)->nullable();
            $table->text('alamat_kantor');
            $table->string('telepon', 30)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('jam_pelayanan', 160)->nullable();
            $table->string('nama_kepala_desa', 150);
            $table->string('nip_kepala_desa', 40)->nullable();
            $table->text('visi')->nullable();
            $table->text('misi')->nullable();
            $table->text('sejarah')->nullable();
            $table->string('luas_wilayah', 60)->nullable();
            $table->json('batas_wilayah')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profil_desa');
    }
};

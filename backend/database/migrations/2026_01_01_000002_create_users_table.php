<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penduduk_id')->nullable()->unique()->constrained('penduduk')->nullOnDelete();
            $table->string('nama', 150);
            $table->char('nik', 16)->nullable()->unique();
            $table->string('email', 150)->unique();
            $table->string('no_hp', 20)->nullable();
            $table->string('password', 255);
            $table->enum('role', ['masyarakat', 'rt_kadus', 'staf_desa', 'kepala_desa'])->index();
            $table->string('wilayah_rt', 5)->nullable();
            $table->string('wilayah_dusun', 60)->nullable();
            $table->enum('status_akun', ['menunggu', 'aktif', 'nonaktif'])->default('menunggu')->index();
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};

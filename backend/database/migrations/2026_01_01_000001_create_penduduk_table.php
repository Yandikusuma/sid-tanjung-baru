<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penduduk', function (Blueprint $table) {
            $table->id();
            $table->char('nik', 16)->unique();
            $table->char('no_kk', 16)->index();
            $table->string('nama_lengkap', 150);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->string('tempat_lahir', 100);
            $table->date('tanggal_lahir');
            $table->string('agama', 30);
            $table->string('status_perkawinan', 40);
            $table->string('pekerjaan', 100)->nullable();
            $table->string('pendidikan', 80)->nullable();
            $table->text('alamat');
            $table->string('rt', 5)->index();
            $table->string('rw', 5)->nullable();
            $table->string('dusun', 60)->index();
            $table->enum('status_penduduk', ['aktif', 'pindah', 'meninggal'])->default('aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penduduk');
    }
};

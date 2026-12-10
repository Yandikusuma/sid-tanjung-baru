<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggaran_desa', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->index();
            $table->enum('jenis', ['pendapatan', 'belanja', 'pembiayaan'])->index();
            $table->string('bidang', 150);
            $table->string('uraian', 255);
            $table->decimal('anggaran', 15, 2);
            $table->decimal('realisasi', 15, 2)->default(0.00);
            $table->string('sumber_dana', 100)->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anggaran_desa');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_surat', function (Blueprint $table): void {
            if (! Schema::hasColumn('pengajuan_surat', 'dicetak_pada')) {
                $table->timestamp('dicetak_pada')->nullable()->after('dicetak_count');
            }

            if (! Schema::hasColumn('pengajuan_surat', 'dicetak_oleh')) {
                $table->foreignId('dicetak_oleh')
                    ->nullable()
                    ->after('dicetak_pada')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('pengajuan_surat', 'jumlah_cetak')) {
                $table->unsignedInteger('jumlah_cetak')->default(0)->after('dicetak_oleh');
            }
        });

        if (Schema::hasColumn('pengajuan_surat', 'dicetak_count') && Schema::hasColumn('pengajuan_surat', 'jumlah_cetak')) {
            DB::table('pengajuan_surat')
                ->where('dicetak_count', '>', 0)
                ->where('jumlah_cetak', 0)
                ->update(['jumlah_cetak' => DB::raw('dicetak_count')]);
        }
    }

    public function down(): void
    {
        $driver = Schema::getConnection()->getDriverName();

        Schema::table('pengajuan_surat', function (Blueprint $table) use ($driver): void {
            if (Schema::hasColumn('pengajuan_surat', 'dicetak_oleh') && $driver !== 'sqlite') {
                $table->dropForeign(['dicetak_oleh']);
            }

            $columns = [];
            foreach (['jumlah_cetak', 'dicetak_oleh', 'dicetak_pada'] as $column) {
                if (Schema::hasColumn('pengajuan_surat', $column)) {
                    $columns[] = $column;
                }
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};

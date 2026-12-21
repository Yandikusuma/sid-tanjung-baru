<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = Schema::hasTable('masyarakat') ? 'masyarakat' : 'penduduk';

        Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
            if (! Schema::hasColumn($tableName, 'kel_desa')) {
                $table->string('kel_desa', 100)->default('Tanjung Baru')->after('rw');
            }

            if (! Schema::hasColumn($tableName, 'kewarganegaraan')) {
                $table->string('kewarganegaraan', 20)->default('WNI')->after('pekerjaan');
            }
        });

        DB::table($tableName)
            ->whereNull('kel_desa')
            ->orWhere('kel_desa', '')
            ->update(['kel_desa' => 'Tanjung Baru']);

        DB::table($tableName)
            ->whereNull('kewarganegaraan')
            ->orWhere('kewarganegaraan', '')
            ->update(['kewarganegaraan' => 'WNI']);
    }

    public function down(): void
    {
        $tableName = Schema::hasTable('masyarakat') ? 'masyarakat' : 'penduduk';

        Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
            $columns = [];
            if (Schema::hasColumn($tableName, 'kel_desa')) {
                $columns[] = 'kel_desa';
            }
            if (Schema::hasColumn($tableName, 'kewarganegaraan')) {
                $columns[] = 'kewarganegaraan';
            }
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};

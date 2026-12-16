<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $isSqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        if ($isSqlite) {
            Schema::disableForeignKeyConstraints();

            Schema::table('users', function (Blueprint $table): void {
                $table->dropUnique(['penduduk_id']);
            });

            Schema::rename('penduduk', 'masyarakat');

            Schema::table('users', function (Blueprint $table): void {
                $table->renameColumn('penduduk_id', 'masyarakat_id');
            });

            Schema::table('users', function (Blueprint $table): void {
                $table->unique('masyarakat_id');
            });

            Schema::table('pengajuan_surat', function (Blueprint $table): void {
                $table->renameColumn('penduduk_id', 'masyarakat_id');
            });

            Schema::enableForeignKeyConstraints();

            return;
        }

        // MySQL / MariaDB: lepas FK & index lama secara rapi, rename tabel & kolom, lalu pasang FK baru.
        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['penduduk_id']);
            $table->dropUnique(['penduduk_id']);
        });

        Schema::table('pengajuan_surat', function (Blueprint $table): void {
            $table->dropForeign(['penduduk_id']);
            $table->dropIndex('pengajuan_surat_penduduk_id_foreign');
        });

        Schema::rename('penduduk', 'masyarakat');

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('penduduk_id', 'masyarakat_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unique('masyarakat_id');
            $table->foreign('masyarakat_id')
                ->references('id')
                ->on('masyarakat')
                ->nullOnDelete();
        });

        Schema::table('pengajuan_surat', function (Blueprint $table): void {
            $table->renameColumn('penduduk_id', 'masyarakat_id');
        });

        Schema::table('pengajuan_surat', function (Blueprint $table): void {
            $table->foreign('masyarakat_id')
                ->references('id')
                ->on('masyarakat')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        $isSqlite = Schema::getConnection()->getDriverName() === 'sqlite';

        if ($isSqlite) {
            Schema::disableForeignKeyConstraints();

            Schema::table('users', function (Blueprint $table): void {
                $table->dropUnique(['masyarakat_id']);
            });

            Schema::rename('masyarakat', 'penduduk');

            Schema::table('users', function (Blueprint $table): void {
                $table->renameColumn('masyarakat_id', 'penduduk_id');
            });

            Schema::table('users', function (Blueprint $table): void {
                $table->unique('penduduk_id');
            });

            Schema::table('pengajuan_surat', function (Blueprint $table): void {
                $table->renameColumn('masyarakat_id', 'penduduk_id');
            });

            Schema::enableForeignKeyConstraints();

            return;
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign(['masyarakat_id']);
            $table->dropUnique(['masyarakat_id']);
        });

        Schema::table('pengajuan_surat', function (Blueprint $table): void {
            $table->dropForeign(['masyarakat_id']);
            $table->dropIndex('pengajuan_surat_masyarakat_id_foreign');
        });

        Schema::rename('masyarakat', 'penduduk');

        Schema::table('users', function (Blueprint $table): void {
            $table->renameColumn('masyarakat_id', 'penduduk_id');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unique('penduduk_id');
            $table->foreign('penduduk_id')
                ->references('id')
                ->on('penduduk')
                ->nullOnDelete();
        });

        Schema::table('pengajuan_surat', function (Blueprint $table): void {
            $table->renameColumn('masyarakat_id', 'penduduk_id');
        });

        Schema::table('pengajuan_surat', function (Blueprint $table): void {
            $table->foreign('penduduk_id')
                ->references('id')
                ->on('penduduk')
                ->restrictOnDelete();
        });
    }
};

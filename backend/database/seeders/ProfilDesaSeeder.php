<?php

namespace Database\Seeders;

use App\Models\ProfilDesa;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProfilDesaSeeder extends Seeder
{
    public function run(): void
    {
        $staf = User::where('email', 'staf@tanjungbaru.test')->first();

        ProfilDesa::updateOrCreate(
            ['nama_desa' => 'Desa Tanjung Baru'],
            [
                'kode_desa' => '15.05.10.2007',
                'kecamatan' => 'Bahar Selatan',
                'kabupaten' => 'Muaro Jambi',
                'provinsi' => 'Jambi',
                'kode_pos' => '36365',
                'alamat_kantor' => '[DATA SIMULASI] Jl. Poros Desa Tanjung Baru No. 01, Kecamatan Bahar Selatan, Kabupaten Muaro Jambi, Provinsi Jambi',
                'telepon' => '(0741) 000000 [DATA SIMULASI]',
                'email' => 'kantordesa@tanjungbaru.test',
                'jam_pelayanan' => '[DATA SIMULASI] Senin – Kamis: 08.00–15.00 WIB, Jumat: 08.00–11.30 WIB',
                'nama_kepala_desa' => 'H. Hendra Wijaya [DATA SIMULASI]',
                'nip_kepala_desa' => null,
                'visi' => '[DATA SIMULASI] Mewujudkan Desa Tanjung Baru yang transparan, tertib administrasi, mandiri, dan melayani masyarakat secara cepat dan akuntabel.',
                'misi' => "[DATA SIMULASI]\n1. Meningkatkan mutu pelayanan administrasi kependudukan dan persuratan desa berbasis digital.\n2. Mempercepat tindak lanjut aspirasi dan pengaduan masyarakat bersama RT dan Kepala Dusun.\n3. Mewujudkan keterbukaan informasi publik dan transparansi pengelolaan APBDes.",
                'sejarah' => '[DATA SIMULASI] Desa Tanjung Baru merupakan salah satu desa di wilayah Kecamatan Bahar Selatan, Kabupaten Muaro Jambi, Provinsi Jambi. Uraian ini adalah data contoh yang dapat diperbarui oleh Staf Desa melalui Web Portal Admin.',
                'luas_wilayah' => '1.450 Ha [DATA SIMULASI]',
                'batas_wilayah' => [
                    'utara' => '[DATA SIMULASI] Wilayah Desa Tetangga Utara',
                    'selatan' => '[DATA SIMULASI] Wilayah Desa Tetangga Selatan',
                    'timur' => '[DATA SIMULASI] Wilayah Desa Tetangga Timur',
                    'barat' => '[DATA SIMULASI] Wilayah Desa Tetangga Barat',
                ],
                'updated_by' => $staf?->id,
                'updated_at' => now(),
            ]
        );
    }
}

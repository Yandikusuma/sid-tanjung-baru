<?php

namespace App\Services;

use App\Models\PengajuanSurat;
use App\Models\ProfilDesa;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Str;

class QrVerificationService
{
    public const QR_PREFIX = 'SIDTB:';

    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Bentuk payload QR portabel tanpa IP lokal sementara.
     */
    public function buildPayload(string $qrToken): string
    {
        return self::QR_PREFIX.$qrToken;
    }

    /**
     * Hasilkan UUID v4 unik untuk kolom qr_token.
     */
    public function generateQrToken(): string
    {
        return (string) Str::uuid();
    }

    /**
     * Hasilkan kode cetak unik 6 karakter alfanumerik berformat TB-XXXXXX.
     */
    public function generateUniqueKodeCetak(): string
    {
        $alphabetLength = strlen(self::CODE_ALPHABET);

        for ($attempt = 0; $attempt < 30; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= self::CODE_ALPHABET[random_int(0, $alphabetLength - 1)];
            }

            $code = 'TB-'.$suffix;
            $normalized = str_replace('-', '', $code);

            $exists = PengajuanSurat::where('kode_cetak', $code)
                ->orWhereRaw("REPLACE(UPPER(kode_cetak), '-', '') = ?", [$normalized])
                ->exists();

            if (! $exists) {
                return $code;
            }
        }

        return 'TB-'.strtoupper(Str::random(6));
    }

    /**
     * Render QR Code sebagai SVG data URI base64 (untuk DomPDF & img tag, tanpa imagick).
     */
    public function renderSvgDataUri(string $qrToken): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'outputBase64' => true,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render($this->buildPayload($qrToken));
    }

    /**
     * Render QR Code sebagai markup SVG inline (untuk Blade view).
     */
    public function renderInlineSvg(string $qrToken): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'outputBase64' => false,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        $svg = (new QRCode($options))->render($this->buildPayload($qrToken));

        return trim((string) preg_replace('/^<\?xml[^>]*\?>\s*/i', '', $svg));
    }

    /**
     * Masking NIK untuk verifikasi publik (contoh: 1505000000000003 -> 1505********0003).
     */
    public function maskNik(?string $nik): string
    {
        if (empty($nik)) {
            return '****************';
        }

        $clean = preg_replace('/\s+/', '', $nik) ?? $nik;
        $length = strlen($clean);

        if ($length <= 8) {
            return str_repeat('*', $length);
        }

        return substr($clean, 0, 4).str_repeat('*', $length - 8).substr($clean, -4);
    }

    /**
     * Masking nama pemohon untuk verifikasi publik (contoh: Budi Santoso -> B*** S******).
     */
    public function maskName(?string $name): string
    {
        if (empty($name)) {
            return '-';
        }

        $clean = trim((string) preg_replace('/\[DATA SIMULASI\]/i', '', $name));
        if ($clean === '') {
            return '-';
        }

        $words = preg_split('/\s+/', $clean) ?: [];
        $masked = array_map(function (string $word): string {
            $len = mb_strlen($word);
            if ($len <= 1) {
                return $word;
            }

            return mb_substr($word, 0, 1).str_repeat('*', min($len - 1, 6));
        }, $words);

        return implode(' ', $masked);
    }

    /**
     * Cari surat berstatus disetujui berdasarkan qr_token, payload SIDTB:{uuid}, atau kode_cetak.
     */
    public function findApprovedByCode(string $rawCode): ?PengajuanSurat
    {
        $trimmed = trim($rawCode);
        if ($trimmed === '') {
            return null;
        }

        $withoutPrefix = preg_replace('/^SIDTB:/i', '', $trimmed) ?? $trimmed;
        $withoutPrefix = trim($withoutPrefix);

        if ($withoutPrefix === '') {
            return null;
        }

        $upperNoHyphen = strtoupper(str_replace(['-', ' '], '', $withoutPrefix));

        return PengajuanSurat::with(['jenisSurat', 'masyarakat', 'user', 'verifikator', 'penyetuju'])
            ->where('status', PengajuanSurat::STATUS_DISETUJUI)
            ->where(function ($query) use ($withoutPrefix, $upperNoHyphen): void {
                $query->where('qr_token', $withoutPrefix)
                    ->orWhereRaw('UPPER(kode_cetak) = ?', [strtoupper($withoutPrefix)])
                    ->orWhereRaw("REPLACE(UPPER(kode_cetak), '-', '') = ?", [$upperNoHyphen]);
            })
            ->first();
    }

    /**
     * Cari surat disetujui untuk loket Cetak Cepat Staf Desa.
     */
    public function findApprovedForFastPrint(string $rawCode): ?PengajuanSurat
    {
        return $this->findApprovedByCode($rawCode);
    }

    /**
     * Verifikasi keaslian dokumen publik dengan masking NIK dan nama pemohon.
     *
     * @return array<string, mixed>
     */
    public function verifyDocument(string $rawCode): array
    {
        $surat = $this->findApprovedByCode($rawCode);

        if (! $surat) {
            return [
                'valid' => false,
                'message' => 'Dokumen tidak ditemukan atau belum berstatus disetujui pada sistem Pemerintah Desa Tanjung Baru.',
                'dokumen' => null,
            ];
        }

        $profil = ProfilDesa::first();
        $namaAsli = $surat->masyarakat?->nama_lengkap ?? $surat->user?->nama;
        $nikAsli = $surat->masyarakat?->nik ?? $surat->user?->nik;

        return [
            'valid' => true,
            'message' => 'Dokumen resmi terverifikasi sah dan terdaftar di Pemerintah Desa Tanjung Baru.',
            'dokumen' => [
                'status' => $surat->status,
                'nomor_surat' => $surat->nomor_surat,
                'kode_cetak' => $surat->kode_cetak,
                'kode_surat' => $surat->jenisSurat?->kode,
                'nama_surat' => $surat->jenisSurat?->nama,
                'nama_pemohon_masked' => $this->maskName($namaAsli),
                'nik_masked' => $this->maskNik($nikAsli),
                'tanggal_terbit' => $surat->disetujui_at,
                'penandatangan_jabatan' => 'Kepala Desa Tanjung Baru',
                'penandatangan_nama' => $profil?->nama_kepala_desa ?? $surat->penyetuju?->nama ?? 'Kepala Desa Tanjung Baru',
                'instansi' => 'Pemerintah Desa Tanjung Baru, Kec. Bahar Selatan, Kab. Muaro Jambi',
            ],
        ];
    }
}

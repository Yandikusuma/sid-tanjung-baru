// Model domain lengkap yang dipetakan 1-ke-1 dengan Laravel API Resources Wave 5.

class ProfilDesaModel {
  const ProfilDesaModel({
    required this.id,
    required this.namaDesa,
    this.kodeDesa,
    required this.kecamatan,
    required this.kabupaten,
    required this.provinsi,
    this.kodePos,
    this.alamatKantor,
    this.telepon,
    this.email,
    this.jamPelayanan,
    this.namaKepalaDesa,
    this.nipKepalaDesa,
    this.visi,
    this.misi,
    this.sejarah,
    this.luasWilayah,
    this.batasWilayah = const <String, String>{},
    this.updatedAt,
  });

  final int id;
  final String namaDesa;
  final String? kodeDesa;
  final String kecamatan;
  final String kabupaten;
  final String provinsi;
  final String? kodePos;
  final String? alamatKantor;
  final String? telepon;
  final String? email;
  final String? jamPelayanan;
  final String? namaKepalaDesa;
  final String? nipKepalaDesa;
  final String? visi;
  final String? misi;
  final String? sejarah;
  final String? luasWilayah;
  final Map<String, String> batasWilayah;
  final String? updatedAt;

  factory ProfilDesaModel.fromJson(Map<String, dynamic> json) {
    final Map<String, String> batas = <String, String>{};
    if (json['batas_wilayah'] is Map) {
      (json['batas_wilayah'] as Map).forEach((k, v) {
        if (v != null && v.toString().trim().isNotEmpty) {
          batas[k.toString()] = v.toString().trim();
        }
      });
    }

    return ProfilDesaModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      namaDesa: (json['nama_desa'] ?? 'Desa Tanjung Baru').toString(),
      kodeDesa: json['kode_desa']?.toString(),
      kecamatan: (json['kecamatan'] ?? 'Bahar Selatan').toString(),
      kabupaten: (json['kabupaten'] ?? 'Muaro Jambi').toString(),
      provinsi: (json['provinsi'] ?? 'Jambi').toString(),
      kodePos: json['kode_pos']?.toString(),
      alamatKantor: json['alamat_kantor']?.toString(),
      telepon: json['telepon']?.toString(),
      email: json['email']?.toString(),
      jamPelayanan: json['jam_pelayanan']?.toString(),
      namaKepalaDesa: json['nama_kepala_desa']?.toString(),
      nipKepalaDesa: json['nip_kepala_desa']?.toString(),
      visi: json['visi']?.toString(),
      misi: json['misi']?.toString(),
      sejarah: json['sejarah']?.toString(),
      luasWilayah: json['luas_wilayah']?.toString(),
      batasWilayah: batas,
      updatedAt: json['updated_at']?.toString(),
    );
  }
}

class InformasiPublikModel {
  const InformasiPublikModel({
    required this.id,
    required this.judul,
    required this.slug,
    required this.kategori,
    this.ringkasan,
    required this.konten,
    this.gambarUrl,
    required this.status,
    this.tanggalKegiatan,
    this.publishedAt,
    this.penulisNama,
    this.createdAt,
  });

  final int id;
  final String judul;
  final String slug;
  final String kategori;
  final String? ringkasan;
  final String konten;
  final String? gambarUrl;
  final String status;
  final String? tanggalKegiatan;
  final String? publishedAt;
  final String? penulisNama;
  final String? createdAt;

  String get kategoriLabel => switch (kategori.toLowerCase()) {
        'berita' => 'Berita',
        'pengumuman' => 'Pengumuman',
        'kegiatan' => 'Kegiatan',
        'agenda' => 'Agenda',
        'layanan' => 'Layanan',
        _ => kategori,
      };

  factory InformasiPublikModel.fromJson(Map<String, dynamic> json) {
    return InformasiPublikModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      judul: (json['judul'] ?? '').toString(),
      slug: (json['slug'] ?? '').toString(),
      kategori: (json['kategori'] ?? 'berita').toString(),
      ringkasan: json['ringkasan']?.toString(),
      konten: (json['konten'] ?? '').toString(),
      gambarUrl: json['gambar_url']?.toString(),
      status: (json['status'] ?? 'terbit').toString(),
      tanggalKegiatan: json['tanggal_kegiatan']?.toString(),
      publishedAt: json['published_at']?.toString(),
      penulisNama: json['penulis_nama']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}

class AnggaranSummaryModel {
  const AnggaranSummaryModel({
    required this.totalPendapatanAnggaran,
    required this.totalPendapatanRealisasi,
    required this.totalBelanjaAnggaran,
    required this.totalBelanjaRealisasi,
    required this.totalPembiayaanAnggaran,
    required this.totalPembiayaanRealisasi,
    required this.persentaseRealisasi,
  });

  final double totalPendapatanAnggaran;
  final double totalPendapatanRealisasi;
  final double totalBelanjaAnggaran;
  final double totalBelanjaRealisasi;
  final double totalPembiayaanAnggaran;
  final double totalPembiayaanRealisasi;
  final double persentaseRealisasi;

  factory AnggaranSummaryModel.fromJson(Map<String, dynamic> json) {
    return AnggaranSummaryModel(
      totalPendapatanAnggaran:
          (json['total_pendapatan_anggaran'] as num?)?.toDouble() ?? 0,
      totalPendapatanRealisasi:
          (json['total_pendapatan_realisasi'] as num?)?.toDouble() ?? 0,
      totalBelanjaAnggaran:
          (json['total_belanja_anggaran'] as num?)?.toDouble() ?? 0,
      totalBelanjaRealisasi:
          (json['total_belanja_realisasi'] as num?)?.toDouble() ?? 0,
      totalPembiayaanAnggaran:
          (json['total_pembiayaan_anggaran'] as num?)?.toDouble() ?? 0,
      totalPembiayaanRealisasi:
          (json['total_pembiayaan_realisasi'] as num?)?.toDouble() ?? 0,
      persentaseRealisasi:
          (json['persentase_realisasi'] as num?)?.toDouble() ?? 0,
    );
  }
}

class AnggaranPerBidangModel {
  const AnggaranPerBidangModel({
    required this.bidang,
    required this.jenis,
    required this.jumlahPos,
    required this.anggaran,
    required this.realisasi,
    required this.persentase,
  });

  final String bidang;
  final String jenis;
  final int jumlahPos;
  final double anggaran;
  final double realisasi;
  final double persentase;

  factory AnggaranPerBidangModel.fromJson(Map<String, dynamic> json) {
    return AnggaranPerBidangModel(
      bidang: (json['bidang'] ?? '').toString(),
      jenis: (json['jenis'] ?? 'belanja').toString(),
      jumlahPos: (json['jumlah_pos'] as num?)?.toInt() ?? 0,
      anggaran: (json['anggaran'] as num?)?.toDouble() ?? 0,
      realisasi: (json['realisasi'] as num?)?.toDouble() ?? 0,
      persentase: (json['persentase'] as num?)?.toDouble() ?? 0,
    );
  }
}

class AnggaranDesaItemModel {
  const AnggaranDesaItemModel({
    required this.id,
    required this.tahun,
    required this.jenis,
    required this.bidang,
    required this.uraian,
    required this.anggaran,
    required this.realisasi,
    required this.persentase,
    this.sumberDana,
    this.keterangan,
    required this.statusPublikasi,
  });

  final int id;
  final int tahun;
  final String jenis;
  final String bidang;
  final String uraian;
  final double anggaran;
  final double realisasi;
  final double persentase;
  final String? sumberDana;
  final String? keterangan;
  final String statusPublikasi;

  String get jenisLabel => switch (jenis.toLowerCase()) {
        'pendapatan' => 'Pendapatan',
        'belanja' => 'Belanja',
        'pembiayaan' => 'Pembiayaan',
        _ => jenis,
      };

  factory AnggaranDesaItemModel.fromJson(Map<String, dynamic> json) {
    return AnggaranDesaItemModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      tahun: (json['tahun'] as num?)?.toInt() ?? 0,
      jenis: (json['jenis'] ?? 'belanja').toString(),
      bidang: (json['bidang'] ?? '').toString(),
      uraian: (json['uraian'] ?? '').toString(),
      anggaran: (json['anggaran'] as num?)?.toDouble() ?? 0,
      realisasi: (json['realisasi'] as num?)?.toDouble() ?? 0,
      persentase: (json['persentase'] as num?)?.toDouble() ?? 0,
      sumberDana: json['sumber_dana']?.toString(),
      keterangan: json['keterangan']?.toString(),
      statusPublikasi: (json['status_publikasi'] ?? 'terbit').toString(),
    );
  }
}

class ApbdesResponseModel {
  const ApbdesResponseModel({
    required this.tahun,
    required this.tahunTersedia,
    required this.summary,
    required this.perBidang,
    required this.items,
  });

  final int tahun;
  final List<int> tahunTersedia;
  final AnggaranSummaryModel summary;
  final List<AnggaranPerBidangModel> perBidang;
  final List<AnggaranDesaItemModel> items;

  factory ApbdesResponseModel.fromJson(Map<String, dynamic> json) {
    final List<int> years = (json['tahun_tersedia'] is List)
        ? (json['tahun_tersedia'] as List)
            .map((e) => (e as num?)?.toInt() ?? 0)
            .where((y) => y > 0)
            .toList()
        : <int>[];

    final List<AnggaranPerBidangModel> bidangList = (json['per_bidang'] is List)
        ? (json['per_bidang'] as List)
            .whereType<Map<String, dynamic>>()
            .map(AnggaranPerBidangModel.fromJson)
            .toList()
        : <AnggaranPerBidangModel>[];

    final List<AnggaranDesaItemModel> itemList = (json['items'] is List)
        ? (json['items'] as List)
            .whereType<Map<String, dynamic>>()
            .map(AnggaranDesaItemModel.fromJson)
            .toList()
        : <AnggaranDesaItemModel>[];

    return ApbdesResponseModel(
      tahun: (json['tahun'] as num?)?.toInt() ?? DateTime.now().year,
      tahunTersedia: years,
      summary: json['summary'] is Map<String, dynamic>
          ? AnggaranSummaryModel.fromJson(
              json['summary'] as Map<String, dynamic>,
            )
          : const AnggaranSummaryModel(
              totalPendapatanAnggaran: 0,
              totalPendapatanRealisasi: 0,
              totalBelanjaAnggaran: 0,
              totalBelanjaRealisasi: 0,
              totalPembiayaanAnggaran: 0,
              totalPembiayaanRealisasi: 0,
              persentaseRealisasi: 0,
            ),
      perBidang: bidangList,
      items: itemList,
    );
  }
}

class JenisSuratModel {
  const JenisSuratModel({
    required this.id,
    required this.kode,
    required this.nama,
    this.deskripsi,
    this.formatNomor,
    this.syaratLampiran = const <String>[],
    this.skemaForm = const <dynamic>[],
    required this.estimasiHari,
    required this.aktif,
    this.urutan = 0,
  });

  final int id;
  final String kode;
  final String nama;
  final String? deskripsi;
  final String? formatNomor;
  final List<String> syaratLampiran;
  final List<dynamic> skemaForm;
  final int estimasiHari;
  final bool aktif;
  final int urutan;

  factory JenisSuratModel.fromJson(Map<String, dynamic> json) {
    final List<String> syarat = <String>[];
    if (json['syarat_lampiran'] is List) {
      for (final dynamic item in (json['syarat_lampiran'] as List)) {
        if (item is String && item.trim().isNotEmpty) {
          syarat.add(item.trim());
        } else if (item is Map) {
          final String label = (item['nama'] ?? item['label'] ?? '').toString().trim();
          if (label.isNotEmpty) syarat.add(label);
        }
      }
    }

    return JenisSuratModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      kode: (json['kode'] ?? '').toString(),
      nama: (json['nama'] ?? '').toString(),
      deskripsi: json['deskripsi']?.toString(),
      formatNomor: json['format_nomor']?.toString(),
      syaratLampiran: syarat,
      skemaForm: json['skema_form'] is List
          ? (json['skema_form'] as List)
          : const <dynamic>[],
      estimasiHari: (json['estimasi_hari'] as num?)?.toInt() ?? 2,
      aktif: json['aktif'] != false,
      urutan: (json['urutan'] as num?)?.toInt() ?? 0,
    );
  }
}

class LampiranSuratModel {
  const LampiranSuratModel({
    required this.id,
    required this.namaSyarat,
    required this.namaFileAsli,
    this.mimeType,
    required this.ukuranByte,
    required this.url,
    this.createdAt,
  });

  final int id;
  final String namaSyarat;
  final String namaFileAsli;
  final String? mimeType;
  final int ukuranByte;
  final String url;
  final String? createdAt;

  bool get isImage =>
      (mimeType ?? '').toLowerCase().startsWith('image/') ||
      namaFileAsli.toLowerCase().endsWith('.jpg') ||
      namaFileAsli.toLowerCase().endsWith('.jpeg') ||
      namaFileAsli.toLowerCase().endsWith('.png');

  factory LampiranSuratModel.fromJson(Map<String, dynamic> json) {
    return LampiranSuratModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      namaSyarat: (json['nama_syarat'] ?? 'Berkas Lampiran').toString(),
      namaFileAsli: (json['nama_file_asli'] ?? 'lampiran').toString(),
      mimeType: json['mime_type']?.toString(),
      ukuranByte: (json['ukuran_byte'] as num?)?.toInt() ?? 0,
      url: (json['url'] ?? '').toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}

class RiwayatStatusSuratModel {
  const RiwayatStatusSuratModel({
    required this.id,
    this.statusLama,
    required this.statusBaru,
    this.catatan,
    this.aktorNama,
    this.aktorRole,
    this.createdAt,
  });

  final int id;
  final String? statusLama;
  final String statusBaru;
  final String? catatan;
  final String? aktorNama;
  final String? aktorRole;
  final String? createdAt;

  factory RiwayatStatusSuratModel.fromJson(Map<String, dynamic> json) {
    return RiwayatStatusSuratModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      statusLama: json['status_lama']?.toString(),
      statusBaru: (json['status_baru'] ?? '').toString(),
      catatan: json['catatan']?.toString(),
      aktorNama: json['aktor_nama']?.toString(),
      aktorRole: json['aktor_role']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}

class PengajuanSuratModel {
  const PengajuanSuratModel({
    required this.id,
    required this.kodePengajuan,
    required this.status,
    required this.keperluan,
    this.dataIsian = const <String, dynamic>{},
    this.catatanStaf,
    this.catatanKades,
    this.jenisSuratId,
    this.jenisSuratKode,
    required this.jenisSuratNama,
    this.jenisSuratEstimasiHari = 2,
    this.masyarakatId,
    this.masyarakatNama,
    this.masyarakatNik,
    this.diverifikasiOleh,
    this.diverifikasiAt,
    this.disetujuiOleh,
    this.disetujuiAt,
    this.tanggalTerbit,
    this.nomorSurat,
    this.qrToken,
    this.qrPayload,
    this.kodeCetak,
    this.pdfAvailable = false,
    this.pdfUrl,
    this.dicetakCount = 0,
    this.lampiran = const <LampiranSuratModel>[],
    this.riwayatStatus = const <RiwayatStatusSuratModel>[],
    this.createdAt,
    this.updatedAt,
  });

  final int id;
  final String kodePengajuan;
  final String status;
  final String keperluan;
  final Map<String, dynamic> dataIsian;
  final String? catatanStaf;
  final String? catatanKades;
  final int? jenisSuratId;
  final String? jenisSuratKode;
  final String jenisSuratNama;
  final int jenisSuratEstimasiHari;
  final int? masyarakatId;
  final String? masyarakatNama;
  final String? masyarakatNik;
  final String? diverifikasiOleh;
  final String? diverifikasiAt;
  final String? disetujuiOleh;
  final String? disetujuiAt;
  final String? tanggalTerbit;
  final String? nomorSurat;
  final String? qrToken;
  final String? qrPayload;
  final String? kodeCetak;
  final bool pdfAvailable;
  final String? pdfUrl;
  final int dicetakCount;
  final List<LampiranSuratModel> lampiran;
  final List<RiwayatStatusSuratModel> riwayatStatus;
  final String? createdAt;
  final String? updatedAt;

  bool get isApproved => status == 'disetujui';
  bool get needsRepair => status == 'perlu_perbaikan';
  bool get isRejected => status == 'ditolak';
  bool get isActiveProcess =>
      status == 'menunggu_verifikasi' ||
      status == 'perlu_perbaikan' ||
      status == 'menunggu_persetujuan';

  factory PengajuanSuratModel.fromJson(Map<String, dynamic> json) {
    final Map<String, dynamic>? jenis = json['jenis_surat'] is Map<String, dynamic>
        ? json['jenis_surat'] as Map<String, dynamic>
        : null;
    final dynamic rawMasyarakat = json['masyarakat'] ?? json['penduduk'];
    final Map<String, dynamic>? masyarakat = rawMasyarakat is Map<String, dynamic>
        ? rawMasyarakat
        : null;

    return PengajuanSuratModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      kodePengajuan: (json['kode_pengajuan'] ?? '').toString(),
      status: (json['status'] ?? 'menunggu_verifikasi').toString(),
      keperluan: (json['keperluan'] ?? '').toString(),
      dataIsian: json['data_isian'] is Map<String, dynamic>
          ? json['data_isian'] as Map<String, dynamic>
          : const <String, dynamic>{},
      catatanStaf: json['catatan_staf']?.toString(),
      catatanKades: json['catatan_kades']?.toString(),
      jenisSuratId: (jenis?['id'] as num?)?.toInt(),
      jenisSuratKode: jenis?['kode']?.toString(),
      jenisSuratNama: (jenis?['nama'] ?? 'Pengajuan Surat').toString(),
      jenisSuratEstimasiHari: (jenis?['estimasi_hari'] as num?)?.toInt() ?? 2,
      masyarakatId: (json['masyarakat_id'] as num?)?.toInt() ?? (masyarakat?['id'] as num?)?.toInt(),
      masyarakatNama: masyarakat?['nama_lengkap']?.toString(),
      masyarakatNik: masyarakat?['nik']?.toString(),
      diverifikasiOleh: json['diverifikasi_oleh']?.toString(),
      diverifikasiAt: json['diverifikasi_at']?.toString(),
      disetujuiOleh: json['disetujui_oleh']?.toString(),
      disetujuiAt: json['disetujui_at']?.toString(),
      tanggalTerbit: json['tanggal_terbit']?.toString(),
      nomorSurat: json['nomor_surat']?.toString(),
      qrToken: json['qr_token']?.toString(),
      qrPayload: json['qr_payload']?.toString(),
      kodeCetak: json['kode_cetak']?.toString(),
      pdfAvailable: json['pdf_available'] == true,
      pdfUrl: json['pdf_url']?.toString(),
      dicetakCount: (json['dicetak_count'] as num?)?.toInt() ?? 0,
      lampiran: (json['lampiran'] is List)
          ? (json['lampiran'] as List)
              .whereType<Map<String, dynamic>>()
              .map(LampiranSuratModel.fromJson)
              .toList()
          : const <LampiranSuratModel>[],
      riwayatStatus: (json['riwayat_status'] is List)
          ? (json['riwayat_status'] as List)
              .whereType<Map<String, dynamic>>()
              .map(RiwayatStatusSuratModel.fromJson)
              .toList()
          : const <RiwayatStatusSuratModel>[],
      createdAt: json['created_at']?.toString(),
      updatedAt: json['updated_at']?.toString(),
    );
  }
}

class TanggapanPengaduanModel {
  const TanggapanPengaduanModel({
    required this.id,
    this.statusTujuan,
    required this.pesan,
    this.userNama,
    this.userRole,
    this.hasFotoPenyelesaian = false,
    this.fotoPenyelesaianUrl,
    this.createdAt,
  });

  final int id;
  final String? statusTujuan;
  final String pesan;
  final String? userNama;
  final String? userRole;
  final bool hasFotoPenyelesaian;
  final String? fotoPenyelesaianUrl;
  final String? createdAt;

  String get actorRoleLabel => switch (userRole) {
        'rt_kadus' => 'RT / Kepala Dusun',
        'staf_desa' => 'Staf Desa',
        'kepala_desa' => 'Kepala Desa',
        'masyarakat' => 'Pelapor',
        _ => userRole ?? 'Petugas Desa',
      };

  factory TanggapanPengaduanModel.fromJson(Map<String, dynamic> json) {
    return TanggapanPengaduanModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      statusTujuan: json['status_tujuan']?.toString(),
      pesan: (json['pesan'] ?? '').toString(),
      userNama: json['user_nama']?.toString(),
      userRole: json['user_role']?.toString(),
      hasFotoPenyelesaian: json['has_foto_penyelesaian'] == true,
      fotoPenyelesaianUrl: json['foto_penyelesaian_url']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}

class PengaduanModel {
  const PengaduanModel({
    required this.id,
    required this.kodePengaduan,
    required this.kategori,
    required this.judul,
    required this.deskripsi,
    required this.lokasi,
    this.rt,
    this.dusun,
    required this.status,
    this.catatanDisposisi,
    this.catatanPenolakan,
    this.didisposisikanAt,
    this.selesaiAt,
    this.hasFotoAwal = false,
    this.fotoAwalUrl,
    this.pelaporNama,
    this.pelaporNoHp,
    this.petugasNama,
    this.petugasWilayahDusun,
    this.petugasWilayahRt,
    this.tanggapan = const <TanggapanPengaduanModel>[],
    this.createdAt,
    this.updatedAt,
  });

  final int id;
  final String kodePengaduan;
  final String kategori;
  final String judul;
  final String deskripsi;
  final String lokasi;
  final String? rt;
  final String? dusun;
  final String status;
  final String? catatanDisposisi;
  final String? catatanPenolakan;
  final String? didisposisikanAt;
  final String? selesaiAt;
  final bool hasFotoAwal;
  final String? fotoAwalUrl;
  final String? pelaporNama;
  final String? pelaporNoHp;
  final String? petugasNama;
  final String? petugasWilayahDusun;
  final String? petugasWilayahRt;
  final List<TanggapanPengaduanModel> tanggapan;
  final String? createdAt;
  final String? updatedAt;

  bool get isActiveProcess =>
      status == 'baru' || status == 'didisposisikan' || status == 'diproses';
  bool get isCompleted => status == 'selesai';

  String get kategoriLabel => switch (kategori.toLowerCase()) {
        'infrastruktur' => 'Infrastruktur',
        'pelayanan' => 'Pelayanan Publik',
        'keamanan' => 'Keamanan & Ketertiban',
        'kebersihan' => 'Kebersihan & Lingkungan',
        'sosial' => 'Sosial Kemasyarakatan',
        'lainnya' => 'Lainnya',
        _ => kategori,
      };

  String get lokasiLengkap {
    final List<String> parts = <String>[lokasi];
    if (rt != null && rt!.trim().isNotEmpty) parts.add('RT ${rt!.trim()}');
    if (dusun != null && dusun!.trim().isNotEmpty) parts.add(dusun!.trim());
    return parts.join(' • ');
  }

  /// Foto bukti penyelesaian terakhir (jika ada) untuk pratinjau di daftar riwayat.
  String? get latestProofPhotoUrl {
    for (int i = tanggapan.length - 1; i >= 0; i--) {
      final TanggapanPengaduanModel item = tanggapan[i];
      if (item.hasFotoPenyelesaian &&
          item.fotoPenyelesaianUrl != null &&
          item.fotoPenyelesaianUrl!.isNotEmpty) {
        return item.fotoPenyelesaianUrl;
      }
    }
    return null;
  }

  factory PengaduanModel.fromJson(Map<String, dynamic> json) {
    final Map<String, dynamic>? pelapor = json['pelapor'] is Map<String, dynamic>
        ? json['pelapor'] as Map<String, dynamic>
        : null;
    final Map<String, dynamic>? petugas =
        json['petugas_ditugaskan'] is Map<String, dynamic>
            ? json['petugas_ditugaskan'] as Map<String, dynamic>
            : null;

    return PengaduanModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      kodePengaduan: (json['kode_pengaduan'] ?? '').toString(),
      kategori: (json['kategori'] ?? 'lainnya').toString(),
      judul: (json['judul'] ?? '').toString(),
      deskripsi: (json['deskripsi'] ?? '').toString(),
      lokasi: (json['lokasi'] ?? '').toString(),
      rt: json['rt']?.toString(),
      dusun: json['dusun']?.toString(),
      status: (json['status'] ?? 'baru').toString(),
      catatanDisposisi: json['catatan_disposisi']?.toString(),
      catatanPenolakan: json['catatan_penolakan']?.toString(),
      didisposisikanAt: json['didisposisikan_at']?.toString(),
      selesaiAt: json['selesai_at']?.toString(),
      hasFotoAwal: json['has_foto_awal'] == true,
      fotoAwalUrl: json['foto_awal_url']?.toString(),
      pelaporNama: pelapor?['nama']?.toString(),
      pelaporNoHp: pelapor?['no_hp']?.toString(),
      petugasNama: petugas?['nama']?.toString(),
      petugasWilayahDusun: petugas?['wilayah_dusun']?.toString(),
      petugasWilayahRt: petugas?['wilayah_rt']?.toString(),
      tanggapan: (json['tanggapan'] is List)
          ? (json['tanggapan'] as List)
              .whereType<Map<String, dynamic>>()
              .map(TanggapanPengaduanModel.fromJson)
              .toList()
          : const <TanggapanPengaduanModel>[],
      createdAt: json['created_at']?.toString(),
      updatedAt: json['updated_at']?.toString(),
    );
  }
}

class RtPengaduanSummary {
  const RtPengaduanSummary({
    required this.aktif,
    required this.selesai,
  });

  final int aktif;
  final int selesai;
}

class RtPengaduanListResult {
  const RtPengaduanListResult({
    required this.items,
    required this.summary,
  });

  final List<PengaduanModel> items;
  final RtPengaduanSummary summary;
}

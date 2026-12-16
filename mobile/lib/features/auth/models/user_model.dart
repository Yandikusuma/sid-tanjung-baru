class MasyarakatSummaryModel {
  const MasyarakatSummaryModel({
    required this.id,
    required this.nik,
    this.noKk,
    required this.namaLengkap,
    this.jenisKelamin,
    this.tempatLahir,
    this.tanggalLahir,
    this.agama,
    this.statusPerkawinan,
    this.pekerjaan,
    this.alamat,
    this.rt,
    this.rw,
    this.dusun,
    this.statusPenduduk,
  });

  final int id;
  final String nik;
  final String? noKk;
  final String namaLengkap;
  final String? jenisKelamin;
  final String? tempatLahir;
  final String? tanggalLahir;
  final String? agama;
  final String? statusPerkawinan;
  final String? pekerjaan;
  final String? alamat;
  final String? rt;
  final String? rw;
  final String? dusun;
  final String? statusPenduduk;

  factory MasyarakatSummaryModel.fromJson(Map<String, dynamic> json) {
    return MasyarakatSummaryModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nik: (json['nik'] ?? '').toString(),
      noKk: json['no_kk']?.toString(),
      namaLengkap: (json['nama_lengkap'] ?? '').toString(),
      jenisKelamin: json['jenis_kelamin']?.toString(),
      tempatLahir: json['tempat_lahir']?.toString(),
      tanggalLahir: json['tanggal_lahir']?.toString(),
      agama: json['agama']?.toString(),
      statusPerkawinan: json['status_perkawinan']?.toString(),
      pekerjaan: json['pekerjaan']?.toString(),
      alamat: json['alamat']?.toString(),
      rt: json['rt']?.toString(),
      rw: json['rw']?.toString(),
      dusun: json['dusun']?.toString(),
      statusPenduduk: json['status_penduduk']?.toString(),
    );
  }

  String get wilayahRingkas {
    final List<String> parts = <String>[];
    if (rt != null && rt!.trim().isNotEmpty) {
      parts.add('RT ${rt!.trim()}');
    }
    if (rw != null && rw!.trim().isNotEmpty) {
      parts.add('RW ${rw!.trim()}');
    }
    if (dusun != null && dusun!.trim().isNotEmpty) {
      parts.add(dusun!.trim());
    }
    return parts.isEmpty ? 'Desa Tanjung Baru' : parts.join(' / ');
  }
}

class UserModel {
  const UserModel({
    required this.id,
    required this.nama,
    this.nik,
    required this.email,
    this.noHp,
    required this.role,
    this.wilayahRt,
    this.wilayahDusun,
    required this.statusAkun,
    this.lastLoginAt,
    this.masyarakatId,
    this.masyarakat,
  });

  final int id;
  final String nama;
  final String? nik;
  final String email;
  final String? noHp;
  final String role;
  final String? wilayahRt;
  final String? wilayahDusun;
  final String statusAkun;
  final String? lastLoginAt;
  final int? masyarakatId;
  final MasyarakatSummaryModel? masyarakat;

  bool get isMasyarakat => role == 'masyarakat';
  bool get isRtKadus => role == 'rt_kadus';
  bool get isAllowedMobileRole => isMasyarakat || isRtKadus;

  String get roleDisplayLabel => switch (role) {
        'masyarakat' => 'Masyarakat / Warga',
        'rt_kadus' => 'RT / Kepala Dusun',
        'staf_desa' => 'Staf Desa',
        'kepala_desa' => 'Kepala Desa',
        _ => role,
      };

  String get displayWilayah {
    if (isRtKadus) {
      final List<String> parts = <String>[];
      if (wilayahRt != null && wilayahRt!.trim().isNotEmpty) {
        parts.add('RT ${wilayahRt!.trim()}');
      }
      if (wilayahDusun != null && wilayahDusun!.trim().isNotEmpty) {
        parts.add(wilayahDusun!.trim());
      }
      return parts.isEmpty ? 'Wilayah Desa Tanjung Baru' : parts.join(' • ');
    }

    if (masyarakat != null) {
      return masyarakat!.wilayahRingkas;
    }

    if (wilayahDusun != null && wilayahDusun!.trim().isNotEmpty) {
      return wilayahDusun!.trim();
    }

    return 'Desa Tanjung Baru';
  }

  String get displayNik => masyarakat?.nik ?? nik ?? '-';

  factory UserModel.fromJson(Map<String, dynamic> json) {
    final dynamic rawMasyarakat = json['masyarakat'] ?? json['penduduk'];
    return UserModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      nama: (json['nama'] ?? '').toString(),
      nik: json['nik']?.toString(),
      email: (json['email'] ?? '').toString(),
      noHp: json['no_hp']?.toString(),
      role: (json['role'] ?? '').toString(),
      wilayahRt: json['wilayah_rt']?.toString(),
      wilayahDusun: json['wilayah_dusun']?.toString(),
      statusAkun: (json['status_akun'] ?? '').toString(),
      lastLoginAt: json['last_login_at']?.toString(),
      masyarakatId: (json['masyarakat_id'] as num?)?.toInt(),
      masyarakat: rawMasyarakat is Map<String, dynamic>
          ? MasyarakatSummaryModel.fromJson(rawMasyarakat)
          : null,
    );
  }
}

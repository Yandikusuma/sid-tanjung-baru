import 'dart:convert';

import 'package:dio/dio.dart';

import '../../../core/network/api_client.dart';
import '../../../core/utils/file_pick_helper.dart';
import '../models/village_models.dart';

/// Klien layanan operasional seluruh modul Wave 6B yang terhubung ke `/api/v1/*`.
class VillageApiService {
  VillageApiService({required this.apiClient});

  final ApiClient apiClient;

  // ===========================================================================
  // Informasi Publik & Profil Desa (UC-04)
  // ===========================================================================

  Future<ProfilDesaModel> fetchProfilDesa() async {
    final ApiEnvelope env = await apiClient.get('/profil-desa');
    final Map<String, dynamic> data = env.data is Map<String, dynamic>
        ? env.data as Map<String, dynamic>
        : const <String, dynamic>{};
    return ProfilDesaModel.fromJson(data);
  }

  Future<List<InformasiPublikModel>> fetchInformasiPublik({
    String? kategori,
    String? search,
    int perPage = 15,
    int page = 1,
  }) async {
    final ApiEnvelope env = await apiClient.get(
      '/informasi-publik',
      queryParameters: <String, dynamic>{
        if (kategori != null && kategori.isNotEmpty) 'jenis': kategori,
        if (search != null && search.trim().isNotEmpty) 'search': search.trim(),
        'per_page': perPage,
        'page': page,
      },
    );

    final List<dynamic> list =
        env.data is List ? env.data as List<dynamic> : <dynamic>[];
    return list
        .whereType<Map<String, dynamic>>()
        .map(InformasiPublikModel.fromJson)
        .toList();
  }

  Future<InformasiPublikModel> fetchInformasiPublikDetail(String slug) async {
    final ApiEnvelope env =
        await apiClient.get('/informasi-publik/${Uri.encodeComponent(slug)}');
    final Map<String, dynamic> data = env.data is Map<String, dynamic>
        ? env.data as Map<String, dynamic>
        : const <String, dynamic>{};
    return InformasiPublikModel.fromJson(data);
  }

  // ===========================================================================
  // Transparansi APBDes (UC-05)
  // ===========================================================================

  Future<ApbdesResponseModel> fetchApbdes({int? tahun}) async {
    final ApiEnvelope env = await apiClient.get(
      '/anggaran-desa',
      queryParameters: <String, dynamic>{
        'tahun': ?tahun,
      },
    );

    final Map<String, dynamic> data = env.data is Map<String, dynamic>
        ? env.data as Map<String, dynamic>
        : const <String, dynamic>{};
    return ApbdesResponseModel.fromJson(data);
  }

  // ===========================================================================
  // Layanan Persuratan Warga (UC-06, UC-07)
  // ===========================================================================

  Future<List<JenisSuratModel>> fetchJenisSurat() async {
    final ApiEnvelope env = await apiClient.get('/jenis-surat');
    final List<dynamic> list =
        env.data is List ? env.data as List<dynamic> : <dynamic>[];
    return list
        .whereType<Map<String, dynamic>>()
        .map(JenisSuratModel.fromJson)
        .toList();
  }

  Future<List<PengajuanSuratModel>> fetchMySurat({
    String? status,
    int perPage = 25,
  }) async {
    final ApiEnvelope env = await apiClient.get(
      '/surat',
      queryParameters: <String, dynamic>{
        if (status != null && status.isNotEmpty) 'status': status,
        'per_page': perPage,
      },
    );
    final List<dynamic> list =
        env.data is List ? env.data as List<dynamic> : <dynamic>[];
    return list
        .whereType<Map<String, dynamic>>()
        .map(PengajuanSuratModel.fromJson)
        .toList();
  }

  Future<PengajuanSuratModel> fetchMySuratDetail(int suratId) async {
    final ApiEnvelope env = await apiClient.get('/surat/$suratId');
    final Map<String, dynamic> data = env.data is Map<String, dynamic>
        ? env.data as Map<String, dynamic>
        : const <String, dynamic>{};
    return PengajuanSuratModel.fromJson(data);
  }

  Future<PengajuanSuratModel> submitSurat({
    required int jenisSuratId,
    required String keperluan,
    Map<String, dynamic>? dataIsian,
    required List<PickedUploadFile> attachments,
  }) async {
    final FormData formData = FormData();
    formData.fields.add(MapEntry<String, String>(
      'jenis_surat_id',
      jenisSuratId.toString(),
    ));
    formData.fields.add(MapEntry<String, String>(
      'keperluan',
      keperluan.trim(),
    ));

    if (dataIsian != null && dataIsian.isNotEmpty) {
      formData.fields.add(MapEntry<String, String>(
        'data_isian',
        jsonEncode(dataIsian),
      ));
    }

    for (final PickedUploadFile item in attachments) {
      formData.fields.add(MapEntry<String, String>(
        'nama_syarat[]',
        (item.label != null && item.label!.trim().isNotEmpty)
            ? item.label!.trim()
            : item.fileName,
      ));
      formData.files.add(MapEntry<String, MultipartFile>(
        'lampiran[]',
        await MultipartFile.fromFile(item.path, filename: item.fileName),
      ));
    }

    final ApiEnvelope env = await apiClient.postMultipart('/surat', formData);
    final Map<String, dynamic> data = env.data is Map<String, dynamic>
        ? env.data as Map<String, dynamic>
        : const <String, dynamic>{};
    return PengajuanSuratModel.fromJson(data);
  }

  Future<PengajuanSuratModel> submitSuratRepair({
    required int suratId,
    String? keperluan,
    required List<PickedUploadFile> attachments,
  }) async {
    final FormData formData = FormData();
    if (keperluan != null && keperluan.trim().isNotEmpty) {
      formData.fields.add(MapEntry<String, String>(
        'keperluan',
        keperluan.trim(),
      ));
    }

    for (final PickedUploadFile item in attachments) {
      formData.fields.add(MapEntry<String, String>(
        'nama_syarat[]',
        (item.label != null && item.label!.trim().isNotEmpty)
            ? item.label!.trim()
            : 'Perbaikan Berkas',
      ));
      formData.files.add(MapEntry<String, MultipartFile>(
        'lampiran[]',
        await MultipartFile.fromFile(item.path, filename: item.fileName),
      ));
    }

    final ApiEnvelope env = await apiClient.postMultipart(
      '/surat/$suratId/perbaikan',
      formData,
    );
    final Map<String, dynamic> data = env.data is Map<String, dynamic>
        ? env.data as Map<String, dynamic>
        : const <String, dynamic>{};
    return PengajuanSuratModel.fromJson(data);
  }

  // ===========================================================================
  // Pengaduan Warga (UC-08)
  // ===========================================================================

  Future<List<PengaduanModel>> fetchMyPengaduan({
    String? status,
    String? kategori,
    int perPage = 25,
  }) async {
    final ApiEnvelope env = await apiClient.get(
      '/pengaduan',
      queryParameters: <String, dynamic>{
        if (status != null && status.isNotEmpty) 'status': status,
        if (kategori != null && kategori.isNotEmpty) 'kategori': kategori,
        'per_page': perPage,
      },
    );
    final List<dynamic> list =
        env.data is List ? env.data as List<dynamic> : <dynamic>[];
    return list
        .whereType<Map<String, dynamic>>()
        .map(PengaduanModel.fromJson)
        .toList();
  }

  Future<PengaduanModel> fetchMyPengaduanDetail(int pengaduanId) async {
    final ApiEnvelope env = await apiClient.get('/pengaduan/$pengaduanId');
    final Map<String, dynamic> data = env.data is Map<String, dynamic>
        ? env.data as Map<String, dynamic>
        : const <String, dynamic>{};
    return PengaduanModel.fromJson(data);
  }

  Future<PengaduanModel> submitPengaduan({
    required String kategori,
    required String judul,
    required String lokasi,
    required String deskripsi,
    String? rt,
    String? dusun,
    PickedUploadFile? fotoBukti,
  }) async {
    final FormData formData = FormData();
    formData.fields.addAll(<MapEntry<String, String>>[
      MapEntry<String, String>('kategori', kategori.trim()),
      MapEntry<String, String>('judul', judul.trim()),
      MapEntry<String, String>('lokasi', lokasi.trim()),
      MapEntry<String, String>('deskripsi', deskripsi.trim()),
      if (rt != null && rt.trim().isNotEmpty)
        MapEntry<String, String>('rt', rt.trim()),
      if (dusun != null && dusun.trim().isNotEmpty)
        MapEntry<String, String>('dusun', dusun.trim()),
    ]);

    if (fotoBukti != null) {
      formData.files.add(MapEntry<String, MultipartFile>(
        'foto_bukti',
        await MultipartFile.fromFile(
          fotoBukti.path,
          filename: fotoBukti.fileName,
        ),
      ));
    }

    final ApiEnvelope env =
        await apiClient.postMultipart('/pengaduan', formData);
    final Map<String, dynamic> data = env.data is Map<String, dynamic>
        ? env.data as Map<String, dynamic>
        : const <String, dynamic>{};
    return PengaduanModel.fromJson(data);
  }

  // ===========================================================================
  // Disposisi & Tindak Lanjut RT / Kepala Dusun (UC-11)
  // ===========================================================================

  Future<RtPengaduanListResult> fetchRtPengaduan({
    String? status,
    int perPage = 30,
  }) async {
    final ApiEnvelope env = await apiClient.get(
      '/rt/pengaduan',
      queryParameters: <String, dynamic>{
        if (status != null && status.isNotEmpty) 'status': status,
        'per_page': perPage,
      },
    );

    final List<dynamic> list =
        env.data is List ? env.data as List<dynamic> : <dynamic>[];
    final List<PengaduanModel> items = list
        .whereType<Map<String, dynamic>>()
        .map(PengaduanModel.fromJson)
        .toList();

    final Map<String, dynamic>? rawSummary =
        env.meta?['summary'] is Map<String, dynamic>
            ? env.meta!['summary'] as Map<String, dynamic>
            : null;

    return RtPengaduanListResult(
      items: items,
      summary: RtPengaduanSummary(
        aktif: (rawSummary?['aktif'] as num?)?.toInt() ?? 0,
        selesai: (rawSummary?['selesai'] as num?)?.toInt() ?? 0,
      ),
    );
  }

  Future<PengaduanModel> fetchRtPengaduanDetail(int pengaduanId) async {
    final ApiEnvelope env = await apiClient.get('/rt/pengaduan/$pengaduanId');
    final Map<String, dynamic> data = env.data is Map<String, dynamic>
        ? env.data as Map<String, dynamic>
        : const <String, dynamic>{};
    return PengaduanModel.fromJson(data);
  }

  Future<PengaduanModel> submitRtFollowUp({
    required int pengaduanId,
    required String status,
    required String isiTanggapan,
    PickedUploadFile? fotoPenyelesaian,
  }) async {
    final FormData formData = FormData();
    formData.fields.addAll(<MapEntry<String, String>>[
      MapEntry<String, String>('status', status.trim()),
      MapEntry<String, String>('isi_tanggapan', isiTanggapan.trim()),
    ]);

    if (fotoPenyelesaian != null) {
      formData.files.add(MapEntry<String, MultipartFile>(
        'foto_penyelesaian',
        await MultipartFile.fromFile(
          fotoPenyelesaian.path,
          filename: fotoPenyelesaian.fileName,
        ),
      ));
    }

    final ApiEnvelope env = await apiClient.postMultipart(
      '/rt/pengaduan/$pengaduanId/tindak-lanjut',
      formData,
    );
    final Map<String, dynamic> data = env.data is Map<String, dynamic>
        ? env.data as Map<String, dynamic>
        : const <String, dynamic>{};
    return PengaduanModel.fromJson(data);
  }
}

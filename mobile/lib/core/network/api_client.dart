import 'dart:async';
import 'dart:io';

import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'server_config_service.dart';

/// Abstraksi penyimpanan token Sanctum agar dapat diganti pada unit/widget test.
abstract class TokenStorage {
  Future<String?> readToken();
  Future<void> writeToken(String token);
  Future<void> deleteToken();
}

class SecureTokenStorage implements TokenStorage {
  SecureTokenStorage({FlutterSecureStorage? storage})
      : _storage = storage ??
            const FlutterSecureStorage(
              aOptions: AndroidOptions(),
            );

  static const String _tokenKey = 'sid_sanctum_bearer_token';
  final FlutterSecureStorage _storage;

  @override
  Future<String?> readToken() => _storage.read(key: _tokenKey);

  @override
  Future<void> writeToken(String token) =>
      _storage.write(key: _tokenKey, value: token);

  @override
  Future<void> deleteToken() => _storage.delete(key: _tokenKey);
}

class MemoryTokenStorage implements TokenStorage {
  String? _token;

  @override
  Future<String?> readToken() async => _token;

  @override
  Future<void> writeToken(String token) async {
    _token = token;
  }

  @override
  Future<void> deleteToken() async {
    _token = null;
  }
}

/// Amplop respons standar backend `/api/v1/*`.
class ApiEnvelope {
  const ApiEnvelope({
    required this.success,
    required this.message,
    this.data,
    this.meta,
    this.errors = const <String, List<String>>{},
  });

  final bool success;
  final String message;
  final dynamic data;
  final Map<String, dynamic>? meta;
  final Map<String, List<String>> errors;

  factory ApiEnvelope.fromDynamic(dynamic raw) {
    if (raw is Map<String, dynamic>) {
      return ApiEnvelope(
        success: raw['success'] == true,
        message: (raw['message'] ?? '').toString(),
        data: raw['data'],
        meta: raw['meta'] is Map<String, dynamic>
            ? raw['meta'] as Map<String, dynamic>
            : null,
        errors: _parseFieldErrors(raw['errors']),
      );
    }

    return const ApiEnvelope(
      success: false,
      message: 'Format respons server tidak dikenali.',
    );
  }

  static Map<String, List<String>> _parseFieldErrors(dynamic raw) {
    if (raw is! Map) return const <String, List<String>>{};
    final Map<String, List<String>> parsed = <String, List<String>>{};
    raw.forEach((key, value) {
      final String field = key.toString();
      if (value is List) {
        parsed[field] = value.map((e) => e.toString()).toList();
      } else if (value != null) {
        parsed[field] = <String>[value.toString()];
      }
    });
    return parsed;
  }
}

/// Pengecualian terstruktur dengan pesan ramah berbahasa Indonesia.
class ApiException implements Exception {
  const ApiException({
    required this.message,
    this.statusCode,
    this.fieldErrors = const <String, List<String>>{},
    this.isConnectionError = false,
  });

  final String message;
  final int? statusCode;
  final Map<String, List<String>> fieldErrors;
  final bool isConnectionError;

  String? firstFieldError(String field) {
    final List<String>? list = fieldErrors[field];
    if (list == null || list.isEmpty) return null;
    return list.first;
  }

  @override
  String toString() => message;
}

class ServerHealthResult {
  const ServerHealthResult({
    required this.ok,
    required this.message,
    this.appName,
    this.serverTime,
    this.timezone,
    this.latencyMs,
  });

  final bool ok;
  final String message;
  final String? appName;
  final String? serverTime;
  final String? timezone;
  final int? latencyMs;
}

/// Klien HTTP terpusat berbasis Dio yang membaca alamat server aktif dari
/// [ServerConfigService] dan menyematkan Bearer Token Laravel Sanctum.
class ApiClient {
  ApiClient({
    required this.serverConfig,
    TokenStorage? tokenStorage,
    Dio? dio,
  })  : tokenStorage = tokenStorage ?? SecureTokenStorage(),
        _dio = dio ??
            Dio(
              BaseOptions(
                connectTimeout: const Duration(seconds: 10),
                receiveTimeout: const Duration(seconds: 15),
                sendTimeout: const Duration(seconds: 15),
                headers: const <String, dynamic>{
                  'Accept': 'application/json',
                },
                validateStatus: (status) => status != null && status < 500,
              ),
            );

  final ServerConfigService serverConfig;
  final TokenStorage tokenStorage;
  final Dio _dio;

  VoidCallback? onUnauthorized;

  String _resolveUrl(String path, {String? overrideBaseUrl}) {
    final String base = overrideBaseUrl ?? serverConfig.baseUrl;
    final String normalizedPath = path.startsWith('/') ? path : '/$path';
    if (normalizedPath.startsWith('/api/')) {
      return '$base$normalizedPath';
    }
    return '$base/api/v1$normalizedPath';
  }

  Future<Options> _buildOptions({
    required bool requiresAuth,
    Map<String, dynamic>? extraHeaders,
    Duration? receiveTimeout,
    Duration? sendTimeout,
  }) async {
    final Map<String, dynamic> headers = <String, dynamic>{
      'Accept': 'application/json',
      ...?extraHeaders,
    };

    if (requiresAuth) {
      final String? token = await tokenStorage.readToken();
      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }
    }

    return Options(
      headers: headers,
      receiveTimeout: receiveTimeout,
      sendTimeout: sendTimeout,
    );
  }

  Future<ApiEnvelope> get(
    String path, {
    Map<String, dynamic>? queryParameters,
    bool requiresAuth = true,
  }) async {
    return _execute(
      () async => _dio.get<dynamic>(
        _resolveUrl(path),
        queryParameters: queryParameters,
        options: await _buildOptions(requiresAuth: requiresAuth),
      ),
      isLoginRequest: false,
    );
  }

  Future<ApiEnvelope> post(
    String path, {
    dynamic data,
    Map<String, dynamic>? queryParameters,
    bool requiresAuth = true,
    bool isLoginRequest = false,
  }) async {
    return _execute(
      () async => _dio.post<dynamic>(
        _resolveUrl(path),
        data: data,
        queryParameters: queryParameters,
        options: await _buildOptions(requiresAuth: requiresAuth),
      ),
      isLoginRequest: isLoginRequest,
    );
  }

  Future<ApiEnvelope> put(
    String path, {
    dynamic data,
    bool requiresAuth = true,
  }) async {
    return _execute(
      () async => _dio.put<dynamic>(
        _resolveUrl(path),
        data: data,
        options: await _buildOptions(requiresAuth: requiresAuth),
      ),
      isLoginRequest: false,
    );
  }

  Future<ApiEnvelope> patch(
    String path, {
    dynamic data,
    bool requiresAuth = true,
  }) async {
    return _execute(
      () async => _dio.patch<dynamic>(
        _resolveUrl(path),
        data: data,
        options: await _buildOptions(requiresAuth: requiresAuth),
      ),
      isLoginRequest: false,
    );
  }

  /// Mengirim data `multipart/form-data` (unggah lampiran surat / foto pengaduan).
  Future<ApiEnvelope> postMultipart(
    String path,
    FormData formData, {
    bool requiresAuth = true,
  }) async {
    return _execute(
      () async => _dio.post<dynamic>(
        _resolveUrl(path),
        data: formData,
        options: await _buildOptions(
          requiresAuth: requiresAuth,
          sendTimeout: const Duration(seconds: 30),
          receiveTimeout: const Duration(seconds: 30),
        ),
      ),
      isLoginRequest: false,
    );
  }

  /// Mengunduh berkas biner (foto privat/publik atau PDF resmi) menggunakan
  /// URL yang dinormalisasi terhadap alamat server aktif.
  Future<Uint8List> getBytes(
    String rawUrlOrPath, {
    bool requiresAuth = true,
  }) async {
    final String resolvedUrl = rawUrlOrPath.startsWith('http://') ||
            rawUrlOrPath.startsWith('https://') ||
            rawUrlOrPath.startsWith('/media/') ||
            rawUrlOrPath.startsWith('/api/')
        ? serverConfig.resolveMediaUrl(rawUrlOrPath)
        : _resolveUrl(rawUrlOrPath);

    try {
      final Options baseOpts = await _buildOptions(
        requiresAuth: requiresAuth,
        receiveTimeout: const Duration(seconds: 30),
      );
      final Response<List<int>> response = await _dio.get<List<int>>(
        resolvedUrl,
        options: baseOpts.copyWith(
          responseType: ResponseType.bytes,
          validateStatus: (status) => status != null && status < 500,
        ),
      );

      final int statusCode = response.statusCode ?? 500;
      if (statusCode == 401 && requiresAuth) {
        await tokenStorage.deleteToken();
        onUnauthorized?.call();
      }

      if (statusCode < 200 || statusCode >= 300 || response.data == null) {
        throw ApiException(
          statusCode: statusCode,
          message: _defaultStatusMessage(statusCode),
        );
      }

      return Uint8List.fromList(response.data!);
    } on ApiException {
      rethrow;
    } on DioException catch (e) {
      throw _mapDioException(e);
    } on SocketException {
      throw const ApiException(
        message: 'Tidak dapat mengunduh berkas. Periksa koneksi server lokal.',
        isConnectionError: true,
      );
    } catch (_) {
      throw const ApiException(
        message: 'Gagal memuat berkas dari server desa.',
      );
    }
  }

  /// Menguji konektivitas ke endpoint publik `GET /api/v1/health`.
  Future<ServerHealthResult> testHealth({String? overrideBaseUrl}) async {
    final Stopwatch watch = Stopwatch()..start();
    try {
      final String targetBase = overrideBaseUrl != null
          ? ServerConfigService.normalizeUrl(overrideBaseUrl)
          : serverConfig.baseUrl;

      final Response<dynamic> response = await _dio.get<dynamic>(
        _resolveUrl('/health', overrideBaseUrl: targetBase),
        options: Options(
          headers: const <String, dynamic>{'Accept': 'application/json'},
          sendTimeout: const Duration(seconds: 5),
          receiveTimeout: const Duration(seconds: 5),
          validateStatus: (status) => status != null && status < 500,
        ),
      );
      watch.stop();

      final ApiEnvelope envelope = ApiEnvelope.fromDynamic(response.data);
      if (response.statusCode == 200 && envelope.success) {
        final Map<String, dynamic> data = envelope.data is Map<String, dynamic>
            ? envelope.data as Map<String, dynamic>
            : const <String, dynamic>{};

        return ServerHealthResult(
          ok: true,
          message: envelope.message.isNotEmpty
              ? envelope.message
              : 'Koneksi ke server desa berhasil.',
          appName: data['app_name']?.toString(),
          serverTime: data['server_time']?.toString(),
          timezone: data['timezone']?.toString(),
          latencyMs: watch.elapsedMilliseconds,
        );
      }

      return ServerHealthResult(
        ok: false,
        message: envelope.message.isNotEmpty
            ? envelope.message
            : 'Server merespons dengan status HTTP ${response.statusCode ?? '-'}.',
        latencyMs: watch.elapsedMilliseconds,
      );
    } on FormatException catch (e) {
      return ServerHealthResult(ok: false, message: e.message);
    } on DioException catch (e) {
      final ApiException mapped = _mapDioException(e);
      return ServerHealthResult(ok: false, message: mapped.message);
    } catch (_) {
      return const ServerHealthResult(
        ok: false,
        message: 'Gagal menguji koneksi server. Periksa alamat dan jaringan lokal.',
      );
    }
  }

  Future<ApiEnvelope> _execute(
    Future<Response<dynamic>> Function() request, {
    required bool isLoginRequest,
  }) async {
    try {
      final Response<dynamic> response = await request();
      final int statusCode = response.statusCode ?? 500;
      final ApiEnvelope envelope = ApiEnvelope.fromDynamic(response.data);

      if (statusCode >= 200 && statusCode < 300 && envelope.success) {
        return envelope;
      }

      if (statusCode == 401 && !isLoginRequest) {
        await tokenStorage.deleteToken();
        onUnauthorized?.call();
      }

      throw ApiException(
        statusCode: statusCode,
        fieldErrors: envelope.errors,
        message: envelope.message.isNotEmpty
            ? envelope.message
            : _defaultStatusMessage(statusCode),
      );
    } on ApiException {
      rethrow;
    } on DioException catch (e) {
      throw _mapDioException(e);
    } on SocketException {
      throw const ApiException(
        message:
            'Tidak dapat terhubung ke server desa. Periksa alamat server lokal dan jaringan Anda.',
        isConnectionError: true,
      );
    } on TimeoutException {
      throw const ApiException(
        message:
            'Waktu koneksi ke server habis. Pastikan layanan backend sedang aktif.',
        isConnectionError: true,
      );
    } catch (_) {
      throw const ApiException(
        message: 'Terjadi kendala tidak terduga saat menghubungi server.',
      );
    }
  }

  ApiException _mapDioException(DioException e) {
    switch (e.type) {
      case DioExceptionType.connectionTimeout:
      case DioExceptionType.sendTimeout:
      case DioExceptionType.receiveTimeout:
      case DioExceptionType.transformTimeout:
        return const ApiException(
          message:
              'Waktu tunggu koneksi ke server habis. Pastikan server lokal Laragon/Laravel aktif dan terjangkau.',
          isConnectionError: true,
        );
      case DioExceptionType.connectionError:
        return const ApiException(
          message:
              'Tidak dapat menjangkau server desa. Periksa alamat server di Pengaturan Server Lokal.',
          isConnectionError: true,
        );
      case DioExceptionType.badResponse:
        final int statusCode = e.response?.statusCode ?? 500;
        final ApiEnvelope envelope = ApiEnvelope.fromDynamic(e.response?.data);
        return ApiException(
          statusCode: statusCode,
          fieldErrors: envelope.errors,
          message: envelope.message.isNotEmpty
              ? envelope.message
              : _defaultStatusMessage(statusCode),
        );
      case DioExceptionType.cancel:
        return const ApiException(message: 'Permintaan dibatalkan.');
      case DioExceptionType.badCertificate:
        return const ApiException(
          message: 'Sertifikat keamanan server tidak valid.',
          isConnectionError: true,
        );
      case DioExceptionType.unknown:
        return const ApiException(
          message:
              'Gagal terhubung ke server desa. Pastikan perangkat berada pada jaringan lokal yang sama.',
          isConnectionError: true,
        );
    }
  }

  String _defaultStatusMessage(int statusCode) {
    return switch (statusCode) {
      400 => 'Permintaan tidak dapat diproses. Periksa kembali data yang dikirim.',
      401 => 'Sesi masuk Anda telah berakhir. Silakan masuk kembali.',
      403 => 'Anda tidak memiliki hak akses untuk tindakan ini.',
      404 => 'Data atau layanan yang diminta tidak ditemukan.',
      422 => 'Data masukan tidak valid. Periksa kolom bertanda merah.',
      429 => 'Terlalu banyak percobaan. Mohon tunggu sebentar lalu coba lagi.',
      >= 500 => 'Terjadi gangguan pada server desa. Silakan coba kembali beberapa saat lagi.',
      _ => 'Gagal memproses permintaan (Kode HTTP $statusCode).',
    };
  }
}

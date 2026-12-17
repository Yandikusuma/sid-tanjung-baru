import 'package:flutter/foundation.dart';

import '../../../core/network/api_client.dart';
import '../models/user_model.dart';

enum AuthStatus {
  initial,
  authenticated,
  unauthenticated,
}

/// Mengelola sesi autentikasi Sanctum, profil pengguna aktif, dan routing berbasis role.
class AuthProvider extends ChangeNotifier {
  AuthProvider({
    required this.apiClient,
    AuthStatus initialStatus = AuthStatus.initial,
    UserModel? initialUser,
    int initialUnreadCount = 0,
  })  : _status = initialStatus,
        _currentUser = initialUser,
        _unreadCount = initialUnreadCount {
    apiClient.onUnauthorized = handleUnauthorized;
  }

  final ApiClient apiClient;

  AuthStatus _status;
  UserModel? _currentUser;
  int _unreadCount;
  bool _isBusy = false;
  String? _sessionNotice;

  AuthStatus get status => _status;
  UserModel? get currentUser => _currentUser;
  int get unreadCount => _unreadCount;
  bool get isBusy => _isBusy;
  String? get sessionNotice => _sessionNotice;

  bool get isAuthenticated =>
      _status == AuthStatus.authenticated && _currentUser != null;

  void clearSessionNotice() {
    if (_sessionNotice != null) {
      _sessionNotice = null;
      notifyListeners();
    }
  }

  /// Memeriksa token tersimpan pada saat aplikasi dibuka (`GET /api/v1/auth/me`).
  Future<void> checkSession() async {
    final String? token = await apiClient.tokenStorage.readToken();
    if (token == null || token.trim().isEmpty) {
      _currentUser = null;
      _unreadCount = 0;
      _status = AuthStatus.unauthenticated;
      notifyListeners();
      return;
    }

    try {
      final ApiEnvelope response = await apiClient.get('/auth/me');
      final Map<String, dynamic> data = response.data is Map<String, dynamic>
          ? response.data as Map<String, dynamic>
          : const <String, dynamic>{};

      final dynamic rawUser = data['user'];
      if (rawUser is! Map<String, dynamic>) {
        await apiClient.tokenStorage.deleteToken();
        _currentUser = null;
        _unreadCount = 0;
        _status = AuthStatus.unauthenticated;
        notifyListeners();
        return;
      }

      final UserModel parsedUser = UserModel.fromJson(rawUser);
      if (!parsedUser.isAllowedMobileRole) {
        await apiClient.tokenStorage.deleteToken();
        _currentUser = null;
        _unreadCount = 0;
        _sessionNotice =
            'Akun Staf Desa dan Kepala Desa hanya dapat diakses melalui Web Portal Admin.';
        _status = AuthStatus.unauthenticated;
        notifyListeners();
        return;
      }

      _currentUser = parsedUser;
      _unreadCount = (data['unread_notifications_count'] as num?)?.toInt() ?? 0;
      _sessionNotice = null;
      _status = AuthStatus.authenticated;
      notifyListeners();
    } on ApiException catch (e) {
      if (e.statusCode == 401 || e.statusCode == 403) {
        await apiClient.tokenStorage.deleteToken();
      }
      _currentUser = null;
      _unreadCount = 0;
      _sessionNotice = e.message;
      _status = AuthStatus.unauthenticated;
      notifyListeners();
    } catch (_) {
      _currentUser = null;
      _unreadCount = 0;
      _sessionNotice = 'Gagal memeriksa sesi masuk. Silakan masuk kembali.';
      _status = AuthStatus.unauthenticated;
      notifyListeners();
    }
  }

  /// Masuk dengan Email atau NIK 16 digit (`POST /api/v1/auth/login`).
  Future<void> login({
    required String identifier,
    required String password,
  }) async {
    _isBusy = true;
    _sessionNotice = null;
    notifyListeners();

    try {
      final String sanitizedIdentifier = identifier
          .replaceAll(RegExp(r'[\u00A0\u200B\uFEFF]'), ' ')
          .trim();
      final String normalizedIdentifier = sanitizedIdentifier.contains('@')
          ? sanitizedIdentifier.replaceAll(RegExp(r'\s+'), '').toLowerCase()
          : sanitizedIdentifier;

      final ApiEnvelope response = await apiClient.post(
        '/auth/login',
        requiresAuth: false,
        isLoginRequest: true,
        data: <String, dynamic>{
          'identifier': normalizedIdentifier,
          'password': password,
          'device_name': 'android-sid-tanjung-baru',
        },
      );

      final Map<String, dynamic> data = response.data is Map<String, dynamic>
          ? response.data as Map<String, dynamic>
          : const <String, dynamic>{};

      final String token = (data['token'] ?? '').toString();
      final dynamic rawUser = data['user'];

      if (token.isEmpty || rawUser is! Map<String, dynamic>) {
        throw const ApiException(
          message: 'Respons autentikasi server tidak lengkap.',
        );
      }

      final UserModel parsedUser = UserModel.fromJson(rawUser);
      if (!parsedUser.isAllowedMobileRole) {
        throw const ApiException(
          statusCode: 403,
          message:
              'Akun Staf Desa dan Kepala Desa wajib menggunakan Web Portal Admin.',
        );
      }

      await apiClient.tokenStorage.writeToken(token);
      _currentUser = parsedUser;
      _unreadCount = 0;
      _status = AuthStatus.authenticated;
      _isBusy = false;
      notifyListeners();

      // Sinkronkan jumlah notifikasi belum dibaca di latar belakang secara ringan.
      unawaited(refreshMeSilently());
    } catch (_) {
      _isBusy = false;
      notifyListeners();
      rethrow;
    }
  }

  /// Registrasi akun warga baru (`POST /api/v1/auth/register`).
  Future<String> register({
    required String nik,
    required String nama,
    required String email,
    required String noHp,
    required String password,
    required String passwordConfirmation,
  }) async {
    _isBusy = true;
    notifyListeners();

    try {
      final ApiEnvelope response = await apiClient.post(
        '/auth/register',
        requiresAuth: false,
        data: <String, dynamic>{
          'nik': nik.trim(),
          'nama': nama.trim(),
          'email': email.trim(),
          'no_hp': noHp.trim(),
          'password': password,
          'password_confirmation': passwordConfirmation,
        },
      );
      _isBusy = false;
      notifyListeners();
      return response.message.isNotEmpty
          ? response.message
          : 'Pendaftaran berhasil. Akun Anda menunggu verifikasi Staf Desa.';
    } catch (_) {
      _isBusy = false;
      notifyListeners();
      rethrow;
    }
  }

  /// Memperbarui nama dan nomor HP pengguna (`PUT /api/v1/auth/profile`).
  Future<String> updateProfile({
    required String nama,
    required String noHp,
  }) async {
    _isBusy = true;
    notifyListeners();

    try {
      final ApiEnvelope response = await apiClient.put(
        '/auth/profile',
        data: <String, dynamic>{
          'nama': nama.trim(),
          'no_hp': noHp.trim(),
        },
      );

      if (response.data is Map<String, dynamic>) {
        _currentUser = UserModel.fromJson(response.data as Map<String, dynamic>);
      }

      _isBusy = false;
      notifyListeners();
      return response.message.isNotEmpty
          ? response.message
          : 'Profil berhasil diperbarui.';
    } catch (_) {
      _isBusy = false;
      notifyListeners();
      rethrow;
    }
  }

  /// Mengubah kata sandi pengguna (`PUT /api/v1/auth/password`).
  Future<String> updatePassword({
    required String currentPassword,
    required String password,
    required String passwordConfirmation,
  }) async {
    _isBusy = true;
    notifyListeners();

    try {
      final ApiEnvelope response = await apiClient.put(
        '/auth/password',
        data: <String, dynamic>{
          'current_password': currentPassword,
          'password': password,
          'password_confirmation': passwordConfirmation,
        },
      );

      _isBusy = false;
      notifyListeners();
      return response.message.isNotEmpty
          ? response.message
          : 'Kata sandi berhasil diperbarui.';
    } catch (_) {
      _isBusy = false;
      notifyListeners();
      rethrow;
    }
  }

  Future<void> refreshMeSilently() async {
    try {
      final ApiEnvelope response = await apiClient.get('/auth/me');
      final Map<String, dynamic> data = response.data is Map<String, dynamic>
          ? response.data as Map<String, dynamic>
          : const <String, dynamic>{};
      if (data['user'] is Map<String, dynamic>) {
        _currentUser = UserModel.fromJson(data['user'] as Map<String, dynamic>);
      }
      _unreadCount = (data['unread_notifications_count'] as num?)?.toInt() ?? 0;
      notifyListeners();
    } catch (_) {
      // Abaikan kegagalan sinkronisasi ringan.
    }
  }

  /// Keluar akun (`POST /api/v1/auth/logout`) dan hapus token lokal.
  Future<void> logout() async {
    _isBusy = true;
    notifyListeners();

    try {
      await apiClient.post('/auth/logout');
    } catch (_) {
      // Tetap hapus token lokal meskipun server sedang tidak terjangkau.
    } finally {
      await apiClient.tokenStorage.deleteToken();
      _currentUser = null;
      _unreadCount = 0;
      _sessionNotice = null;
      _status = AuthStatus.unauthenticated;
      _isBusy = false;
      notifyListeners();
    }
  }

  void handleUnauthorized() {
    if (_status == AuthStatus.authenticated) {
      _currentUser = null;
      _unreadCount = 0;
      _sessionNotice = 'Sesi masuk Anda telah berakhir. Silakan masuk kembali.';
      _status = AuthStatus.unauthenticated;
      notifyListeners();
    }
  }
}

void unawaited(Future<void> future) {}

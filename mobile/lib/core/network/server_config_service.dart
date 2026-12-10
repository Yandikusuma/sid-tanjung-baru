import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

class ServerPreset {
  const ServerPreset({
    required this.id,
    required this.label,
    required this.description,
    required this.url,
  });

  final String id;
  final String label;
  final String description;
  final String url;
}

/// Mengelola alamat server backend lokal Laravel secara persisten di perangkat.
///
/// Mendukung perpindahan cepat antara Android Emulator (`10.0.2.2:8000`),
/// perangkat fisik via `adb reverse` / `scrcpy` (`127.0.0.1:8000`), maupun IP LAN.
class ServerConfigService extends ChangeNotifier {
  ServerConfigService([this._prefs]);

  static const String baseUrlKey = 'sid_server_base_url';
  static const String lastNotifIdKey = 'sid_last_notification_id';

  static const String defaultBaseUrl = 'http://10.0.2.2:8000';
  static const String usbReverseBaseUrl = 'http://127.0.0.1:8000';

  static const List<ServerPreset> presets = <ServerPreset>[
    ServerPreset(
      id: 'emulator',
      label: 'Emulator Android',
      description: 'Host lokal default untuk Android Emulator',
      url: defaultBaseUrl,
    ),
    ServerPreset(
      id: 'usb_reverse',
      label: 'USB scrcpy / adb reverse',
      description: 'Perangkat fisik via kabel USB (adb reverse tcp:8000)',
      url: usbReverseBaseUrl,
    ),
  ];

  SharedPreferences? _prefs;
  String _baseUrl = defaultBaseUrl;
  bool _initialized = false;

  String get baseUrl => _baseUrl;
  String get apiBaseUrl => '$_baseUrl/api/v1';
  bool get isInitialized => _initialized;

  Future<void> init() async {
    _prefs ??= await SharedPreferences.getInstance();
    final String? saved = _prefs?.getString(baseUrlKey);
    if (saved != null && saved.trim().isNotEmpty) {
      try {
        _baseUrl = normalizeUrl(saved);
      } on FormatException {
        _baseUrl = defaultBaseUrl;
      }
    } else {
      _baseUrl = defaultBaseUrl;
    }
    _initialized = true;
    notifyListeners();
  }

  /// Normalisasi URL server:
  /// - trim spasi
  /// - tambahkan skema `http://` jika belum ada
  /// - hapus garis miring akhir dan akhiran `/api` atau `/api/v1` bila ikut ditempel
  static String normalizeUrl(String rawInput) {
    String cleaned = rawInput.trim();
    if (cleaned.isEmpty) {
      throw const FormatException('Alamat server tidak boleh kosong.');
    }

    if (!cleaned.startsWith('http://') && !cleaned.startsWith('https://')) {
      cleaned = 'http://$cleaned';
    }

    // Hapus garis miring berlebih di akhir
    cleaned = cleaned.replaceAll(RegExp(r'/+$'), '');

    // Hapus suffix /api/v1 atau /api bila pengguna menempel URL endpoint langsung
    cleaned = cleaned.replaceFirst(RegExp(r'/api(/v1)?$', caseSensitive: false), '');
    cleaned = cleaned.replaceAll(RegExp(r'/+$'), '');

    final Uri? uri = Uri.tryParse(cleaned);
    if (uri == null ||
        (uri.scheme != 'http' && uri.scheme != 'https') ||
        uri.host.isEmpty) {
      throw const FormatException(
        'Format alamat server tidak valid. Contoh: http://10.0.2.2:8000 atau http://192.168.1.10:8000',
      );
    }

    return cleaned;
  }

  Future<String> setBaseUrl(String rawUrl) async {
    final String normalized = normalizeUrl(rawUrl);
    _prefs ??= await SharedPreferences.getInstance();
    await _prefs!.setString(baseUrlKey, normalized);
    _baseUrl = normalized;
    notifyListeners();
    return normalized;
  }

  Future<void> applyPreset(String presetId) async {
    final ServerPreset preset = presets.firstWhere(
      (item) => item.id == presetId,
      orElse: () => presets.first,
    );
    await setBaseUrl(preset.url);
  }

  Future<void> resetToDefault() async {
    await setBaseUrl(defaultBaseUrl);
  }

  Future<int?> getLastNotificationId() async {
    _prefs ??= await SharedPreferences.getInstance();
    return _prefs?.getInt(lastNotifIdKey);
  }

  Future<void> setLastNotificationId(int id) async {
    _prefs ??= await SharedPreferences.getInstance();
    await _prefs?.setInt(lastNotifIdKey, id);
  }

  Future<int?> getLastNotificationIdForUser(int userId) async {
    _prefs ??= await SharedPreferences.getInstance();
    return _prefs?.getInt('${lastNotifIdKey}_u$userId');
  }

  Future<void> setLastNotificationIdForUser(int userId, int id) async {
    _prefs ??= await SharedPreferences.getInstance();
    await _prefs?.setInt('${lastNotifIdKey}_u$userId', id);
  }

  /// Menulis ulang URL media/API relatif atau URL host lokal (`127.0.0.1` / `localhost`)
  /// agar selalu mengikuti `baseUrl` aktif (penting untuk Emulator `10.0.2.2`, `scrcpy`, & LAN).
  String resolveMediaUrl(String rawUrl) => rewriteMediaUrl(rawUrl, _baseUrl);

  static String rewriteMediaUrl(String rawUrl, String activeBaseUrl) {
    final String trimmed = rawUrl.trim();
    if (trimmed.isEmpty) return '';

    final String cleanBase = activeBaseUrl.replaceAll(RegExp(r'/+$'), '');
    if (trimmed.startsWith('/')) {
      return '$cleanBase$trimmed';
    }

    final Uri? incoming = Uri.tryParse(trimmed);
    final Uri? targetBase = Uri.tryParse(cleanBase);
    if (incoming == null || targetBase == null || !incoming.hasScheme) {
      return '$cleanBase/$trimmed';
    }

    final String host = incoming.host.toLowerCase();
    final bool isLocalLoopback = host == '127.0.0.1' ||
        host == 'localhost' ||
        host == '::1' ||
        host == '10.0.2.2' ||
        host == '0.0.0.0';

    if (isLocalLoopback) {
      return incoming
          .replace(
            scheme: targetBase.scheme,
            host: targetBase.host,
            port: targetBase.hasPort ? targetBase.port : null,
          )
          .toString();
    }

    return trimmed;
  }
}

import 'dart:async';
import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

import '../../features/auth/models/user_model.dart';
import '../network/api_client.dart';
import '../network/server_config_service.dart';

/// Model notifikasi sesuai `NotifikasiResource.php` backend Wave 5.
class NotifikasiModel {
  const NotifikasiModel({
    required this.id,
    required this.judul,
    required this.pesan,
    required this.tipe,
    this.referensiTipe,
    this.referensiId,
    required this.dibaca,
    this.dibacaAt,
    this.createdAt,
  });

  final int id;
  final String judul;
  final String pesan;
  final String tipe;
  final String? referensiTipe;
  final int? referensiId;
  final bool dibaca;
  final String? dibacaAt;
  final String? createdAt;

  NotifikasiModel copyWith({bool? dibaca, String? dibacaAt}) {
    return NotifikasiModel(
      id: id,
      judul: judul,
      pesan: pesan,
      tipe: tipe,
      referensiTipe: referensiTipe,
      referensiId: referensiId,
      dibaca: dibaca ?? this.dibaca,
      dibacaAt: dibacaAt ?? this.dibacaAt,
      createdAt: createdAt,
    );
  }

  factory NotifikasiModel.fromJson(Map<String, dynamic> json) {
    return NotifikasiModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      judul: (json['judul'] ?? '').toString(),
      pesan: (json['pesan'] ?? '').toString(),
      tipe: (json['tipe'] ?? 'umum').toString(),
      referensiTipe: json['referensi_tipe']?.toString(),
      referensiId: (json['referensi_id'] as num?)?.toInt(),
      dibaca: json['dibaca'] == true || json['dibaca_at'] != null,
      dibacaAt: json['dibaca_at']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}

class NotificationTarget {
  const NotificationTarget({
    required this.referensiTipe,
    required this.referensiId,
  });

  final String referensiTipe;
  final int referensiId;
}

/// Abstraksi pengiriman notifikasi lokal heads-up agar dapat diuji tanpa channel Android.
abstract class LocalNotificationGateway {
  Future<void> initialize(void Function(String? payload) onSelectPayload);
  Future<void> requestPermission();
  Future<void> showHeadsUp({
    required int id,
    required String title,
    required String body,
    String? payload,
  });
}

class FlutterLocalNotificationGateway implements LocalNotificationGateway {
  FlutterLocalNotificationGateway({FlutterLocalNotificationsPlugin? plugin})
      : _plugin = plugin ?? FlutterLocalNotificationsPlugin();

  static const String channelId = 'sid_status_updates';
  static const String channelName = 'Pembaruan Layanan Desa';
  static const String channelDescription =
      'Notifikasi status surat, tanggapan pengaduan, dan disposisi lapangan Desa Tanjung Baru.';

  final FlutterLocalNotificationsPlugin _plugin;
  bool _initialized = false;

  @override
  Future<void> initialize(
    void Function(String? payload) onSelectPayload,
  ) async {
    if (_initialized) return;
    try {
      const AndroidInitializationSettings androidSettings =
          AndroidInitializationSettings('@mipmap/ic_launcher');
      const InitializationSettings initSettings = InitializationSettings(
        android: androidSettings,
      );

      await _plugin.initialize(
        settings: initSettings,
        onDidReceiveNotificationResponse: (NotificationResponse response) {
          onSelectPayload(response.payload);
        },
      );

      final AndroidFlutterLocalNotificationsPlugin? androidPlugin =
          _plugin.resolvePlatformSpecificImplementation<
              AndroidFlutterLocalNotificationsPlugin>();

      await androidPlugin?.createNotificationChannel(
        const AndroidNotificationChannel(
          channelId,
          channelName,
          description: channelDescription,
          importance: Importance.max,
          playSound: true,
          enableVibration: true,
        ),
      );
      _initialized = true;
    } catch (_) {
      // Abaikan jika dijalankan di lingkungan tanpa channel Android (mis. widget test).
    }
  }

  @override
  Future<void> requestPermission() async {
    try {
      final AndroidFlutterLocalNotificationsPlugin? androidPlugin =
          _plugin.resolvePlatformSpecificImplementation<
              AndroidFlutterLocalNotificationsPlugin>();
      await androidPlugin?.requestNotificationsPermission();
    } catch (_) {
      // Abaikan dengan aman pada perangkat / versi Android yang tidak memerlukan prompt.
    }
  }

  @override
  Future<void> showHeadsUp({
    required int id,
    required String title,
    required String body,
    String? payload,
  }) async {
    try {
      const AndroidNotificationDetails androidDetails =
          AndroidNotificationDetails(
        channelId,
        channelName,
        channelDescription: channelDescription,
        importance: Importance.max,
        priority: Priority.high,
        playSound: true,
        enableVibration: true,
        ticker: 'SID Tanjung Baru',
      );

      await _plugin.show(
        id: id,
        title: title,
        body: body,
        notificationDetails: const NotificationDetails(android: androidDetails),
        payload: payload,
      );
    } catch (_) {
      // Jangan pernah memblokir alur utama jika heads-up gagal ditampilkan.
    }
  }
}

/// Mengelola daftar notifikasi, polling inkremental `?after_id=` setiap 8 detik,
/// serta heads-up lokal `flutter_local_notifications` tanpa ketergantungan Firebase (UC-10).
class NotificationProvider extends ChangeNotifier {
  NotificationProvider({
    required this.apiClient,
    required this.serverConfig,
    LocalNotificationGateway? localGateway,
    this.pollInterval = const Duration(seconds: 8),
  }) : _localGateway = localGateway ?? FlutterLocalNotificationGateway();

  final ApiClient apiClient;
  final ServerConfigService serverConfig;
  final LocalNotificationGateway _localGateway;
  final Duration pollInterval;

  List<NotifikasiModel> _items = <NotifikasiModel>[];
  int _unreadCount = 0;
  int _lastSeenId = 0;
  int? _activeUserId;
  bool _isLoading = false;
  bool _isPolling = false;
  bool _isResumed = true;
  String? _errorMessage;
  Timer? _pollTimer;
  NotificationTarget? _pendingNavigation;

  List<NotifikasiModel> get items => List<NotifikasiModel>.unmodifiable(_items);
  int get unreadCount => _unreadCount;
  int get lastSeenId => _lastSeenId;
  bool get isLoading => _isLoading;
  String? get errorMessage => _errorMessage;
  NotificationTarget? get pendingNavigation => _pendingNavigation;

  NotificationTarget? consumePendingNavigation() {
    final NotificationTarget? target = _pendingNavigation;
    _pendingNavigation = null;
    return target;
  }

  void _handleNotificationTap(String? rawPayload) {
    if (rawPayload == null || rawPayload.trim().isEmpty) return;
    try {
      final dynamic decoded = jsonDecode(rawPayload);
      if (decoded is Map<String, dynamic>) {
        final String tipe = (decoded['referensi_tipe'] ?? '').toString();
        final int id = (decoded['referensi_id'] as num?)?.toInt() ?? 0;
        if (tipe.isNotEmpty && id > 0) {
          _pendingNavigation = NotificationTarget(
            referensiTipe: tipe,
            referensiId: id,
          );
          notifyListeners();
        }
      }
    } catch (_) {
      // Abaikan payload tidak valid.
    }
  }

  /// Memulai sesi notifikasi & polling untuk pengguna terautentikasi.
  Future<void> startForUser(
    UserModel user, {
    bool requestOsPermission = true,
    bool startTimer = true,
  }) async {
    if (_activeUserId == user.id && _pollTimer != null) {
      return;
    }

    _pollTimer?.cancel();
    _pollTimer = null;
    _activeUserId = user.id;
    _isResumed = true;

    await _localGateway.initialize(_handleNotificationTap);
    if (requestOsPermission) {
      await _localGateway.requestPermission();
    }

    final int? storedCursor =
        await serverConfig.getLastNotificationIdForUser(user.id);
    _lastSeenId = storedCursor ?? 0;

    await loadInitial(seedCursorWithoutBanner: storedCursor == null);

    if (startTimer && _activeUserId == user.id && _isResumed) {
      _startTimer();
    }
  }

  void _startTimer() {
    _pollTimer?.cancel();
    _pollTimer = Timer.periodic(pollInterval, (_) {
      if (_isResumed && _activeUserId != null) {
        pollIncremental();
      }
    });
  }

  void pausePolling() {
    _isResumed = false;
    _pollTimer?.cancel();
    _pollTimer = null;
  }

  void resumePolling() {
    _isResumed = true;
    if (_activeUserId != null && _pollTimer == null) {
      pollIncremental();
      _startTimer();
    }
  }

  void stopAndClear() {
    _pollTimer?.cancel();
    _pollTimer = null;
    _activeUserId = null;
    _items = <NotifikasiModel>[];
    _unreadCount = 0;
    _lastSeenId = 0;
    _errorMessage = null;
    _isLoading = false;
    _pendingNavigation = null;
    notifyListeners();
  }

  /// Memuat daftar notifikasi penuh (dipanggil saat awal login / pull-to-refresh).
  Future<void> loadInitial({bool seedCursorWithoutBanner = false}) async {
    if (_activeUserId == null) return;
    _isLoading = true;
    _errorMessage = null;
    notifyListeners();

    try {
      final ApiEnvelope envelope = await apiClient.get(
        '/notifikasi',
        queryParameters: const <String, dynamic>{'limit': 30},
      );

      final Map<String, dynamic> data = envelope.data is Map<String, dynamic>
          ? envelope.data as Map<String, dynamic>
          : const <String, dynamic>{};

      final List<dynamic> rawItems =
          data['items'] is List ? data['items'] as List<dynamic> : <dynamic>[];
      final List<NotifikasiModel> parsed = rawItems
          .whereType<Map<String, dynamic>>()
          .map(NotifikasiModel.fromJson)
          .toList();

      _items = parsed;
      _unreadCount = (data['unread_count'] as num?)?.toInt() ?? 0;

      final int serverLatestId = (data['latest_id'] as num?)?.toInt() ??
          (parsed.isNotEmpty
              ? parsed.map((e) => e.id).reduce((a, b) => a > b ? a : b)
              : 0);

      if (seedCursorWithoutBanner || _lastSeenId == 0) {
        if (serverLatestId > _lastSeenId) {
          _lastSeenId = serverLatestId;
          await serverConfig.setLastNotificationIdForUser(
            _activeUserId!,
            _lastSeenId,
          );
        }
      } else if (serverLatestId > _lastSeenId) {
        _lastSeenId = serverLatestId;
        await serverConfig.setLastNotificationIdForUser(
          _activeUserId!,
          _lastSeenId,
        );
      }

      _isLoading = false;
      notifyListeners();
    } on ApiException catch (e) {
      _isLoading = false;
      _errorMessage = e.message;
      notifyListeners();
    } catch (_) {
      _isLoading = false;
      _errorMessage = 'Gagal memuat daftar notifikasi.';
      notifyListeners();
    }
  }

  /// Polling inkremental `GET /api/v1/notifikasi?after_id={lastSeenId}` untuk
  /// mendeteksi notifikasi baru dan memunculkan banner heads-up lokal.
  Future<int> pollIncremental() async {
    if (_activeUserId == null || _isPolling) return 0;
    _isPolling = true;

    try {
      final ApiEnvelope envelope = await apiClient.get(
        '/notifikasi',
        queryParameters: <String, dynamic>{
          if (_lastSeenId > 0) 'after_id': _lastSeenId,
          'limit': 20,
        },
      );

      final Map<String, dynamic> data = envelope.data is Map<String, dynamic>
          ? envelope.data as Map<String, dynamic>
          : const <String, dynamic>{};

      final List<dynamic> rawItems =
          data['items'] is List ? data['items'] as List<dynamic> : <dynamic>[];
      final List<NotifikasiModel> incoming = rawItems
          .whereType<Map<String, dynamic>>()
          .map(NotifikasiModel.fromJson)
          .toList();

      _unreadCount = (data['unread_count'] as num?)?.toInt() ?? _unreadCount;

      final Set<int> existingIds = _items.map((e) => e.id).toSet();
      final List<NotifikasiModel> newlyArrived = incoming
          .where((item) => item.id > _lastSeenId && !existingIds.contains(item.id))
          .toList()
        ..sort((a, b) => a.id.compareTo(b.id));

      int shownCount = 0;
      if (newlyArrived.isNotEmpty) {
        final bool hadCursor = _lastSeenId > 0;
        final int newestId = newlyArrived.last.id;
        _lastSeenId = newestId;
        await serverConfig.setLastNotificationIdForUser(
          _activeUserId!,
          _lastSeenId,
        );

        _items = <NotifikasiModel>[
          ...newlyArrived.reversed,
          ..._items,
        ];

        // Tampilkan heads-up hanya jika cursor sebelumnya sudah diinisialisasi
        // (mencegah spam notifikasi historis).
        if (hadCursor) {
          for (final NotifikasiModel notif in newlyArrived) {
            if (!notif.dibaca) {
              await _localGateway.showHeadsUp(
                id: notif.id,
                title: notif.judul,
                body: notif.pesan,
                payload: jsonEncode(<String, dynamic>{
                  'referensi_tipe': notif.referensiTipe,
                  'referensi_id': notif.referensiId,
                }),
              );
              shownCount++;
            }
          }
        }
      } else {
        final int serverLatestId = (data['latest_id'] as num?)?.toInt() ?? 0;
        if (_lastSeenId == 0 && serverLatestId > 0) {
          _lastSeenId = serverLatestId;
          await serverConfig.setLastNotificationIdForUser(
            _activeUserId!,
            _lastSeenId,
          );
        }
      }

      notifyListeners();
      return shownCount;
    } on ApiException catch (e) {
      if (e.statusCode == 401 || e.statusCode == 403) {
        stopAndClear();
      }
      return 0;
    } catch (_) {
      return 0;
    } finally {
      _isPolling = false;
    }
  }

  Future<void> markAsRead(int id) async {
    final int idx = _items.indexWhere((e) => e.id == id);
    if (idx != -1 && _items[idx].dibaca) return;

    try {
      await apiClient.patch('/notifikasi/$id/baca');
      if (idx != -1) {
        final List<NotifikasiModel> updated = List<NotifikasiModel>.from(_items);
        updated[idx] = updated[idx].copyWith(
          dibaca: true,
          dibacaAt: DateTime.now().toIso8601String(),
        );
        _items = updated;
      }
      if (_unreadCount > 0) {
        _unreadCount -= 1;
      }
      notifyListeners();
    } catch (_) {
      rethrow;
    }
  }

  Future<void> markAllAsRead() async {
    try {
      await apiClient.patch('/notifikasi/baca-semua');
      final String nowIso = DateTime.now().toIso8601String();
      _items = _items
          .map((item) => item.copyWith(dibaca: true, dibacaAt: item.dibacaAt ?? nowIso))
          .toList();
      _unreadCount = 0;
      notifyListeners();
    } catch (_) {
      rethrow;
    }
  }
}

import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sid_tanjung_baru/core/network/api_client.dart';
import 'package:sid_tanjung_baru/core/network/server_config_service.dart';
import 'package:sid_tanjung_baru/core/services/file_download_service.dart';
import 'package:sid_tanjung_baru/core/services/notification_service.dart';
import 'package:sid_tanjung_baru/core/theme/app_colors.dart';
import 'package:sid_tanjung_baru/core/theme/app_theme.dart';
import 'package:sid_tanjung_baru/core/utils/formatters.dart';
import 'package:sid_tanjung_baru/core/widgets/app_states.dart';
import 'package:sid_tanjung_baru/features/auth/models/user_model.dart';
import 'package:sid_tanjung_baru/features/auth/providers/auth_provider.dart';
import 'package:sid_tanjung_baru/features/citizen/models/village_models.dart';
import 'package:sid_tanjung_baru/features/citizen/screens/citizen_home_tab.dart';
import 'package:sid_tanjung_baru/features/citizen/screens/citizen_services_tab.dart';
import 'package:sid_tanjung_baru/features/citizen/screens/pengaduan_detail_screen.dart';
import 'package:sid_tanjung_baru/features/citizen/screens/profil_desa_screen.dart';
import 'package:sid_tanjung_baru/features/citizen/screens/surat_detail_screen.dart';
import 'package:sid_tanjung_baru/features/citizen/services/village_api_service.dart';
import 'package:sid_tanjung_baru/features/notifications/screens/notifications_screen.dart';
import 'package:sid_tanjung_baru/features/rt_kadus/screens/rt_disposisi_tab.dart';

class _SilentLocalGateway implements LocalNotificationGateway {
  @override
  Future<void> initialize(
    void Function(String? payload) onSelectPayload,
  ) async {}

  @override
  Future<void> requestPermission() async {}

  @override
  Future<void> showHeadsUp({
    required int id,
    required String title,
    required String body,
    String? payload,
  }) async {}
}

class _StubWave7ApiClient extends ApiClient {
  _StubWave7ApiClient({
    required super.serverConfig,
    this.simulateOffline = false,
  }) : super(tokenStorage: MemoryTokenStorage());

  bool simulateOffline;
  int requestCount = 0;

  @override
  Future<ApiEnvelope> get(
    String path, {
    Map<String, dynamic>? queryParameters,
    bool requiresAuth = true,
  }) async {
    requestCount++;
    if (simulateOffline) {
      throw const ApiException(
        message:
            'Tidak dapat terhubung ke server desa. Periksa alamat server lokal.',
        isConnectionError: true,
      );
    }

    if (path == '/anggaran-desa') {
      return const ApiEnvelope(
        success: true,
        message: 'OK',
        data: <String, dynamic>{
          'tahun': 2026,
          'tahun_tersedia': <int>[2026],
          'summary': <String, dynamic>{
            'total_pendapatan_anggaran': 1450000000,
            'total_pendapatan_realisasi': 1120000000,
            'total_belanja_anggaran': 1320000000,
            'total_belanja_realisasi': 897600000,
            'total_pembiayaan_anggaran': 0,
            'total_pembiayaan_realisasi': 0,
            'persentase_realisasi': 68.0,
          },
          'per_bidang': <Map<String, dynamic>>[],
          'items': <Map<String, dynamic>>[],
        },
      );
    }

    if (path == '/informasi-publik') {
      return const ApiEnvelope(
        success: true,
        message: 'OK',
        data: <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 1,
            'judul': 'Pelayanan Posyandu Balita & Lansia Dusun I [DATA SIMULASI]',
            'slug': 'pelayanan-posyandu-dusun-1',
            'kategori': 'pengumuman',
            'ringkasan': 'Jadwal pelayanan kesehatan terpadu di Balai Dusun I.',
            'konten': 'Isi pengumuman lengkap.',
            'status': 'terbit',
            'published_at': '2026-12-10T08:00:00+07:00',
          },
        ],
      );
    }

    if (path == '/surat') {
      return const ApiEnvelope(
        success: true,
        message: 'OK',
        data: <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 12,
            'kode_pengajuan': 'REQ-2026-0012',
            'status': 'menunggu_verifikasi',
            'keperluan': 'Keperluan administrasi beasiswa',
            'jenis_surat': <String, dynamic>{
              'id': 1,
              'kode': 'SKTM',
              'nama': 'Surat Keterangan Tidak Mampu',
              'estimasi_hari': 2,
            },
            'created_at': '2026-12-10T08:30:00+07:00',
          },
        ],
      );
    }

    if (path == '/surat/12') {
      return const ApiEnvelope(
        success: true,
        message: 'OK',
        data: <String, dynamic>{
          'id': 12,
          'kode_pengajuan': 'REQ-2026-0012',
          'status': 'disetujui',
          'keperluan': 'Persyaratan pengajuan beasiswa pendidikan anak',
          'nomor_surat': '470/012/SKTM/DS-TB/2026',
          'qr_token': '550e8400-e29b-41d4-a716-446655440000',
          'qr_payload': 'SIDTB:550e8400-e29b-41d4-a716-446655440000',
          'kode_cetak': 'TB-92K41P',
          'pdf_available': true,
          'tanggal_terbit': '2026-12-10T10:00:00+07:00',
          'jenis_surat': <String, dynamic>{
            'id': 1,
            'kode': 'SKTM',
            'nama': 'Surat Keterangan Tidak Mampu',
            'estimasi_hari': 2,
          },
          'lampiran': <Map<String, dynamic>>[
            <String, dynamic>{
              'id': 1,
              'nama_syarat': 'Fotokopi Kartu Keluarga',
              'nama_file_asli': 'kk_budi_santoso_2026.pdf',
              'mime_type': 'application/pdf',
              'ukuran_byte': 245760,
              'url': 'http://127.0.0.1:8000/api/v1/surat/lampiran/1',
            },
          ],
          'riwayat_status': <Map<String, dynamic>>[
            <String, dynamic>{
              'id': 1,
              'status_baru': 'menunggu_verifikasi',
              'catatan': 'Pengajuan dikirim oleh warga.',
              'aktor_nama': 'Budi Santoso [DATA SIMULASI]',
              'created_at': '2026-12-10T08:00:00+07:00',
            },
            <String, dynamic>{
              'id': 2,
              'status_lama': 'menunggu_persetujuan',
              'status_baru': 'disetujui',
              'catatan': 'Disetujui dan diterbitkan Kepala Desa.',
              'aktor_nama': 'Kepala Desa Tanjung Baru [DATA SIMULASI]',
              'created_at': '2026-12-10T10:00:00+07:00',
            },
          ],
          'created_at': '2026-12-10T08:00:00+07:00',
        },
      );
    }

    if (path == '/pengaduan') {
      return const ApiEnvelope(
        success: true,
        message: 'OK',
        data: <Map<String, dynamic>>[],
      );
    }

    if (path == '/pengaduan/5') {
      return const ApiEnvelope(
        success: true,
        message: 'OK',
        data: <String, dynamic>{
          'id': 5,
          'kode_pengaduan': 'ADU-2026-0005',
          'kategori': 'infrastruktur',
          'judul': 'Saluran drainase tersumbat di Simpang Dusun I [DATA SIMULASI]',
          'deskripsi': 'Air hujan menggenangi bahu jalan desa karena sampah menumpuk.',
          'lokasi': 'Jalan Poros Simpang Tiga',
          'rt': '001',
          'dusun': 'Dusun I',
          'status': 'diproses',
          'has_foto_awal': false,
          'petugas_ditugaskan': <String, dynamic>{
            'id': 4,
            'nama': 'Hendra Wijaya [DATA SIMULASI]',
            'wilayah_dusun': 'Dusun I',
          },
          'tanggapan': <Map<String, dynamic>>[
            <String, dynamic>{
              'id': 3,
              'status_tujuan': 'didisposisikan',
              'pesan': 'Mohon segera ditinjau oleh Kepala Dusun I.',
              'user_nama': 'Staf Desa [DATA SIMULASI]',
              'user_role': 'staf_desa',
              'has_foto_penyelesaian': false,
              'created_at': '2026-12-10T09:15:00+07:00',
            },
          ],
          'created_at': '2026-12-10T08:45:00+07:00',
        },
      );
    }

    if (path == '/rt/pengaduan') {
      return const ApiEnvelope(
        success: true,
        message: 'OK',
        meta: <String, dynamic>{
          'summary': <String, dynamic>{'aktif': 2, 'selesai': 4},
        },
        data: <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 5,
            'kode_pengaduan': 'ADU-2026-0005',
            'kategori': 'infrastruktur',
            'judul': 'Saluran drainase tersumbat di Simpang Dusun I [DATA SIMULASI]',
            'deskripsi': 'Air hujan menggenangi bahu jalan desa.',
            'lokasi': 'Jalan Poros Simpang Tiga',
            'rt': '001',
            'dusun': 'Dusun I',
            'status': 'didisposisikan',
            'catatan_disposisi': 'Mohon koordinasi gotong royong pembersihan.',
            'pelapor': <String, dynamic>{'id': 6, 'nama': 'Budi Santoso [DATA SIMULASI]'},
            'updated_at': '2026-12-10T09:15:00+07:00',
          },
        ],
      );
    }

    if (path == '/jenis-surat') {
      return const ApiEnvelope(
        success: true,
        message: 'OK',
        data: <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 1,
            'kode': 'SKD',
            'nama': 'Surat Keterangan Domisili',
            'deskripsi': 'Keterangan tempat tinggal resmi warga Desa Tanjung Baru.',
            'estimasi_hari': 2,
            'syarat_lampiran': <String>['Foto KTP', 'Foto KK'],
            'is_active': true,
          },
        ],
      );
    }

    if (path == '/notifikasi') {
      return const ApiEnvelope(
        success: true,
        message: 'OK',
        data: <String, dynamic>{
          'items': <Map<String, dynamic>>[
            <String, dynamic>{
              'id': 20,
              'judul': 'Disposisi Pengaduan Wilayah Baru',
              'pesan': 'Staf Desa menugaskan tiket ADU-2026-0005 di Dusun I kepada Anda.',
              'tipe': 'disposisi_masuk',
              'referensi_tipe': 'pengaduan',
              'referensi_id': 5,
              'dibaca': false,
              'created_at': '2026-12-10T09:15:00+07:00',
            },
          ],
          'unread_count': 1,
          'latest_id': 20,
        },
      );
    }

    return const ApiEnvelope(success: true, message: 'OK', data: null);
  }
}

Future<Widget> _wrapCompactScaled({
  required Widget child,
  required _StubWave7ApiClient apiClient,
  required ServerConfigService serverConfig,
  required UserModel user,
  NotificationProvider? notifProvider,
}) async {
  final AuthProvider auth = AuthProvider(
    apiClient: apiClient,
    initialStatus: AuthStatus.authenticated,
    initialUser: user,
  );
  final VillageApiService villageApi = VillageApiService(apiClient: apiClient);
  final FileDownloadService downloader =
      FileDownloadService(apiClient: apiClient);
  final NotificationProvider notifs = notifProvider ??
      NotificationProvider(
        apiClient: apiClient,
        serverConfig: serverConfig,
        localGateway: _SilentLocalGateway(),
      );

  return MultiProvider(
    providers: [
      ChangeNotifierProvider<ServerConfigService>.value(value: serverConfig),
      Provider<ApiClient>.value(value: apiClient),
      Provider<VillageApiService>.value(value: villageApi),
      Provider<FileDownloadService>.value(value: downloader),
      ChangeNotifierProvider<AuthProvider>.value(value: auth),
      ChangeNotifierProvider<NotificationProvider>.value(value: notifs),
    ],
    child: MaterialApp(
      theme: AppTheme.light(),
      builder: (context, widget) => MediaQuery(
        data: MediaQuery.of(context).copyWith(
          textScaler: const TextScaler.linear(1.2),
        ),
        child: widget!,
      ),
      home: child,
    ),
  );
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  const UserModel citizenUser = UserModel(
    id: 6,
    nama: 'Budi Santoso [DATA SIMULASI]',
    nik: '1505000000000003',
    email: 'warga1@tanjungbaru.test',
    role: 'masyarakat',
    wilayahDusun: 'Dusun I',
    statusAkun: 'aktif',
  );

  const UserModel rtUser = UserModel(
    id: 4,
    nama: 'Hendra Wijaya [DATA SIMULASI]',
    nik: '1505000000000001',
    email: 'kadus1@tanjungbaru.test',
    role: 'rt_kadus',
    wilayahRt: '001',
    wilayahDusun: 'Dusun I',
    statusAkun: 'aktif',
  );

  void setCompactViewport(WidgetTester tester) {
    tester.view.physicalSize = const Size(360, 640);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(() {
      tester.view.resetPhysicalSize();
      tester.view.resetDevicePixelRatio();
    });
  }

  group('Wave 7 Mobile UI Audit (360x640 @ 1.2x text scale)', () {
    setUp(() {
      SharedPreferences.setMockInitialValues(<String, Object>{});
    });

    testWidgets(
      'CitizenHomeTab renders cleanly without overflow or white-on-#83A65D violations',
      (WidgetTester tester) async {
        setCompactViewport(tester);
        final ServerConfigService cfg = ServerConfigService();
        await cfg.init();
        final _StubWave7ApiClient api = _StubWave7ApiClient(serverConfig: cfg);
        final NotificationProvider notifs = NotificationProvider(
          apiClient: api,
          serverConfig: cfg,
          localGateway: _SilentLocalGateway(),
        );
        await notifs.startForUser(
          citizenUser,
          requestOsPermission: false,
          startTimer: false,
        );

        await tester.pumpWidget(
          await _wrapCompactScaled(
            child: Scaffold(
              body: CitizenHomeTab(
                onGoToServices: () {},
                onGoToActivity: () {},
              ),
            ),
            apiClient: api,
            serverConfig: cfg,
            user: citizenUser,
            notifProvider: notifs,
          ),
        );
        await tester.pumpAndSettle();

        expect(find.textContaining('Transparansi APBDes 2026'), findsOneWidget);
        expect(find.text('68,0%'), findsOneWidget);
        final Text badgeText = tester.widget<Text>(find.text('68,0%'));
        expect(badgeText.style?.color, AppColors.textOnFresh);
        expect(tester.takeException(), isNull);
      },
    );

    testWidgets(
      'SuratDetailScreen renders approved PDF/QR controls, attachments, and timeline without overflow',
      (WidgetTester tester) async {
        setCompactViewport(tester);
        final ServerConfigService cfg = ServerConfigService();
        await cfg.init();
        final _StubWave7ApiClient api = _StubWave7ApiClient(serverConfig: cfg);

        await tester.pumpWidget(
          await _wrapCompactScaled(
            child: const SuratDetailScreen(suratId: 12),
            apiClient: api,
            serverConfig: cfg,
            user: citizenUser,
          ),
        );
        await tester.pumpAndSettle();

        expect(find.text('REQ-2026-0012'), findsOneWidget);
        expect(find.byKey(const Key('surat_download_pdf_button')), findsOneWidget);
        expect(find.byKey(const Key('surat_show_qr_button')), findsOneWidget);
        expect(tester.takeException(), isNull);
      },
    );

    testWidgets(
      'PengaduanDetailScreen renders assigned RT/Kadus card and responses without overflow',
      (WidgetTester tester) async {
        setCompactViewport(tester);
        final ServerConfigService cfg = ServerConfigService();
        await cfg.init();
        final _StubWave7ApiClient api = _StubWave7ApiClient(serverConfig: cfg);

        await tester.pumpWidget(
          await _wrapCompactScaled(
            child: const PengaduanDetailScreen(pengaduanId: 5),
            apiClient: api,
            serverConfig: cfg,
            user: citizenUser,
          ),
        );
        await tester.pumpAndSettle();

        expect(find.text('ADU-2026-0005'), findsOneWidget);
        expect(find.textContaining('Hendra Wijaya'), findsOneWidget);
        expect(tester.takeException(), isNull);
      },
    );

    testWidgets(
      'RtDisposisiTab renders cleanly at 1.2x scale without overflow',
      (WidgetTester tester) async {
        setCompactViewport(tester);
        final ServerConfigService cfg = ServerConfigService();
        await cfg.init();
        final _StubWave7ApiClient api = _StubWave7ApiClient(serverConfig: cfg);

        await tester.pumpWidget(
          await _wrapCompactScaled(
            child: const Scaffold(
              body: RtDisposisiTab(completedOnly: false),
            ),
            apiClient: api,
            serverConfig: cfg,
            user: rtUser,
          ),
        );
        await tester.pumpAndSettle();

        expect(find.text('ADU-2026-0005'), findsOneWidget);
        expect(find.text('Tugas Aktif'), findsOneWidget);
        expect(tester.takeException(), isNull);
      },
    );

    testWidgets(
      'NotificationsScreen renders cleanly at 1.2x scale without overflow',
      (WidgetTester tester) async {
        setCompactViewport(tester);
        final ServerConfigService cfg = ServerConfigService();
        await cfg.init();
        final _StubWave7ApiClient api = _StubWave7ApiClient(serverConfig: cfg);
        final NotificationProvider notifs = NotificationProvider(
          apiClient: api,
          serverConfig: cfg,
          localGateway: _SilentLocalGateway(),
        );
        await notifs.startForUser(
          rtUser,
          requestOsPermission: false,
          startTimer: false,
        );

        await tester.pumpWidget(
          await _wrapCompactScaled(
            child: const Scaffold(
              body: NotificationsScreen(embedded: true),
            ),
            apiClient: api,
            serverConfig: cfg,
            user: rtUser,
            notifProvider: notifs,
          ),
        );
        await tester.pumpAndSettle();

        expect(find.text('Disposisi Pengaduan Wilayah Baru'), findsOneWidget);
        expect(find.text('Tandai Semua Dibaca'), findsOneWidget);
        expect(tester.takeException(), isNull);
      },
    );

    testWidgets(
      'Offline error state displays friendly Indonesian message, retry, and server settings button',
      (WidgetTester tester) async {
        setCompactViewport(tester);
        final ServerConfigService cfg = ServerConfigService();
        await cfg.init();
        final _StubWave7ApiClient api = _StubWave7ApiClient(
          serverConfig: cfg,
          simulateOffline: true,
        );

        await tester.pumpWidget(
          await _wrapCompactScaled(
            child: const Scaffold(
              body: RtDisposisiTab(completedOnly: false),
            ),
            apiClient: api,
            serverConfig: cfg,
            user: rtUser,
          ),
        );
        await tester.pumpAndSettle();

        expect(find.byType(AppErrorState), findsOneWidget);
        expect(find.text('Coba Lagi'), findsOneWidget);
        expect(find.text('Pengaturan Server'), findsOneWidget);
        expect(tester.takeException(), isNull);

        // Simulasikan koneksi pulih lalu tekan Coba Lagi
        api.simulateOffline = false;
        final Finder retryBtn = find.text('Coba Lagi');
        await tester.ensureVisible(retryBtn);
        await tester.tap(retryBtn);
        await tester.pumpAndSettle();

        expect(find.byType(AppErrorState), findsNothing);
        expect(find.text('ADU-2026-0005'), findsOneWidget);
        expect(tester.takeException(), isNull);
      },
    );

    testWidgets(
      'ProfilDesaScreen & CitizenServicesTab render cleanly at 360x640 @ 1.2x scale with cleanDisplayText',
      (WidgetTester tester) async {
        expect(
          cleanDisplayText('Budi Santoso [DATA SIMULASI]'),
          'Budi Santoso',
        );
        expect(
          cleanDisplayText('[DATA SIMULASI] Berita Desa'),
          'Berita Desa',
        );

        setCompactViewport(tester);
        final ServerConfigService cfg = ServerConfigService();
        await cfg.init();
        final _StubWave7ApiClient api = _StubWave7ApiClient(serverConfig: cfg);

        const ProfilDesaModel sampleProfil = ProfilDesaModel(
          id: 1,
          namaDesa: 'Desa Tanjung Baru [DATA SIMULASI]',
          kecamatan: 'Bahar Selatan',
          kabupaten: 'Muaro Jambi',
          provinsi: 'Jambi',
          kodePos: '36365',
          namaKepalaDesa: 'H. Hendra Wijaya [DATA SIMULASI]',
          jamPelayanan: 'Senin - Jumat 08.00 - 15.00 WIB',
          alamatKantor: 'Jl. Poros Desa Tanjung Baru No. 1',
          visi: '[DATA SIMULASI] Mewujudkan Desa Tanjung Baru yang Maju dan Transparan.',
          misi: '1. Meningkatkan pelayanan publik.\n2. Memperkuat transparansi APBDes.\n3. Mengembangkan ekonomi warga.',
          batasWilayah: <String, String>{
            'utara': 'Desa Bukit Jaya',
            'timur': 'Desa Adipura Kencana',
            'selatan': 'Desa Tri Jaya',
            'barat': 'Desa Mekar Jaya',
          },
        );

        await tester.pumpWidget(
          await _wrapCompactScaled(
            child: const ProfilDesaScreen(initialData: sampleProfil),
            apiClient: api,
            serverConfig: cfg,
            user: citizenUser,
          ),
        );
        await tester.pumpAndSettle();

        expect(find.text('Desa Tanjung Baru'), findsOneWidget);
        await tester.scrollUntilVisible(
          find.text('01'),
          250,
          scrollable: find.byType(Scrollable).first,
        );
        await tester.pumpAndSettle();
        expect(find.text('01'), findsOneWidget);
        expect(find.text('02'), findsOneWidget);
        await tester.scrollUntilVisible(
          find.text('UTARA'),
          250,
          scrollable: find.byType(Scrollable).first,
        );
        await tester.pumpAndSettle();
        expect(find.text('UTARA'), findsOneWidget);
        expect(tester.takeException(), isNull);

        await tester.pumpWidget(
          await _wrapCompactScaled(
            child: Scaffold(
              body: CitizenServicesTab(onSubmittedActivity: () {}),
            ),
            apiClient: api,
            serverConfig: cfg,
            user: citizenUser,
          ),
        );
        await tester.pumpAndSettle();

        expect(find.text('Pengaduan Masyarakat'), findsOneWidget);
        expect(find.text('Buat Aduan'), findsOneWidget);
        expect(find.text('SKD'), findsOneWidget);
        expect(find.text('2 berkas syarat'), findsOneWidget);
        expect(tester.takeException(), isNull);
      },
    );
  });
}

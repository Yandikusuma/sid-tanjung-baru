import 'package:material_ui/material_ui.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sid_tanjung_baru/core/network/api_client.dart';
import 'package:sid_tanjung_baru/core/network/server_config_service.dart';
import 'package:sid_tanjung_baru/core/theme/app_theme.dart';
import 'package:sid_tanjung_baru/core/widgets/app_status_badge.dart';
import 'package:sid_tanjung_baru/features/auth/models/user_model.dart';
import 'package:sid_tanjung_baru/features/auth/providers/auth_provider.dart';
import 'package:sid_tanjung_baru/features/shells/citizen_shell.dart';
import 'package:sid_tanjung_baru/features/shells/rt_kadus_shell.dart';
import 'package:sid_tanjung_baru/main.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  group('1. ServerConfigService URL normalization & preset persistence', () {
    setUp(() {
      SharedPreferences.setMockInitialValues(<String, Object>{});
    });

    test('normalizes scheme, trailing slashes, and /api/v1 suffixes', () {
      expect(
        ServerConfigService.normalizeUrl('192.168.1.25:8000/'),
        'http://192.168.1.25:8000',
      );
      expect(
        ServerConfigService.normalizeUrl('http://10.0.2.2:8000/api/v1///'),
        'http://10.0.2.2:8000',
      );
      expect(
        ServerConfigService.normalizeUrl(' https://desa.local/api '),
        'https://desa.local',
      );
      expect(
        () => ServerConfigService.normalizeUrl('   '),
        throwsA(isA<FormatException>()),
      );
    });

    test('persists default, preset, and custom LAN URL in SharedPreferences',
        () async {
      final ServerConfigService service = ServerConfigService();
      await service.init();
      expect(service.baseUrl, 'http://10.0.2.2:8000');

      await service.applyPreset('usb_reverse');
      expect(service.baseUrl, 'http://127.0.0.1:8000');

      await service.setBaseUrl('192.168.100.5:8000/');
      expect(service.baseUrl, 'http://192.168.100.5:8000');

      // Instansiasi ulang harus memuat alamat tersimpan dari SharedPreferences.
      final ServerConfigService reloaded = ServerConfigService();
      await reloaded.init();
      expect(reloaded.baseUrl, 'http://192.168.100.5:8000');
      expect(reloaded.apiBaseUrl, 'http://192.168.100.5:8000/api/v1');
    });
  });

  group('2. AppStatusBadge semantic mapping', () {
    testWidgets('maps backend statuses to expected Indonesian labels',
        (WidgetTester tester) async {
      await tester.pumpWidget(
        MaterialApp(
          theme: AppTheme.light(),
          home: const Scaffold(
            body: Wrap(
              spacing: 8,
              runSpacing: 8,
              children: <Widget>[
                AppStatusBadge(status: 'disetujui'),
                AppStatusBadge(status: 'perlu_perbaikan'),
                AppStatusBadge(status: 'ditolak'),
                AppStatusBadge(status: 'didisposisikan'),
                AppStatusBadge(status: 'baru'),
              ],
            ),
          ),
        ),
      );

      expect(find.text('Disetujui'), findsOneWidget);
      expect(find.text('Perlu Perbaikan'), findsOneWidget);
      expect(find.text('Ditolak'), findsOneWidget);
      expect(find.text('Didisposisikan'), findsOneWidget);
      expect(find.text('Baru'), findsOneWidget);
    });
  });

  group('3. LoginScreen layout & essential controls', () {
    setUp(() {
      SharedPreferences.setMockInitialValues(<String, Object>{});
    });

    testWidgets(
      'renders email/NIK & password fields, server settings trigger, and QR verify entry without overflow',
      (WidgetTester tester) async {
        // Uji pada layar ringkas 360x640 untuk memastikan bebas layout overflow.
        tester.view.physicalSize = const Size(360, 640);
        tester.view.devicePixelRatio = 1.0;
        addTearDown(() {
          tester.view.resetPhysicalSize();
          tester.view.resetDevicePixelRatio();
        });

        final ServerConfigService serverConfig = ServerConfigService();
        await serverConfig.init();
        final ApiClient apiClient = ApiClient(
          serverConfig: serverConfig,
          tokenStorage: MemoryTokenStorage(),
        );
        final AuthProvider authProvider = AuthProvider(
          apiClient: apiClient,
          initialStatus: AuthStatus.unauthenticated,
        );

        await tester.pumpWidget(
          SidTanjungBaruApp(
            serverConfig: serverConfig,
            apiClient: apiClient,
            authProvider: authProvider,
          ),
        );
        await tester.pumpAndSettle();

        expect(find.byKey(const Key('login_identifier_field')), findsOneWidget);
        expect(find.byKey(const Key('login_password_field')), findsOneWidget);
        expect(find.byKey(const Key('login_submit_button')), findsOneWidget);
        expect(find.byKey(const Key('server_settings_button')), findsOneWidget);
        expect(find.byKey(const Key('open_qr_verify_button')), findsOneWidget);
        expect(find.text('Desa Tanjung Baru'), findsOneWidget);
        expect(find.text('TB'), findsOneWidget);
        expect(
          find.text('Verifikasi Keaslian Surat (Tanpa Login)'),
          findsOneWidget,
        );
        expect(tester.takeException(), isNull);
      },
    );
  });

  group('4. Adaptive Role Shell Routing', () {
    setUp(() {
      SharedPreferences.setMockInitialValues(<String, Object>{});
    });

    testWidgets('routes masyarakat role to CitizenShell with 4 tabs',
        (WidgetTester tester) async {
      final ServerConfigService serverConfig = ServerConfigService();
      await serverConfig.init();
      final ApiClient apiClient = ApiClient(
        serverConfig: serverConfig,
        tokenStorage: MemoryTokenStorage(),
      );
      final AuthProvider authProvider = AuthProvider(
        apiClient: apiClient,
        initialStatus: AuthStatus.authenticated,
        initialUser: const UserModel(
          id: 10,
          nama: 'Budi Santoso [DATA SIMULASI]',
          nik: '1505000000000003',
          email: 'warga1@tanjungbaru.test',
          noHp: '081200000003',
          role: 'masyarakat',
          wilayahDusun: 'Dusun I',
          statusAkun: 'aktif',
        ),
      );

      await tester.pumpWidget(
        SidTanjungBaruApp(
          serverConfig: serverConfig,
          apiClient: apiClient,
          authProvider: authProvider,
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byType(CitizenShell), findsOneWidget);
      expect(find.byType(RtKadusShell), findsNothing);

      final NavigationBar navBar =
          tester.widget<NavigationBar>(find.byType(NavigationBar));
      final List<String> labels = navBar.destinations
          .cast<NavigationDestination>()
          .map((d) => d.label)
          .toList();
      expect(labels, <String>['Beranda', 'Layanan', 'Aktivitas', 'Akun']);
    });

    testWidgets('routes rt_kadus role to RtKadusShell with 4 tabs & dusun header',
        (WidgetTester tester) async {
      final ServerConfigService serverConfig = ServerConfigService();
      await serverConfig.init();
      final ApiClient apiClient = ApiClient(
        serverConfig: serverConfig,
        tokenStorage: MemoryTokenStorage(),
      );
      final AuthProvider authProvider = AuthProvider(
        apiClient: apiClient,
        initialStatus: AuthStatus.authenticated,
        initialUser: const UserModel(
          id: 11,
          nama: 'Hendra Wijaya [DATA SIMULASI]',
          nik: '1505000000000001',
          email: 'kadus1@tanjungbaru.test',
          noHp: '081200000001',
          role: 'rt_kadus',
          wilayahRt: '001',
          wilayahDusun: 'Dusun I',
          statusAkun: 'aktif',
        ),
      );

      await tester.pumpWidget(
        SidTanjungBaruApp(
          serverConfig: serverConfig,
          apiClient: apiClient,
          authProvider: authProvider,
        ),
      );
      await tester.pumpAndSettle();

      expect(find.byType(RtKadusShell), findsOneWidget);
      expect(find.byType(CitizenShell), findsNothing);
      expect(find.textContaining('RT / Kepala Dusun'), findsWidgets);
      expect(find.textContaining('Dusun I'), findsWidgets);

      final NavigationBar navBar =
          tester.widget<NavigationBar>(find.byType(NavigationBar));
      final List<String> labels = navBar.destinations
          .cast<NavigationDestination>()
          .map((d) => d.label)
          .toList();
      expect(labels, <String>['Disposisi', 'Riwayat', 'Notif', 'Akun']);
    });
  });
}

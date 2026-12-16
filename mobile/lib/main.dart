import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import 'core/network/api_client.dart';
import 'core/network/server_config_service.dart';
import 'core/services/file_download_service.dart';
import 'core/services/notification_service.dart';
import 'core/theme/app_theme.dart';
import 'core/widgets/auth_network_image.dart';
import 'features/auth/models/user_model.dart';
import 'features/auth/providers/auth_provider.dart';
import 'features/auth/screens/login_screen.dart';
import 'features/auth/screens/splash_screen.dart';
import 'features/citizen/services/village_api_service.dart';
import 'features/shells/citizen_shell.dart';
import 'features/shells/rt_kadus_shell.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  final ServerConfigService serverConfig = ServerConfigService();
  await serverConfig.init();

  final ApiClient apiClient = ApiClient(serverConfig: serverConfig);
  final AuthProvider authProvider = AuthProvider(apiClient: apiClient);
  final VillageApiService villageApiService =
      VillageApiService(apiClient: apiClient);
  final FileDownloadService fileDownloadService =
      FileDownloadService(apiClient: apiClient);
  final NotificationProvider notificationProvider = NotificationProvider(
    apiClient: apiClient,
    serverConfig: serverConfig,
  );

  runApp(
    SidTanjungBaruApp(
      serverConfig: serverConfig,
      apiClient: apiClient,
      authProvider: authProvider,
      villageApiService: villageApiService,
      fileDownloadService: fileDownloadService,
      notificationProvider: notificationProvider,
      autoCheckSession: true,
      enableNotificationPolling: true,
    ),
  );
}

class SidTanjungBaruApp extends StatefulWidget {
  const SidTanjungBaruApp({
    super.key,
    required this.serverConfig,
    required this.apiClient,
    required this.authProvider,
    this.villageApiService,
    this.fileDownloadService,
    this.notificationProvider,
    this.autoCheckSession = false,
    this.enableNotificationPolling = false,
  });

  final ServerConfigService serverConfig;
  final ApiClient apiClient;
  final AuthProvider authProvider;
  final VillageApiService? villageApiService;
  final FileDownloadService? fileDownloadService;
  final NotificationProvider? notificationProvider;
  final bool autoCheckSession;
  final bool enableNotificationPolling;

  @override
  State<SidTanjungBaruApp> createState() => _SidTanjungBaruAppState();
}

class _SidTanjungBaruAppState extends State<SidTanjungBaruApp>
    with WidgetsBindingObserver {
  late final VillageApiService _villageApiService;
  late final FileDownloadService _fileDownloadService;
  late final NotificationProvider _notificationProvider;
  late final bool _ownsNotificationProvider;
  int? _pollingUserId;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addObserver(this);

    _villageApiService = widget.villageApiService ??
        VillageApiService(apiClient: widget.apiClient);
    _fileDownloadService = widget.fileDownloadService ??
        FileDownloadService(apiClient: widget.apiClient);
    _ownsNotificationProvider = widget.notificationProvider == null;
    _notificationProvider = widget.notificationProvider ??
        NotificationProvider(
          apiClient: widget.apiClient,
          serverConfig: widget.serverConfig,
        );

    widget.authProvider.addListener(_syncNotificationSession);
    _syncNotificationSession();

    if (widget.autoCheckSession) {
      widget.authProvider.checkSession();
    }
  }

  void _syncNotificationSession() {
    if (!widget.enableNotificationPolling) return;

    final AuthProvider auth = widget.authProvider;
    if (auth.isAuthenticated && auth.currentUser != null) {
      final UserModel user = auth.currentUser!;
      if (_pollingUserId != user.id) {
        _pollingUserId = user.id;
        _notificationProvider.startForUser(user);
      }
    } else if (_pollingUserId != null) {
      _pollingUserId = null;
      _notificationProvider.stopAndClear();
      AuthNetworkImage.clearCache();
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (!widget.enableNotificationPolling) return;
    if (state == AppLifecycleState.resumed) {
      _notificationProvider.resumePolling();
    } else if (state == AppLifecycleState.paused ||
        state == AppLifecycleState.inactive ||
        state == AppLifecycleState.detached) {
      _notificationProvider.pausePolling();
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    widget.authProvider.removeListener(_syncNotificationSession);
    _notificationProvider.pausePolling();
    if (_ownsNotificationProvider) {
      _notificationProvider.dispose();
    }
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        ChangeNotifierProvider<ServerConfigService>.value(
          value: widget.serverConfig,
        ),
        Provider<ApiClient>.value(value: widget.apiClient),
        Provider<VillageApiService>.value(value: _villageApiService),
        Provider<FileDownloadService>.value(value: _fileDownloadService),
        ChangeNotifierProvider<AuthProvider>.value(value: widget.authProvider),
        ChangeNotifierProvider<NotificationProvider>.value(
          value: _notificationProvider,
        ),
      ],
      child: MaterialApp(
        title: 'Desa Tanjung Baru',
        debugShowCheckedModeBanner: false,
        theme: AppTheme.light(),
        home: const SidRootRouter(),
      ),
    );
  }
}

/// Menentukan tampilan akar aplikasi secara adaptif berdasarkan status sesi & role.
class SidRootRouter extends StatelessWidget {
  const SidRootRouter({super.key});

  @override
  Widget build(BuildContext context) {
    final AuthProvider auth = context.watch<AuthProvider>();

    if (auth.status == AuthStatus.initial) {
      return const SplashScreen();
    }

    if (auth.status == AuthStatus.authenticated && auth.currentUser != null) {
      final UserModel user = auth.currentUser!;
      if (user.isRtKadus) {
        return const RtKadusShell();
      }
      if (user.isMasyarakat) {
        return const CitizenShell();
      }
    }

    return const LoginScreen();
  }
}

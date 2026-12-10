import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import 'core/network/api_client.dart';
import 'core/network/server_config_service.dart';
import 'core/theme/app_theme.dart';
import 'features/auth/models/user_model.dart';
import 'features/auth/providers/auth_provider.dart';
import 'features/auth/screens/login_screen.dart';
import 'features/auth/screens/splash_screen.dart';
import 'features/shells/citizen_shell.dart';
import 'features/shells/rt_kadus_shell.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  final ServerConfigService serverConfig = ServerConfigService();
  await serverConfig.init();

  final ApiClient apiClient = ApiClient(serverConfig: serverConfig);
  final AuthProvider authProvider = AuthProvider(apiClient: apiClient);

  runApp(
    SidTanjungBaruApp(
      serverConfig: serverConfig,
      apiClient: apiClient,
      authProvider: authProvider,
      autoCheckSession: true,
    ),
  );
}

class SidTanjungBaruApp extends StatefulWidget {
  const SidTanjungBaruApp({
    super.key,
    required this.serverConfig,
    required this.apiClient,
    required this.authProvider,
    this.autoCheckSession = false,
  });

  final ServerConfigService serverConfig;
  final ApiClient apiClient;
  final AuthProvider authProvider;
  final bool autoCheckSession;

  @override
  State<SidTanjungBaruApp> createState() => _SidTanjungBaruAppState();
}

class _SidTanjungBaruAppState extends State<SidTanjungBaruApp> {
  @override
  void initState() {
    super.initState();
    if (widget.autoCheckSession) {
      widget.authProvider.checkSession();
    }
  }

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        ChangeNotifierProvider<ServerConfigService>.value(
          value: widget.serverConfig,
        ),
        Provider<ApiClient>.value(value: widget.apiClient),
        ChangeNotifierProvider<AuthProvider>.value(value: widget.authProvider),
      ],
      child: MaterialApp(
        title: 'SID Tanjung Baru',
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

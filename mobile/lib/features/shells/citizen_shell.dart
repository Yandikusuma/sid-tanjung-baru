import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/services/notification_service.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_card.dart';
import '../auth/models/user_model.dart';
import '../auth/providers/auth_provider.dart';
import '../auth/screens/account_screen.dart';
import '../citizen/screens/citizen_activity_tab.dart';
import '../citizen/screens/citizen_home_tab.dart';
import '../citizen/screens/citizen_services_tab.dart';
import '../citizen/screens/pengaduan_detail_screen.dart';
import '../citizen/screens/surat_detail_screen.dart';
import '../verification/screens/qr_verify_screen.dart';

/// Adaptive Navigation Shell lengkap untuk pengguna ber-role `masyarakat` (4 Tab).
class CitizenShell extends StatefulWidget {
  const CitizenShell({super.key});

  @override
  State<CitizenShell> createState() => _CitizenShellState();
}

class _CitizenShellState extends State<CitizenShell> {
  int _currentIndex = 0;

  final GlobalKey<CitizenHomeTabState> _homeTabKey =
      GlobalKey<CitizenHomeTabState>();
  final GlobalKey<CitizenActivityTabState> _activityTabKey =
      GlobalKey<CitizenActivityTabState>();

  static const List<String> _tabTitles = <String>[
    'Beranda',
    'Layanan',
    'Aktivitas',
    'Akun',
  ];

  void _openQrVerify() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => const QrVerifyScreen()),
    );
  }

  void _switchToTab(int index) {
    setState(() => _currentIndex = index);
    if (index == 0) {
      _homeTabKey.currentState?.reload();
    } else if (index == 2) {
      _activityTabKey.currentState?.reload();
    }
  }

  void _handlePendingNotification(NotificationProvider notifProvider) {
    final NotificationTarget? target = notifProvider.consumePendingNavigation();
    if (target == null) return;

    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final String ref = target.referensiTipe.toLowerCase();
      if (ref.contains('surat')) {
        Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) => SuratDetailScreen(suratId: target.referensiId),
          ),
        );
      } else if (ref.contains('pengaduan')) {
        Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) =>
                PengaduanDetailScreen(pengaduanId: target.referensiId),
          ),
        );
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    final UserModel? user = context.watch<AuthProvider>().currentUser;
    final NotificationProvider notifProvider =
        context.watch<NotificationProvider>();

    if (notifProvider.pendingNavigation != null) {
      _handlePendingNotification(notifProvider);
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        toolbarHeight: 62,
        titleSpacing: AppSpacing.lg,
        title: Row(
          children: <Widget>[
            const SidMonogram(size: 34),
            const SizedBox(width: AppSpacing.md),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: <Widget>[
                  Text(
                    _tabTitles[_currentIndex],
                    style: AppTypography.sectionTitle,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  Text(
                    'Desa Tanjung Baru • ${user?.displayWilayah ?? 'Warga Desa'}',
                    style: AppTypography.caption,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
              ),
            ),
          ],
        ),
        actions: <Widget>[
          IconButton(
            tooltip: 'Verifikasi QR Dokumen',
            onPressed: _openQrVerify,
            icon: const Icon(
              LucideIcons.qrCode,
              size: 20,
              color: AppColors.primary,
            ),
          ),
          const SizedBox(width: AppSpacing.xs),
        ],
      ),
      body: IndexedStack(
        index: _currentIndex,
        children: <Widget>[
          CitizenHomeTab(
            key: _homeTabKey,
            onGoToServices: () => _switchToTab(1),
            onGoToActivity: () => _switchToTab(2),
          ),
          CitizenServicesTab(
            onSubmittedActivity: () {
              _homeTabKey.currentState?.reload();
              _switchToTab(2);
            },
          ),
          CitizenActivityTab(
            key: _activityTabKey,
            onGoToServices: () => _switchToTab(1),
          ),
          const AccountScreen(),
        ],
      ),
      bottomNavigationBar: Container(
        decoration: const BoxDecoration(
          border: Border(top: BorderSide(color: AppColors.border, width: 1)),
        ),
        child: NavigationBar(
          selectedIndex: _currentIndex,
          onDestinationSelected: _switchToTab,
          destinations: const <NavigationDestination>[
            NavigationDestination(
              icon: Icon(LucideIcons.house),
              selectedIcon: Icon(LucideIcons.house),
              label: 'Beranda',
            ),
            NavigationDestination(
              icon: Icon(LucideIcons.fileText),
              selectedIcon: Icon(LucideIcons.fileText),
              label: 'Layanan',
            ),
            NavigationDestination(
              icon: Icon(LucideIcons.activity),
              selectedIcon: Icon(LucideIcons.activity),
              label: 'Aktivitas',
            ),
            NavigationDestination(
              icon: Icon(LucideIcons.user),
              selectedIcon: Icon(LucideIcons.user),
              label: 'Akun',
            ),
          ],
        ),
      ),
    );
  }
}

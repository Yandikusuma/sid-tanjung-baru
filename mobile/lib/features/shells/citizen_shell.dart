import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/services/notification_service.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../citizen/screens/citizen_activity_tab.dart';
import '../citizen/screens/citizen_home_tab.dart';
import '../citizen/screens/citizen_services_tab.dart';
import '../citizen/screens/pengaduan_detail_screen.dart';
import '../citizen/screens/surat_detail_screen.dart';
import '../auth/screens/account_screen.dart';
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

  static const List<(String, String)> _tabHeaders = <(String, String)>[
    ('Beranda', 'Desa Tanjung Baru'),
    ('Layanan Desa', 'Pengajuan surat & pengaduan warga'),
    ('Aktivitas Layanan', 'Pantau progres surat & pengaduan Anda'),
    ('Akun Saya', 'Desa Tanjung Baru • Profil & keamanan'),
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

  PreferredSizeWidget? _buildAppBar() {
    // Tab Beranda menggunakan hero gelap terintegrasi penuh tanpa AppBar redundan.
    if (_currentIndex == 0) return null;

    final (String title, String subtitle) = _tabHeaders[_currentIndex];
    return AppBar(
      toolbarHeight: 64,
      titleSpacing: AppSpacing.lg,
      title: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          Text(
            title,
            style: AppTypography.sectionTitle.copyWith(fontSize: 17),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
          const SizedBox(height: 1),
          Text(
            subtitle,
            style: AppTypography.caption,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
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
    );
  }

  @override
  Widget build(BuildContext context) {
    final NotificationProvider notifProvider =
        context.watch<NotificationProvider>();

    if (notifProvider.pendingNavigation != null) {
      _handlePendingNotification(notifProvider);
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: _buildAppBar(),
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
          color: AppColors.surface,
          border: Border(top: BorderSide(color: AppColors.border, width: 1)),
          boxShadow: <BoxShadow>[
            BoxShadow(
              color: Color(0x0A222A23),
              blurRadius: 12,
              offset: Offset(0, -2),
            ),
          ],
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

import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../core/services/notification_service.dart';
import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../auth/models/user_model.dart';
import '../auth/providers/auth_provider.dart';
import '../auth/screens/account_screen.dart';
import '../notifications/screens/notifications_screen.dart';
import '../rt_kadus/screens/rt_disposisi_tab.dart';
import '../rt_kadus/screens/rt_pengaduan_detail_screen.dart';
import '../verification/screens/qr_verify_screen.dart';

/// Adaptive Navigation Shell lengkap khusus untuk pengguna ber-role `rt_kadus` (4 Tab).
class RtKadusShell extends StatefulWidget {
  const RtKadusShell({super.key});

  @override
  State<RtKadusShell> createState() => _RtKadusShellState();
}

class _RtKadusShellState extends State<RtKadusShell> {
  int _currentIndex = 0;

  final GlobalKey<RtDisposisiTabState> _activeTabKey =
      GlobalKey<RtDisposisiTabState>();
  final GlobalKey<RtDisposisiTabState> _historyTabKey =
      GlobalKey<RtDisposisiTabState>();

  static const List<String> _tabTitles = <String>[
    'Disposisi Lapangan',
    'Riwayat Penyelesaian',
    'Notifikasi Tugas',
    'Akun Petugas',
  ];

  void _openQrVerify() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => const QrVerifyScreen()),
    );
  }

  void _switchToTab(int index) {
    setState(() => _currentIndex = index);
    if (index == 0) {
      _activeTabKey.currentState?.reload();
    } else if (index == 1) {
      _historyTabKey.currentState?.reload();
    } else if (index == 2) {
      context.read<NotificationProvider>().loadInitial();
    }
  }

  void _handlePendingNotification(NotificationProvider notifProvider) {
    final NotificationTarget? target = notifProvider.consumePendingNavigation();
    if (target == null) return;

    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final String ref = target.referensiTipe.toLowerCase();
      if (ref.contains('pengaduan') || ref.contains('disposisi')) {
        Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) =>
                RtPengaduanDetailScreen(pengaduanId: target.referensiId),
          ),
        );
      }
    });
  }

  PreferredSizeWidget? _buildAppBar(String wilayah) {
    // Tab 0 (Disposisi) menggunakan hero gelap terintegrasi penuh setara CitizenHomeTab.
    if (_currentIndex == 0) return null;

    return AppBar(
      toolbarHeight: 64,
      titleSpacing: AppSpacing.lg,
      title: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          Text(
            _tabTitles[_currentIndex],
            style: AppTypography.sectionTitle.copyWith(fontSize: 17),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
          const SizedBox(height: 1),
          Text(
            'RT / Kepala Dusun • $wilayah',
            style: AppTypography.caption.copyWith(
              color: AppColors.secondary,
              fontWeight: FontWeight.w600,
            ),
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
    final UserModel? user = context.watch<AuthProvider>().currentUser;
    final NotificationProvider notifProvider =
        context.watch<NotificationProvider>();
    final int unreadCount = notifProvider.unreadCount;
    final String wilayah = user?.displayWilayah ?? 'Desa Tanjung Baru';

    if (notifProvider.pendingNavigation != null) {
      _handlePendingNotification(notifProvider);
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: _buildAppBar(wilayah),
      body: IndexedStack(
        index: _currentIndex,
        children: <Widget>[
          RtDisposisiTab(
            key: _activeTabKey,
            completedOnly: false,
            onDataMutated: () => _historyTabKey.currentState?.reload(),
            onOpenQrVerify: _openQrVerify,
            onOpenNotifications: () => _switchToTab(2),
          ),
          RtDisposisiTab(
            key: _historyTabKey,
            completedOnly: true,
          ),
          const NotificationsScreen(embedded: true),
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
          destinations: <NavigationDestination>[
            const NavigationDestination(
              icon: Icon(LucideIcons.clipboardList),
              selectedIcon: Icon(LucideIcons.clipboardList),
              label: 'Disposisi',
            ),
            const NavigationDestination(
              icon: Icon(LucideIcons.history),
              selectedIcon: Icon(LucideIcons.history),
              label: 'Riwayat',
            ),
            NavigationDestination(
              icon: _NotifBellIcon(unreadCount: unreadCount),
              selectedIcon: _NotifBellIcon(unreadCount: unreadCount),
              label: 'Notif',
            ),
            const NavigationDestination(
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

class _NotifBellIcon extends StatelessWidget {
  const _NotifBellIcon({required this.unreadCount});

  final int unreadCount;

  @override
  Widget build(BuildContext context) {
    if (unreadCount <= 0) {
      return const Icon(LucideIcons.bell);
    }

    return Stack(
      clipBehavior: Clip.none,
      children: <Widget>[
        const Icon(LucideIcons.bell),
        Positioned(
          top: -3,
          right: -5,
          child: Container(
            constraints: const BoxConstraints(minWidth: 15, minHeight: 15),
            padding: const EdgeInsets.symmetric(horizontal: 3),
            decoration: const BoxDecoration(
              color: AppColors.warmAccent,
              borderRadius: AppRadii.smRadius,
            ),
            alignment: Alignment.center,
            child: Text(
              unreadCount > 9 ? '9+' : '$unreadCount',
              style: const TextStyle(
                fontFamily: AppTypography.fontFamily,
                fontSize: 9,
                fontWeight: FontWeight.w700,
                color: AppColors.surface,
              ),
            ),
          ),
        ),
      ],
    );
  }
}

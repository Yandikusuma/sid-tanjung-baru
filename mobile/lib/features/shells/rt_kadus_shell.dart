import 'package:material_ui/material_ui.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:provider/provider.dart';

import '../../core/theme/app_colors.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_button.dart';
import '../../core/widgets/app_card.dart';
import '../../core/widgets/app_status_badge.dart';
import '../auth/models/user_model.dart';
import '../auth/providers/auth_provider.dart';
import '../auth/screens/account_screen.dart';
import '../verification/screens/qr_verify_screen.dart';

/// Adaptive Navigation Shell khusus untuk pengguna ber-role `rt_kadus` (4 Tab).
class RtKadusShell extends StatefulWidget {
  const RtKadusShell({super.key});

  @override
  State<RtKadusShell> createState() => _RtKadusShellState();
}

class _RtKadusShellState extends State<RtKadusShell> {
  int _currentIndex = 0;

  static const List<String> _tabTitles = <String>[
    'Disposisi',
    'Riwayat',
    'Notif',
    'Akun',
  ];

  void _openQrVerify() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => const QrVerifyScreen()),
    );
  }

  @override
  Widget build(BuildContext context) {
    final UserModel? user = context.watch<AuthProvider>().currentUser;
    final String wilayah = user?.displayWilayah ?? 'Desa Tanjung Baru';

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        toolbarHeight: 64,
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
                    'RT / Kepala Dusun • ${_tabTitles[_currentIndex]}',
                    style: AppTypography.sectionTitle.copyWith(fontSize: 15),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  Text(
                    wilayah,
                    style: AppTypography.caption.copyWith(
                      color: AppColors.secondary,
                      fontWeight: FontWeight.w600,
                    ),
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
          _RtPlaceholderTab(
            icon: LucideIcons.clipboardList,
            title: 'Daftar Disposisi Lapangan',
            wilayah: wilayah,
            subtitle:
                'Daftar pengaduan masyarakat yang didisposisikan Staf Desa ke wilayah Anda beserta tombol tindak lanjut lapangan akan aktif pada tahap Wave 6B.',
            onOpenQrVerify: _openQrVerify,
          ),
          _RtPlaceholderTab(
            icon: LucideIcons.history,
            title: 'Riwayat Tindak Lanjut',
            wilayah: wilayah,
            subtitle:
                'Arsip laporan pengaduan yang telah diselesaikan beserta foto bukti penyelesaian lapangan akan tampil pada tahap Wave 6B.',
            onOpenQrVerify: _openQrVerify,
          ),
          _RtPlaceholderTab(
            icon: LucideIcons.bell,
            title: 'Notifikasi Disposisi',
            wilayah: wilayah,
            subtitle:
                'Pemberitahuan otomatis saat Staf Desa menugaskan pengaduan baru ke wilayah Anda akan aktif bersama polling notifikasi lokal pada Wave 6B.',
            onOpenQrVerify: _openQrVerify,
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
          onDestinationSelected: (index) {
            setState(() => _currentIndex = index);
          },
          destinations: const <NavigationDestination>[
            NavigationDestination(
              icon: Icon(LucideIcons.clipboardList),
              selectedIcon: Icon(LucideIcons.clipboardList),
              label: 'Disposisi',
            ),
            NavigationDestination(
              icon: Icon(LucideIcons.history),
              selectedIcon: Icon(LucideIcons.history),
              label: 'Riwayat',
            ),
            NavigationDestination(
              icon: Icon(LucideIcons.bell),
              selectedIcon: Icon(LucideIcons.bell),
              label: 'Notif',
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

class _RtPlaceholderTab extends StatelessWidget {
  const _RtPlaceholderTab({
    required this.icon,
    required this.title,
    required this.wilayah,
    required this.subtitle,
    required this.onOpenQrVerify,
  });

  final IconData icon;
  final String title;
  final String wilayah;
  final String subtitle;
  final VoidCallback onOpenQrVerify;

  @override
  Widget build(BuildContext context) {
    final UserModel? user = context.watch<AuthProvider>().currentUser;

    return ListView(
      padding: const EdgeInsets.all(AppSpacing.lg),
      children: <Widget>[
        AppCard(
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Row(
                children: <Widget>[
                  Container(
                    width: 44,
                    height: 44,
                    decoration: const BoxDecoration(
                      color: AppColors.mutedSurface,
                      borderRadius: AppRadii.smRadius,
                    ),
                    child: Icon(icon, size: 22, color: AppColors.primary),
                  ),
                  const SizedBox(width: AppSpacing.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Text(title, style: AppTypography.sectionTitle),
                        const SizedBox(height: 2),
                        Text(
                          '${user?.nama ?? 'Petugas Wilayah'} • $wilayah',
                          style: AppTypography.caption,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.md),
              const Wrap(
                spacing: AppSpacing.sm,
                runSpacing: AppSpacing.xs,
                children: <Widget>[
                  AppStatusBadge(status: 'rt_kadus'),
                  AppStatusBadge(
                    status: 'wave_6b',
                    customLabel: 'Siap di Wave 6B',
                    customTone: AppBadgeTone.info,
                    customIcon: LucideIcons.clock,
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.md),
              Text(subtitle, style: AppTypography.bodySecondary),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.lg),
        AppCard(
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: <Widget>[
              const Text(
                'Verifikasi Dokumen Lapangan',
                style: AppTypography.cardTitle,
              ),
              const SizedBox(height: AppSpacing.xs),
              Text(
                'Gunakan pemindai QR untuk memverifikasi surat resmi Desa Tanjung Baru yang ditunjukkan warga di lapangan.',
                style: AppTypography.caption,
              ),
              const SizedBox(height: AppSpacing.md),
              AppButton(
                label: 'Verifikasi QR Dokumen',
                icon: LucideIcons.qrCode,
                variant: AppButtonVariant.primary,
                onPressed: onOpenQrVerify,
              ),
            ],
          ),
        ),
      ],
    );
  }
}

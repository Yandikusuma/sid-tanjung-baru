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

/// Adaptive Navigation Shell untuk pengguna ber-role `masyarakat` (4 Tab).
class CitizenShell extends StatefulWidget {
  const CitizenShell({super.key});

  @override
  State<CitizenShell> createState() => _CitizenShellState();
}

class _CitizenShellState extends State<CitizenShell> {
  int _currentIndex = 0;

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

  @override
  Widget build(BuildContext context) {
    final UserModel? user = context.watch<AuthProvider>().currentUser;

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
          _CitizenPlaceholderTab(
            icon: LucideIcons.house,
            title: 'Beranda Layanan Desa',
            subtitle:
                'Ringkasan profil Desa Tanjung Baru, berita publik, dan transparansi APBDes akan hadir pada tahap Wave 6B.',
            highlights: const <_FeatureItem>[
              _FeatureItem(
                icon: LucideIcons.megaphone,
                title: 'Informasi Publik & Profil Desa',
                description: 'Berita, pengumuman, dan agenda kegiatan desa.',
              ),
              _FeatureItem(
                icon: LucideIcons.wallet,
                title: 'Transparansi APBDes',
                description: 'Realisasi pendapatan dan belanja desa per tahun.',
              ),
            ],
            onOpenQrVerify: _openQrVerify,
          ),
          _CitizenPlaceholderTab(
            icon: LucideIcons.fileText,
            title: 'Layanan Surat & Pengaduan',
            subtitle:
                'Formulir pengajuan 7 jenis surat keterangan dan penyampaian pengaduan masyarakat disiapkan pada tahap Wave 6B.',
            highlights: const <_FeatureItem>[
              _FeatureItem(
                icon: LucideIcons.fileCheck,
                title: 'Pengajuan Surat Online',
                description: 'Unggah syarat berkas, perbaikan, dan unduh PDF resmi.',
              ),
              _FeatureItem(
                icon: LucideIcons.send,
                title: 'Pengaduan Masyarakat',
                description: 'Laporkan kendala wilayah beserta bukti foto lapangan.',
              ),
            ],
            onOpenQrVerify: _openQrVerify,
          ),
          _CitizenPlaceholderTab(
            icon: LucideIcons.activity,
            title: 'Aktivitas & Notifikasi',
            subtitle:
                'Pelacakan status surat real-time, kode cetak QR, serta notifikasi lokal akan terhubung pada tahap Wave 6B.',
            highlights: const <_FeatureItem>[
              _FeatureItem(
                icon: LucideIcons.bell,
                title: 'Notifikasi Status Layanan',
                description: 'Pemberitahuan otomatis saat surat disetujui atau ditanggapi.',
              ),
              _FeatureItem(
                icon: LucideIcons.qrCode,
                title: 'Kartu Cetak Cepat QR',
                description: 'Tunjukkan QR / kode TB-XXXXXX di loket kantor desa.',
              ),
            ],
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

class _FeatureItem {
  const _FeatureItem({
    required this.icon,
    required this.title,
    required this.description,
  });

  final IconData icon;
  final String title;
  final String description;
}

class _CitizenPlaceholderTab extends StatelessWidget {
  const _CitizenPlaceholderTab({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.highlights,
    required this.onOpenQrVerify,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final List<_FeatureItem> highlights;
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
                          user != null ? 'Halo, ${user.nama}' : 'Portal Warga',
                          style: AppTypography.caption,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.md),
              const AppStatusBadge(
                status: 'wave_6b',
                customLabel: 'Siap di Wave 6B',
                customTone: AppBadgeTone.info,
                customIcon: LucideIcons.clock,
              ),
              const SizedBox(height: AppSpacing.md),
              Text(subtitle, style: AppTypography.bodySecondary),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.lg),
        ...highlights.map(
          (item) => Padding(
            padding: const EdgeInsets.only(bottom: AppSpacing.sm),
            child: AppCard(
              padding: const EdgeInsets.all(AppSpacing.md),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Container(
                    width: 38,
                    height: 38,
                    decoration: const BoxDecoration(
                      color: AppColors.mutedSurface,
                      borderRadius: AppRadii.smRadius,
                    ),
                    child: Icon(
                      item.icon,
                      size: 18,
                      color: AppColors.secondary,
                    ),
                  ),
                  const SizedBox(width: AppSpacing.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Text(item.title, style: AppTypography.label),
                        const SizedBox(height: 2),
                        Text(item.description, style: AppTypography.caption),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        AppCard(
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: <Widget>[
              const Text(
                'Aksi Aktif Tersedia',
                style: AppTypography.cardTitle,
              ),
              const SizedBox(height: AppSpacing.xs),
              Text(
                'Anda sudah dapat memverifikasi keaslian QR Code surat resmi Desa Tanjung Baru secara langsung.',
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

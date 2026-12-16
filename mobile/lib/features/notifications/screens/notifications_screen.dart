import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../../core/services/notification_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_states.dart';
import '../../auth/models/user_model.dart';
import '../../auth/providers/auth_provider.dart';
import '../../citizen/screens/pengaduan_detail_screen.dart';
import '../../citizen/screens/surat_detail_screen.dart';
import '../../rt_kadus/screens/rt_pengaduan_detail_screen.dart';

/// Halaman Pusat Notifikasi (UC-10).
/// Digunakan baik sebagai halaman mandiri (dari lonceng Beranda Warga) maupun
/// tersemat langsung di tab `Notif` pada `RtKadusShell`.
class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key, this.embedded = false});

  final bool embedded;

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  bool _markingAll = false;

  Future<void> _markAllRead() async {
    if (_markingAll) return;
    setState(() => _markingAll = true);
    try {
      await context.read<NotificationProvider>().markAllAsRead();
      if (!mounted) return;
      AppToast.showSuccess(context, 'Seluruh notifikasi ditandai sudah dibaca.');
    } catch (_) {
      if (!mounted) return;
      AppToast.showError(context, 'Gagal memperbarui status notifikasi.');
    } finally {
      if (mounted) setState(() => _markingAll = false);
    }
  }

  Future<void> _onTapItem(NotifikasiModel item) async {
    final NotificationProvider notifProvider =
        context.read<NotificationProvider>();
    final UserModel? user = context.read<AuthProvider>().currentUser;

    if (!item.dibaca) {
      try {
        await notifProvider.markAsRead(item.id);
      } catch (_) {
        // Tetap buka halaman detail meskipun penandaan dibaca gagal sementara.
      }
    }

    if (!mounted || item.referensiId == null || item.referensiId! <= 0) return;

    final String ref = (item.referensiTipe ?? item.tipe).toLowerCase();
    if (ref.contains('surat') && (user?.isMasyarakat ?? false)) {
      await Navigator.of(context).push(
        MaterialPageRoute<void>(
          builder: (_) => SuratDetailScreen(suratId: item.referensiId!),
        ),
      );
      return;
    }

    if (ref.contains('pengaduan') || ref.contains('disposisi')) {
      if (user?.isRtKadus ?? false) {
        await Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) =>
                RtPengaduanDetailScreen(pengaduanId: item.referensiId!),
          ),
        );
      } else {
        await Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) =>
                PengaduanDetailScreen(pengaduanId: item.referensiId!),
          ),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final NotificationProvider provider = context.watch<NotificationProvider>();
    final Widget body = _buildBody(provider);

    if (widget.embedded) {
      return body;
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Notifikasi'),
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.of(context).pop(),
          icon: const Icon(LucideIcons.arrowLeft, size: 20),
        ),
        actions: <Widget>[
          if (provider.unreadCount > 0)
            TextButton.icon(
              onPressed: _markingAll ? null : _markAllRead,
              icon: const Icon(
                LucideIcons.checkCheck,
                size: 16,
                color: AppColors.primary,
              ),
              label: Text(
                'Baca Semua',
                style: AppTypography.caption.copyWith(
                  color: AppColors.primary,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
        ],
      ),
      body: SafeArea(
        top: false,
        bottom: true,
        child: body,
      ),
    );
  }

  Widget _buildBody(NotificationProvider provider) {
    return RefreshIndicator(
      color: AppColors.primary,
      onRefresh: () => provider.loadInitial(),
      child: ListView(
        padding: EdgeInsets.fromLTRB(
          AppSpacing.lg,
          AppSpacing.lg,
          AppSpacing.lg,
          MediaQuery.paddingOf(context).bottom + 24,
        ),
        children: <Widget>[
          if (widget.embedded) ...<Widget>[
            Wrap(
              alignment: WrapAlignment.spaceBetween,
              crossAxisAlignment: WrapCrossAlignment.center,
              spacing: AppSpacing.sm,
              runSpacing: AppSpacing.xs,
              children: <Widget>[
                Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    const Text(
                      'Pemberitahuan Masuk',
                      style: AppTypography.sectionTitle,
                    ),
                    Text(
                      provider.unreadCount > 0
                          ? '${provider.unreadCount} notifikasi belum dibaca'
                          : 'Semua notifikasi sudah dibaca',
                      style: AppTypography.caption,
                    ),
                  ],
                ),
                if (provider.unreadCount > 0)
                  TextButton.icon(
                    onPressed: _markingAll ? null : _markAllRead,
                    icon: const Icon(
                      LucideIcons.checkCheck,
                      size: 16,
                      color: AppColors.primary,
                    ),
                    label: Text(
                      'Tandai Semua Dibaca',
                      style: AppTypography.caption.copyWith(
                        color: AppColors.primary,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: AppSpacing.md),
          ],

          if (provider.isLoading && provider.items.isEmpty)
            ...List<Widget>.generate(
              3,
              (_) => const Padding(
                padding: EdgeInsets.only(bottom: AppSpacing.sm),
                child: AppCard(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      AppLoadingSkeleton(width: 160, height: 16),
                      SizedBox(height: AppSpacing.xs),
                      AppLoadingSkeleton(height: 14),
                      SizedBox(height: AppSpacing.xs),
                      AppLoadingSkeleton(width: 120, height: 12),
                    ],
                  ),
                ),
              ),
            )
          else if (provider.errorMessage != null && provider.items.isEmpty)
            AppErrorState(
              title: 'Notifikasi Gagal Dimuat',
              message: provider.errorMessage!,
              onRetry: () => provider.loadInitial(),
            )
          else if (provider.items.isEmpty)
            const AppEmptyState(
              icon: LucideIcons.bell,
              title: 'Belum Ada Notifikasi',
              message:
                  'Pembaruan status surat, tanggapan pengaduan, atau disposisi lapangan akan muncul otomatis di sini.',
            )
          else
            ...provider.items.map((item) {
              final bool unread = !item.dibaca;
              final IconData icon = _iconForType(item.referensiTipe ?? item.tipe);
              return Padding(
                padding: const EdgeInsets.only(bottom: AppSpacing.sm),
                child: AppCard(
                  backgroundColor: unread
                      ? AppColors.surface
                      : AppColors.background,
                  borderColor: unread
                      ? AppColors.warmAccent.withValues(alpha: 0.45)
                      : AppColors.border,
                  onTap: () => _onTapItem(item),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Container(
                        width: 40,
                        height: 40,
                        decoration: BoxDecoration(
                          color: unread
                              ? AppColors.warningBg
                              : AppColors.mutedSurface,
                          borderRadius: AppRadii.smRadius,
                        ),
                        child: Icon(
                          icon,
                          size: 18,
                          color: unread
                              ? AppColors.warmAccent
                              : AppColors.earthFiber,
                        ),
                      ),
                      const SizedBox(width: AppSpacing.md),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: <Widget>[
                            Row(
                              crossAxisAlignment: CrossAxisAlignment.center,
                              children: <Widget>[
                                Expanded(
                                  child: Text(
                                    item.judul,
                                    style: unread
                                        ? AppTypography.cardTitle
                                        : AppTypography.label,
                                  ),
                                ),
                                if (unread)
                                  Container(
                                    width: 9,
                                    height: 9,
                                    margin: const EdgeInsets.only(left: 8),
                                    decoration: const BoxDecoration(
                                      color: AppColors.warmAccent,
                                      shape: BoxShape.circle,
                                    ),
                                  ),
                              ],
                            ),
                            const SizedBox(height: 4),
                            Text(
                              item.pesan,
                              style: AppTypography.bodySecondary.copyWith(
                                fontSize: 13,
                                color: unread
                                    ? AppColors.textPrimary
                                    : AppColors.textSecondary,
                              ),
                            ),
                            const SizedBox(height: 6),
                            Text(
                              AppFormatters.dateTime(item.createdAt),
                              style: AppTypography.tabular(AppTypography.caption),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              );
            }),
          const SizedBox(height: AppSpacing.xl),
        ],
      ),
    );
  }

  IconData _iconForType(String raw) {
    final String lower = raw.toLowerCase();
    if (lower.contains('surat')) return LucideIcons.fileText;
    if (lower.contains('disposisi')) return LucideIcons.clipboardList;
    if (lower.contains('pengaduan')) return LucideIcons.messageSquare;
    return LucideIcons.bell;
  }
}

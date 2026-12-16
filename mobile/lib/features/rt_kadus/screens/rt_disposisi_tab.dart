import 'package:flutter/services.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/services/notification_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_motion.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/app_status_badge.dart';
import '../../auth/models/user_model.dart';
import '../../auth/providers/auth_provider.dart';
import '../../auth/widgets/server_settings_sheet.dart';
import '../../citizen/models/village_models.dart';
import '../../citizen/services/village_api_service.dart';
import '../../notifications/screens/notifications_screen.dart';
import '../../verification/screens/qr_verify_screen.dart';
import 'rt_pengaduan_detail_screen.dart';

/// Tab 1 (`Disposisi` aktif) & Tab 2 (`Riwayat` selesai) untuk shell RT / Kepala Dusun (UC-11).
class RtDisposisiTab extends StatefulWidget {
  const RtDisposisiTab({
    super.key,
    required this.completedOnly,
    this.onDataMutated,
    this.onOpenQrVerify,
    this.onOpenNotifications,
  });

  final bool completedOnly;
  final VoidCallback? onDataMutated;
  final VoidCallback? onOpenQrVerify;
  final VoidCallback? onOpenNotifications;

  @override
  State<RtDisposisiTab> createState() => RtDisposisiTabState();
}

class RtDisposisiTabState extends State<RtDisposisiTab> {
  String _statusFilter = ''; // '' = Semua Aktif, 'didisposisikan', 'diproses'
  RtPengaduanSummary _summary = const RtPengaduanSummary(aktif: 0, selesai: 0);
  List<PengaduanModel> _items = <PengaduanModel>[];
  bool _isLoading = true;
  String? _error;
  bool _isConnectionError = false;

  @override
  void initState() {
    super.initState();
    reload();
  }

  Future<void> reload() async {
    setState(() {
      _isLoading = true;
      _error = null;
      _isConnectionError = false;
    });

    try {
      final String? queryStatus = widget.completedOnly
          ? 'selesai'
          : (_statusFilter.isEmpty ? null : _statusFilter);

      final RtPengaduanListResult res = await context
          .read<VillageApiService>()
          .fetchRtPengaduan(status: queryStatus);

      if (!mounted) return;
      final List<PengaduanModel> filtered = widget.completedOnly
          ? res.items.where((e) => e.isCompleted).toList()
          : res.items
              .where((e) =>
                  e.status == 'didisposisikan' || e.status == 'diproses')
              .toList();

      setState(() {
        _summary = res.summary;
        _items = filtered;
        _isLoading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _error = e.message;
        _isConnectionError = e.isConnectionError;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _error = widget.completedOnly
            ? 'Gagal memuat riwayat penyelesaian tugas.'
            : 'Gagal memuat daftar disposisi lapangan.';
      });
    }
  }

  Future<void> _openDetail(PengaduanModel item) async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => RtPengaduanDetailScreen(
          pengaduanId: item.id,
          initialSummary: item,
        ),
      ),
    );
    if (!mounted) return;
    await reload();
    widget.onDataMutated?.call();
  }

  void _handleOpenQr() {
    if (widget.onOpenQrVerify != null) {
      widget.onOpenQrVerify!();
      return;
    }
    Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => const QrVerifyScreen()),
    );
  }

  void _handleOpenNotif() {
    if (widget.onOpenNotifications != null) {
      widget.onOpenNotifications!();
      return;
    }
    Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => const NotificationsScreen()),
    );
  }

  @override
  Widget build(BuildContext context) {
    final UserModel? user = context.watch<AuthProvider>().currentUser;
    final int unread = context.watch<NotificationProvider>().unreadCount;
    final double topInset = MediaQuery.paddingOf(context).top;
    final String officerName = cleanDisplayText(user?.nama);
    final String wilayah = user?.displayWilayah ?? 'Desa Tanjung Baru';

    if (widget.completedOnly) {
      return RefreshIndicator(
        color: AppColors.primary,
        onRefresh: reload,
        child: ListView(
          padding: const EdgeInsets.all(AppSpacing.lg),
          children: <Widget>[
            const Text(
              'Arsip Penyelesaian Lapangan',
              style: AppTypography.sectionTitle,
            ),
            const SizedBox(height: 4),
            Text(
              'Daftar pengaduan yang telah Anda selesaikan beserta bukti dokumentasi lapangan.',
              style: AppTypography.caption,
            ),
            const SizedBox(height: AppSpacing.md),
            ..._buildListBody(),
            const SizedBox(height: AppSpacing.xl),
          ],
        ),
      );
    }

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
      ),
      child: RefreshIndicator(
        color: AppColors.primary,
        onRefresh: reload,
        child: ListView(
          padding: EdgeInsets.zero,
          children: <Widget>[
            // Unified Dark Hero + Overlapping KPI Cards (selaras dengan CitizenHomeTab)
            Stack(
              children: <Widget>[
                Container(
                  width: double.infinity,
                  height: topInset + 196,
                  decoration: const BoxDecoration(
                    color: AppColors.primary,
                    borderRadius: BorderRadius.vertical(
                      bottom: Radius.circular(28),
                    ),
                  ),
                  child: const ClipRRect(
                    borderRadius: BorderRadius.vertical(
                      bottom: Radius.circular(28),
                    ),
                    child: CustomPaint(
                      painter: ContourPatternPainter(),
                    ),
                  ),
                ),
                Padding(
                  padding: EdgeInsets.fromLTRB(
                    AppSpacing.lg,
                    topInset + 12,
                    AppSpacing.lg,
                    0,
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: <Widget>[
                      Row(
                        children: <Widget>[
                          const SidMonogram(size: 32),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              'Desa Tanjung Baru',
                              style: AppTypography.label.copyWith(
                                color: AppColors.surface,
                                fontSize: 14,
                                fontWeight: FontWeight.w700,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          const SizedBox(width: AppSpacing.xs),
                          _RtHeaderCircleButton(
                            tooltip: 'Verifikasi QR Dokumen',
                            icon: LucideIcons.qrCode,
                            onTap: _handleOpenQr,
                          ),
                          const SizedBox(width: AppSpacing.sm),
                          Stack(
                            clipBehavior: Clip.none,
                            children: <Widget>[
                              _RtHeaderCircleButton(
                                tooltip: 'Notifikasi Tugas',
                                icon: LucideIcons.bell,
                                onTap: _handleOpenNotif,
                              ),
                              if (unread > 0)
                                Positioned(
                                  top: -3,
                                  right: -3,
                                  child: Container(
                                    constraints: const BoxConstraints(
                                      minWidth: 18,
                                      minHeight: 18,
                                    ),
                                    padding: const EdgeInsets.symmetric(
                                      horizontal: 4,
                                    ),
                                    decoration: BoxDecoration(
                                      color: AppColors.warmAccent,
                                      borderRadius: BorderRadius.circular(10),
                                      border: Border.all(
                                        color: AppColors.primary,
                                        width: 1.5,
                                      ),
                                    ),
                                    alignment: Alignment.center,
                                    child: Text(
                                      unread > 99 ? '99+' : '$unread',
                                      style: AppTypography.tabular(
                                        const TextStyle(
                                          fontFamily: AppTypography.fontFamily,
                                          fontSize: 9.5,
                                          fontWeight: FontWeight.w700,
                                          color: AppColors.surface,
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                            ],
                          ),
                        ],
                      ),
                      const SizedBox(height: 18),
                      Text(
                        officerName.isNotEmpty
                            ? officerName
                            : 'Petugas Wilayah',
                        style: AppTypography.pageTitle.copyWith(
                          color: AppColors.surface,
                          fontSize: 20,
                        ),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 8),
                      Align(
                        alignment: Alignment.centerLeft,
                        child: Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 10,
                            vertical: 5,
                          ),
                          decoration: BoxDecoration(
                            color: AppColors.surface.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(20),
                            border: Border.all(
                              color: AppColors.surface.withValues(alpha: 0.16),
                            ),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: <Widget>[
                              const Icon(
                                LucideIcons.mapPin,
                                size: 13,
                                color: Color(0xFFE5C98F),
                              ),
                              const SizedBox(width: 6),
                              Flexible(
                                child: Text(
                                  'RT / Kepala Dusun • $wilayah',
                                  style: AppTypography.caption.copyWith(
                                    color: AppColors.surface,
                                    fontWeight: FontWeight.w600,
                                    fontSize: 11.5,
                                  ),
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 20),

                      // 2 Kartu KPI Real-Time melayang di tepi bawah Hero
                      FadeSlideIn(
                        offsetY: 12,
                        child: Row(
                          children: <Widget>[
                            Expanded(
                              child: _RtKpiCard(
                                label: 'Tugas Aktif',
                                value: _summary.aktif.toString(),
                                icon: LucideIcons.clipboardList,
                                toneColor: AppColors.infoText,
                                bgColor: AppColors.infoBg,
                              ),
                            ),
                            const SizedBox(width: AppSpacing.sm),
                            Expanded(
                              child: _RtKpiCard(
                                label: 'Selesai',
                                value: _summary.selesai.toString(),
                                icon: LucideIcons.circleCheck,
                                toneColor: AppColors.successText,
                                bgColor: AppColors.successBg,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),

            Padding(
              padding: const EdgeInsets.fromLTRB(
                AppSpacing.lg,
                AppSpacing.lg,
                AppSpacing.lg,
                AppSpacing.xl,
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: <Widget>[
                  SingleChildScrollView(
                    scrollDirection: Axis.horizontal,
                    child: Row(
                      children: const <(String, String)>[
                        ('', 'Semua Aktif'),
                        ('didisposisikan', 'Didisposisikan'),
                        ('diproses', 'Diproses'),
                      ].map((opt) {
                        final bool active = _statusFilter == opt.$1;
                        return Padding(
                          padding: const EdgeInsets.only(right: AppSpacing.sm),
                          child: ChoiceChip(
                            label: Text(opt.$2),
                            selected: active,
                            showCheckmark: false,
                            selectedColor: AppColors.primary,
                            backgroundColor: AppColors.surface,
                            side: BorderSide(
                              color:
                                  active ? AppColors.primary : AppColors.border,
                            ),
                            labelStyle: AppTypography.caption.copyWith(
                              color: active
                                  ? AppColors.textOnPrimary
                                  : AppColors.textPrimary,
                              fontWeight: FontWeight.w600,
                            ),
                            onSelected: (_) {
                              setState(() => _statusFilter = opt.$1);
                              reload();
                            },
                          ),
                        );
                      }).toList(),
                    ),
                  ),
                  const SizedBox(height: AppSpacing.md),
                  ..._buildListBody(),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  List<Widget> _buildListBody() {
    if (_isLoading) {
      return List<Widget>.generate(
        3,
        (_) => const Padding(
          padding: EdgeInsets.only(bottom: AppSpacing.sm),
          child: AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                AppLoadingSkeleton(width: 130, height: 16),
                SizedBox(height: AppSpacing.sm),
                AppLoadingSkeleton(height: 18),
                SizedBox(height: AppSpacing.xs),
                AppLoadingSkeleton(width: 210, height: 14),
              ],
            ),
          ),
        ),
      );
    }

    if (_error != null) {
      return <Widget>[
        AppErrorState(
          title: 'Data Tugas Gagal Dimuat',
          message: _error!,
          onRetry: reload,
          onOpenServerSettings: _isConnectionError
              ? () => ServerSettingsSheet.show(context)
              : null,
        ),
      ];
    }

    if (_items.isEmpty) {
      return <Widget>[
        AppEmptyState(
          icon: widget.completedOnly
              ? LucideIcons.history
              : LucideIcons.clipboardCheck,
          title: widget.completedOnly
              ? 'Belum Ada Tugas Selesai'
              : 'Tidak Ada Disposisi Aktif',
          message: widget.completedOnly
              ? 'Pengaduan yang telah Anda selesaikan akan tersimpan otomatis di halaman ini.'
              : 'Saat ini tidak ada pengaduan aktif yang didisposisikan ke wilayah Anda.',
        ),
      ];
    }

    return _items
        .map(
          (item) => Padding(
            padding: const EdgeInsets.only(bottom: AppSpacing.sm),
            child: AppCard(
              accentBarColor: switch (item.status) {
                'selesai' => AppColors.fresh,
                'diproses' => AppColors.accent,
                _ => AppColors.infoText,
              },
              onTap: () => _openDetail(item),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Row(
                    children: <Widget>[
                      Expanded(
                        child: Text(
                          item.kodePengaduan,
                          style: AppTypography.tabular(
                            AppTypography.caption.copyWith(
                              color: AppColors.primary,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      ),
                      AppStatusBadge(status: item.status),
                    ],
                  ),
                  const SizedBox(height: AppSpacing.sm),
                  Text(
                    cleanDisplayText(item.judul),
                    style: AppTypography.cardTitle,
                  ),
                  const SizedBox(height: 4),
                  Text(
                    '${cleanDisplayText(item.pelaporNama).isNotEmpty ? cleanDisplayText(item.pelaporNama) : 'Warga'} • ${item.lokasiLengkap}',
                    style: AppTypography.caption,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                  ),
                  if (item.catatanDisposisi != null &&
                      cleanDisplayText(item.catatanDisposisi).isNotEmpty &&
                      !widget.completedOnly) ...<Widget>[
                    const SizedBox(height: AppSpacing.sm),
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(AppSpacing.sm),
                      decoration: const BoxDecoration(
                        color: AppColors.mutedSurface,
                        borderRadius: AppRadii.smRadius,
                      ),
                      child: Text(
                        'Instruksi: ${cleanDisplayText(item.catatanDisposisi)}',
                        style: AppTypography.caption.copyWith(
                          color: AppColors.textPrimary,
                        ),
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ],
                  const SizedBox(height: AppSpacing.sm),
                  Row(
                    children: <Widget>[
                      Expanded(
                        child: Text(
                          widget.completedOnly && item.selesaiAt != null
                              ? 'Selesai: ${AppFormatters.dateTime(item.selesaiAt)}'
                              : AppFormatters.dateTime(
                                  item.updatedAt ?? item.createdAt,
                                ),
                          style: AppTypography.tabular(AppTypography.caption),
                        ),
                      ),
                      const Icon(
                        LucideIcons.chevronRight,
                        size: 16,
                        color: AppColors.textSecondary,
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
        )
        .toList();
  }
}

class _RtHeaderCircleButton extends StatelessWidget {
  const _RtHeaderCircleButton({
    required this.tooltip,
    required this.icon,
    required this.onTap,
  });

  final String tooltip;
  final IconData icon;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppColors.surface.withValues(alpha: 0.1),
      shape: CircleBorder(
        side: BorderSide(
          color: AppColors.surface.withValues(alpha: 0.2),
          width: 1,
        ),
      ),
      child: IconButton(
        tooltip: tooltip,
        constraints: const BoxConstraints(minWidth: 40, minHeight: 40),
        padding: EdgeInsets.zero,
        onPressed: onTap,
        icon: Icon(icon, size: 18, color: AppColors.surface),
      ),
    );
  }
}

class _RtKpiCard extends StatelessWidget {
  const _RtKpiCard({
    required this.label,
    required this.value,
    required this.icon,
    required this.toneColor,
    required this.bgColor,
  });

  final String label;
  final String value;
  final IconData icon;
  final Color toneColor;
  final Color bgColor;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.all(14),
      child: Row(
        children: <Widget>[
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(
              color: bgColor,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(icon, size: 19, color: toneColor),
          ),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  value,
                  style: AppTypography.tabular(AppTypography.pageTitle),
                ),
                Text(
                  label,
                  style: AppTypography.caption,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

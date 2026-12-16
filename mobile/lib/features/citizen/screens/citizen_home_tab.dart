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
import '../../notifications/screens/notifications_screen.dart';
import '../../verification/screens/qr_verify_screen.dart';
import '../models/village_models.dart';
import '../services/village_api_service.dart';
import 'apbdes_screen.dart';
import 'informasi_publik_screen.dart';
import 'pengaduan_detail_screen.dart';
import 'pengaduan_form_screen.dart';
import 'profil_desa_screen.dart';
import 'surat_detail_screen.dart';

/// Tab 1 CitizenShell — Beranda Layanan Desa Tanjung Baru (UC-04, UC-05).
/// Menampilkan data riil dari API (zero angka hardcoded/palsu).
class CitizenHomeTab extends StatefulWidget {
  const CitizenHomeTab({
    super.key,
    required this.onGoToServices,
    required this.onGoToActivity,
  });

  final VoidCallback onGoToServices;
  final VoidCallback onGoToActivity;

  @override
  State<CitizenHomeTab> createState() => CitizenHomeTabState();
}

class CitizenHomeTabState extends State<CitizenHomeTab> {
  ApbdesResponseModel? _apbdes;
  List<InformasiPublikModel> _latestInfo = <InformasiPublikModel>[];
  PengajuanSuratModel? _activeSurat;
  PengaduanModel? _activePengaduan;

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

    final VillageApiService api = context.read<VillageApiService>();
    try {
      final List<dynamic> results = await Future.wait<dynamic>(<Future<dynamic>>[
        api
            .fetchApbdes()
            .then<ApbdesResponseModel?>((v) => v)
            .catchError((_) => null),
        api.fetchInformasiPublik(perPage: 3),
        api.fetchMySurat(perPage: 5).catchError((_) => <PengajuanSuratModel>[]),
        api.fetchMyPengaduan(perPage: 5).catchError((_) => <PengaduanModel>[]),
      ]);

      if (!mounted) return;
      final ApbdesResponseModel? apbdes = results[0] as ApbdesResponseModel?;
      final List<InformasiPublikModel> infos =
          results[1] as List<InformasiPublikModel>;
      final List<PengajuanSuratModel> surats =
          results[2] as List<PengajuanSuratModel>;
      final List<PengaduanModel> pengaduans =
          results[3] as List<PengaduanModel>;

      final PengajuanSuratModel? inProgressSurat =
          surats.where((s) => s.isActiveProcess).firstOrNull;
      final PengaduanModel? inProgressPengaduan =
          pengaduans.where((p) => p.isActiveProcess).firstOrNull;

      setState(() {
        _apbdes = apbdes;
        _latestInfo = infos;
        _activeSurat = inProgressSurat;
        _activePengaduan = inProgressPengaduan;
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
        _error = 'Gagal memuat ringkasan beranda desa.';
      });
    }
  }

  String _compactRegion(UserModel? user) {
    if (user == null) return 'Desa Tanjung Baru';
    final MasyarakatSummaryModel? p = user.masyarakat;
    if (p != null) {
      final List<String> parts = <String>[];
      if (p.dusun != null && p.dusun!.trim().isNotEmpty) {
        parts.add(p.dusun!.trim());
      }
      final bool hasRt = p.rt != null && p.rt!.trim().isNotEmpty;
      final bool hasRw = p.rw != null && p.rw!.trim().isNotEmpty;
      if (hasRt && hasRw) {
        parts.add('RT ${p.rt!.trim()}/RW ${p.rw!.trim()}');
      } else if (hasRt) {
        parts.add('RT ${p.rt!.trim()}');
      }
      if (parts.isNotEmpty) return parts.join(', ');
    }
    return user.displayWilayah;
  }

  Color _accentForStatus(String status) {
    return switch (status.toLowerCase()) {
      'perlu_perbaikan' || 'menunggu_verifikasi' || 'baru' =>
        AppColors.warmAccent,
      'disetujui' || 'selesai' => AppColors.fresh,
      'ditolak' => AppColors.dangerText,
      _ => AppColors.infoText,
    };
  }

  @override
  Widget build(BuildContext context) {
    final UserModel? user = context.watch<AuthProvider>().currentUser;
    final int unread = context.watch<NotificationProvider>().unreadCount;
    final double topInset = MediaQuery.paddingOf(context).top;
    final String displayName = cleanDisplayText(user?.nama);
    final String greetingName =
        displayName.isNotEmpty ? displayName : 'Warga Desa';
    final String regionText = _compactRegion(user);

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
            // Unified Dark Hero Header + Floating 4-Column Quick Action Dock
            Stack(
              children: <Widget>[
                Container(
                  width: double.infinity,
                  height: topInset + 204,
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
                      // Baris Atas: Brand Badge + Aksi QR & Notifikasi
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
                          _HeaderCircleButton(
                            tooltip: 'Verifikasi QR Dokumen',
                            icon: LucideIcons.qrCode,
                            onTap: () {
                              Navigator.of(context).push(
                                MaterialPageRoute<void>(
                                  builder: (_) => const QrVerifyScreen(),
                                ),
                              );
                            },
                          ),
                          const SizedBox(width: AppSpacing.sm),
                          Stack(
                            clipBehavior: Clip.none,
                            children: <Widget>[
                              _HeaderCircleButton(
                                tooltip: 'Notifikasi',
                                icon: LucideIcons.bell,
                                onTap: () {
                                  Navigator.of(context).push(
                                    MaterialPageRoute<void>(
                                      builder: (_) =>
                                          const NotificationsScreen(),
                                    ),
                                  );
                                },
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

                      // Sapaan Warga + Pill Terverifikasi
                      Text(
                        'Halo, $greetingName',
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
                                LucideIcons.circleCheck,
                                size: 13,
                                color: AppColors.fresh,
                              ),
                              const SizedBox(width: 6),
                              Flexible(
                                child: Text(
                                  'Terverifikasi • $regionText',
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

                      // Floating 4-Column Quick Action Dock
                      FadeSlideIn(
                        offsetY: 12,
                        child: AppCard(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 14,
                          ),
                          borderRadius: BorderRadius.circular(18),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: <Widget>[
                              Expanded(
                                child: _DockActionItem(
                                  icon: LucideIcons.fileText,
                                  label: 'Ajukan Surat',
                                  onTap: widget.onGoToServices,
                                ),
                              ),
                              Expanded(
                                child: _DockActionItem(
                                  icon: LucideIcons.messageSquare,
                                  label: 'Pengaduan',
                                  onTap: () async {
                                    final Object? res = await Navigator.of(
                                      context,
                                    ).push<Object?>(
                                      MaterialPageRoute<Object?>(
                                        builder: (_) =>
                                            const PengaduanFormScreen(),
                                      ),
                                    );
                                    if (res != null && mounted) {
                                      reload();
                                      widget.onGoToActivity();
                                    }
                                  },
                                ),
                              ),
                              Expanded(
                                child: _DockActionItem(
                                  icon: LucideIcons.wallet,
                                  label: 'APBDes',
                                  onTap: () {
                                    Navigator.of(context).push(
                                      MaterialPageRoute<void>(
                                        builder: (_) =>
                                            ApbdesScreen(initialData: _apbdes),
                                      ),
                                    );
                                  },
                                ),
                              ),
                              Expanded(
                                child: _DockActionItem(
                                  icon: LucideIcons.qrCode,
                                  label: 'Cek QR',
                                  onTap: () {
                                    Navigator.of(context).push(
                                      MaterialPageRoute<void>(
                                        builder: (_) => const QrVerifyScreen(),
                                      ),
                                    );
                                  },
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),

            // Isi Utama Beranda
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
                  if (_error != null && _latestInfo.isEmpty) ...<Widget>[
                    AppErrorState(
                      title: 'Beranda Gagal Dimuat',
                      message: _error!,
                      onRetry: reload,
                      onOpenServerSettings: _isConnectionError
                          ? () => ServerSettingsSheet.show(context)
                          : null,
                    ),
                    const SizedBox(height: AppSpacing.lg),
                  ],

                  // Layanan Sedang Berjalan (dengan bilah aksen semantik 4px)
                  if (!_isLoading &&
                      (_activeSurat != null ||
                          _activePengaduan != null)) ...<Widget>[
                    _SectionHeaderRow(
                      title: 'Layanan Sedang Berjalan',
                      actionLabel: 'Lihat Semua',
                      onAction: widget.onGoToActivity,
                    ),
                    const SizedBox(height: AppSpacing.xs),
                    if (_activeSurat != null)
                      FadeSlideIn(
                        delayFraction: 0.08,
                        child: AppCard(
                          accentBarColor: _accentForStatus(_activeSurat!.status),
                          onTap: () async {
                            await Navigator.of(context).push(
                              MaterialPageRoute<void>(
                                builder: (_) => SuratDetailScreen(
                                  suratId: _activeSurat!.id,
                                  initialSummary: _activeSurat,
                                ),
                              ),
                            );
                            if (mounted) reload();
                          },
                          child: Row(
                            children: <Widget>[
                              Container(
                                width: 42,
                                height: 42,
                                decoration: BoxDecoration(
                                  color: AppColors.mutedSurface,
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: const Icon(
                                  LucideIcons.fileCheck,
                                  size: 19,
                                  color: AppColors.primary,
                                ),
                              ),
                              const SizedBox(width: AppSpacing.md),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: <Widget>[
                                    Text(
                                      cleanDisplayText(
                                        _activeSurat!.jenisSuratNama,
                                      ),
                                      style: AppTypography.cardTitle,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                    const SizedBox(height: 5),
                                    Wrap(
                                      spacing: AppSpacing.sm,
                                      runSpacing: 4,
                                      crossAxisAlignment:
                                          WrapCrossAlignment.center,
                                      children: <Widget>[
                                        AppStatusBadge(
                                          status: _activeSurat!.status,
                                        ),
                                        Text(
                                          _activeSurat!.kodePengajuan,
                                          style: AppTypography.tabular(
                                            AppTypography.caption,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(width: AppSpacing.xs),
                              const Icon(
                                LucideIcons.chevronRight,
                                size: 18,
                                color: AppColors.textSecondary,
                              ),
                            ],
                          ),
                        ),
                      )
                    else if (_activePengaduan != null)
                      FadeSlideIn(
                        delayFraction: 0.08,
                        child: AppCard(
                          accentBarColor:
                              _accentForStatus(_activePengaduan!.status),
                          onTap: () async {
                            await Navigator.of(context).push(
                              MaterialPageRoute<void>(
                                builder: (_) => PengaduanDetailScreen(
                                  pengaduanId: _activePengaduan!.id,
                                  initialSummary: _activePengaduan,
                                ),
                              ),
                            );
                            if (mounted) reload();
                          },
                          child: Row(
                            children: <Widget>[
                              Container(
                                width: 42,
                                height: 42,
                                decoration: BoxDecoration(
                                  color: AppColors.mutedSurface,
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: const Icon(
                                  LucideIcons.messageSquare,
                                  size: 19,
                                  color: AppColors.primary,
                                ),
                              ),
                              const SizedBox(width: AppSpacing.md),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: <Widget>[
                                    Text(
                                      cleanDisplayText(_activePengaduan!.judul),
                                      style: AppTypography.cardTitle,
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                    const SizedBox(height: 5),
                                    Wrap(
                                      spacing: AppSpacing.sm,
                                      runSpacing: 4,
                                      crossAxisAlignment:
                                          WrapCrossAlignment.center,
                                      children: <Widget>[
                                        AppStatusBadge(
                                          status: _activePengaduan!.status,
                                        ),
                                        Text(
                                          _activePengaduan!.kodePengaduan,
                                          style: AppTypography.tabular(
                                            AppTypography.caption,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                              const SizedBox(width: AppSpacing.xs),
                              const Icon(
                                LucideIcons.chevronRight,
                                size: 18,
                                color: AppColors.textSecondary,
                              ),
                            ],
                          ),
                        ),
                      ),
                    const SizedBox(height: AppSpacing.lg),
                  ],

                  // Kartu Ringkasan APBDes (Bebas Truncation dengan 2-Kolom Nominal)
                  if (_isLoading)
                    const AppCard(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          AppLoadingSkeleton(width: 170, height: 18),
                          SizedBox(height: AppSpacing.sm),
                          AppLoadingSkeleton(height: 10),
                          SizedBox(height: AppSpacing.md),
                          AppLoadingSkeleton(height: 36),
                        ],
                      ),
                    )
                  else if (_apbdes != null)
                    FadeSlideIn(
                      delayFraction: 0.14,
                      child: AppCard(
                        onTap: () {
                          Navigator.of(context).push(
                            MaterialPageRoute<void>(
                              builder: (_) => ApbdesScreen(initialData: _apbdes),
                            ),
                          );
                        },
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: <Widget>[
                            Row(
                              children: <Widget>[
                                Expanded(
                                  child: Text(
                                    'Transparansi APBDes ${_apbdes!.tahun}',
                                    style: AppTypography.cardTitle,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                                const SizedBox(width: AppSpacing.sm),
                                Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 9,
                                    vertical: 4,
                                  ),
                                  decoration: const BoxDecoration(
                                    color: AppColors.fresh,
                                    borderRadius: AppRadii.smRadius,
                                  ),
                                  child: Text(
                                    AppFormatters.percent(
                                      _apbdes!.summary.persentaseRealisasi,
                                    ),
                                    style: AppTypography.tabular(
                                      AppTypography.caption.copyWith(
                                        color: AppColors.textOnFresh,
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: AppSpacing.md),
                            AnimatedProgressBar(
                              value: (_apbdes!.summary.persentaseRealisasi /
                                      100)
                                  .clamp(0.0, 1.0),
                              height: 8,
                              color: AppColors.fresh,
                            ),
                            const SizedBox(height: AppSpacing.md),
                            Container(
                              padding: const EdgeInsets.all(12),
                              decoration: BoxDecoration(
                                color: AppColors.background,
                                borderRadius: AppRadii.mdRadius,
                                border: Border.all(color: AppColors.border),
                              ),
                              child: Row(
                                children: <Widget>[
                                  Expanded(
                                    child: _ApbdesColumnValue(
                                      caption: 'Realisasi',
                                      value: AppFormatters.rupiah(
                                        _apbdes!.summary.totalBelanjaRealisasi,
                                      ),
                                      isPrimary: true,
                                    ),
                                  ),
                                  Container(
                                    width: 1,
                                    height: 34,
                                    margin: const EdgeInsets.symmetric(
                                      horizontal: 10,
                                    ),
                                    color: AppColors.border,
                                  ),
                                  Expanded(
                                    child: _ApbdesColumnValue(
                                      caption: 'Total Pagu',
                                      value: AppFormatters.rupiah(
                                        _apbdes!.summary.totalBelanjaAnggaran,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(height: 10),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.end,
                              children: <Widget>[
                                Text(
                                  'Rincian',
                                  style: AppTypography.caption.copyWith(
                                    color: AppColors.primary,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                const SizedBox(width: 4),
                                const Icon(
                                  LucideIcons.arrowRight,
                                  size: 14,
                                  color: AppColors.primary,
                                ),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ),
                  const SizedBox(height: AppSpacing.md),

                  // Strip Ringkas Profil Resmi Desa Tanjung Baru
                  FadeSlideIn(
                    delayFraction: 0.18,
                    child: AppCard(
                      padding: const EdgeInsets.symmetric(
                        horizontal: AppSpacing.lg,
                        vertical: 14,
                      ),
                      onTap: () {
                        Navigator.of(context).push(
                          MaterialPageRoute<void>(
                            builder: (_) => const ProfilDesaScreen(),
                          ),
                        );
                      },
                      child: const Row(
                        children: <Widget>[
                          SidMonogram(size: 40),
                          SizedBox(width: AppSpacing.md),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: <Widget>[
                                Text(
                                  'Profil Resmi Desa Tanjung Baru',
                                  style: AppTypography.cardTitle,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                ),
                                SizedBox(height: 2),
                                Text(
                                  'Visi misi, jam kantor desa, batas wilayah, & kontak.',
                                  style: AppTypography.caption,
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                ),
                              ],
                            ),
                          ),
                          SizedBox(width: AppSpacing.xs),
                          Icon(
                            LucideIcons.chevronRight,
                            size: 18,
                            color: AppColors.textSecondary,
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: AppSpacing.lg),

                  // 3 Informasi Publik Terbaru
                  _SectionHeaderRow(
                    title: 'Informasi Publik Terbaru',
                    actionLabel: 'Lihat Semua',
                    onAction: () {
                      Navigator.of(context).push(
                        MaterialPageRoute<void>(
                          builder: (_) => const InformasiPublikListScreen(),
                        ),
                      );
                    },
                  ),
                  const SizedBox(height: AppSpacing.xs),

                  if (_isLoading)
                    ...List<Widget>.generate(
                      2,
                      (_) => const Padding(
                        padding: EdgeInsets.only(bottom: AppSpacing.sm),
                        child: AppCard(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: <Widget>[
                              AppLoadingSkeleton(width: 90, height: 18),
                              SizedBox(height: AppSpacing.sm),
                              AppLoadingSkeleton(height: 16),
                              SizedBox(height: AppSpacing.xs),
                              AppLoadingSkeleton(width: 220, height: 14),
                            ],
                          ),
                        ),
                      ),
                    )
                  else if (_latestInfo.isEmpty)
                    const AppEmptyState(
                      icon: LucideIcons.newspaper,
                      title: 'Belum Ada Informasi Terbaru',
                      message:
                          'Berita, pengumuman, dan kegiatan Desa Tanjung Baru yang terbit akan tampil di sini.',
                    )
                  else
                    ..._latestInfo.map(
                      (item) => Padding(
                        padding: const EdgeInsets.only(bottom: AppSpacing.sm),
                        child: InformasiPublikCard(
                          item: item,
                          compact: true,
                          onTap: () {
                            Navigator.of(context).push(
                              MaterialPageRoute<void>(
                                builder: (_) => InformasiPublikDetailScreen(
                                  slug: item.slug,
                                  previewItem: item,
                                ),
                              ),
                            );
                          },
                        ),
                      ),
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _HeaderCircleButton extends StatelessWidget {
  const _HeaderCircleButton({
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

class _DockActionItem extends StatelessWidget {
  const _DockActionItem({
    required this.icon,
    required this.label,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: AppRadii.mdRadius,
      splashColor: AppColors.primary.withValues(alpha: 0.08),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 4),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: <Widget>[
            Container(
              width: 48,
              height: 48,
              decoration: BoxDecoration(
                color: AppColors.mutedSurface,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(
                  color: AppColors.border.withValues(alpha: 0.7),
                ),
              ),
              child: Icon(icon, size: 21, color: AppColors.primary),
            ),
            const SizedBox(height: 8),
            Text(
              label,
              textAlign: TextAlign.center,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: AppTypography.caption.copyWith(
                color: AppColors.textPrimary,
                fontWeight: FontWeight.w600,
                fontSize: 11.5,
                height: 1.25,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _SectionHeaderRow extends StatelessWidget {
  const _SectionHeaderRow({
    required this.title,
    required this.actionLabel,
    required this.onAction,
  });

  final String title;
  final String actionLabel;
  final VoidCallback onAction;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: <Widget>[
        Expanded(
          child: Text(
            title,
            style: AppTypography.sectionTitle,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ),
        TextButton(
          onPressed: onAction,
          style: TextButton.styleFrom(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
            minimumSize: const Size(0, 34),
          ),
          child: Text(
            actionLabel,
            style: AppTypography.caption.copyWith(
              color: AppColors.primary,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
      ],
    );
  }
}

class _ApbdesColumnValue extends StatelessWidget {
  const _ApbdesColumnValue({
    required this.caption,
    required this.value,
    this.isPrimary = false,
  });

  final String caption;
  final String value;
  final bool isPrimary;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        Text(
          caption,
          style: AppTypography.caption.copyWith(fontSize: 11),
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
        ),
        const SizedBox(height: 3),
        FittedBox(
          fit: BoxFit.scaleDown,
          alignment: Alignment.centerLeft,
          child: Text(
            value,
            style: AppTypography.tabular(
              AppTypography.label.copyWith(
                fontSize: 14,
                fontWeight: FontWeight.w700,
                color: isPrimary ? AppColors.primary : AppColors.textPrimary,
              ),
            ),
          ),
        ),
      ],
    );
  }
}

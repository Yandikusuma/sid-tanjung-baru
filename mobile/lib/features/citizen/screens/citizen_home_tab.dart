import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/services/notification_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/app_card.dart';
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

  @override
  Widget build(BuildContext context) {
    final UserModel? user = context.watch<AuthProvider>().currentUser;
    final int unread = context.watch<NotificationProvider>().unreadCount;

    return RefreshIndicator(
      color: AppColors.primary,
      onRefresh: reload,
      child: ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: <Widget>[
          // Header Ringkas Sapaan Warga + Status Akun + Lonceng Notifikasi
          AppCard(
            padding: const EdgeInsets.all(AppSpacing.lg),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.center,
              children: <Widget>[
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        'Halo, ${user?.nama ?? 'Warga Desa'}',
                        style: AppTypography.sectionTitle,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 6),
                      Wrap(
                        spacing: AppSpacing.xs,
                        runSpacing: AppSpacing.xs,
                        crossAxisAlignment: WrapCrossAlignment.center,
                        children: <Widget>[
                          AppStatusBadge(
                            status: user?.statusAkun ?? 'aktif',
                            customLabel: 'Akun Terverifikasi',
                          ),
                          Text(
                            user?.displayWilayah ?? 'Desa Tanjung Baru',
                            style: AppTypography.caption,
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: AppSpacing.sm),
                Stack(
                  clipBehavior: Clip.none,
                  children: <Widget>[
                    Material(
                      color: AppColors.mutedSurface,
                      shape: const RoundedRectangleBorder(
                        borderRadius: AppRadii.smRadius,
                        side: BorderSide(color: AppColors.border),
                      ),
                      child: IconButton(
                        tooltip: 'Notifikasi',
                        onPressed: () {
                          Navigator.of(context).push(
                            MaterialPageRoute<void>(
                              builder: (_) => const NotificationsScreen(),
                            ),
                          );
                        },
                        icon: const Icon(
                          LucideIcons.bell,
                          size: 20,
                          color: AppColors.primary,
                        ),
                      ),
                    ),
                    if (unread > 0)
                      Positioned(
                        top: -4,
                        right: -4,
                        child: Container(
                          constraints: const BoxConstraints(
                            minWidth: 18,
                            minHeight: 18,
                          ),
                          padding: const EdgeInsets.symmetric(horizontal: 5),
                          decoration: const BoxDecoration(
                            color: AppColors.warmAccent,
                            borderRadius: AppRadii.smRadius,
                          ),
                          alignment: Alignment.center,
                          child: Text(
                            unread > 99 ? '99+' : '$unread',
                            style: AppTypography.tabular(
                              const TextStyle(
                                fontFamily: AppTypography.fontFamily,
                                fontSize: 10,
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
          ),
          const SizedBox(height: AppSpacing.md),

          // Grid 4 Aksi Cepat (Ajukan Surat, Pengaduan, APBDes, Verifikasi QR)
          Row(
            children: <Widget>[
              Expanded(
                child: _QuickActionTile(
                  icon: LucideIcons.fileText,
                  label: 'Ajukan Surat',
                  onTap: widget.onGoToServices,
                ),
              ),
              const SizedBox(width: AppSpacing.sm),
              Expanded(
                child: _QuickActionTile(
                  icon: LucideIcons.messageSquare,
                  label: 'Pengaduan',
                  onTap: () async {
                    final Object? res = await Navigator.of(context).push<Object?>(
                      MaterialPageRoute<Object?>(
                        builder: (_) => const PengaduanFormScreen(),
                      ),
                    );
                    if (res != null && mounted) {
                      reload();
                      widget.onGoToActivity();
                    }
                  },
                ),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.sm),
          Row(
            children: <Widget>[
              Expanded(
                child: _QuickActionTile(
                  icon: LucideIcons.wallet,
                  label: 'APBDes',
                  onTap: () {
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => ApbdesScreen(initialData: _apbdes),
                      ),
                    );
                  },
                ),
              ),
              const SizedBox(width: AppSpacing.sm),
              Expanded(
                child: _QuickActionTile(
                  icon: LucideIcons.qrCode,
                  label: 'Verifikasi QR',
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
          const SizedBox(height: AppSpacing.lg),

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

          // Layanan Aktif Terbaru (hanya tampil jika ada data riil sedang berjalan)
          if (!_isLoading &&
              (_activeSurat != null || _activePengaduan != null)) ...<Widget>[
            Row(
              children: <Widget>[
                const Expanded(
                  child: Text(
                    'Layanan Sedang Berjalan',
                    style: AppTypography.sectionTitle,
                  ),
                ),
                TextButton(
                  onPressed: widget.onGoToActivity,
                  child: Text(
                    'Lihat Semua',
                    style: AppTypography.caption.copyWith(
                      color: AppColors.primary,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: AppSpacing.xs),
            if (_activeSurat != null)
              AppCard(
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
                      width: 40,
                      height: 40,
                      decoration: const BoxDecoration(
                        color: AppColors.mutedSurface,
                        borderRadius: AppRadii.smRadius,
                      ),
                      child: const Icon(
                        LucideIcons.fileCheck,
                        size: 18,
                        color: AppColors.primary,
                      ),
                    ),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            _activeSurat!.jenisSuratNama,
                            style: AppTypography.cardTitle,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                          const SizedBox(height: 4),
                          Wrap(
                            spacing: AppSpacing.sm,
                            runSpacing: 4,
                            crossAxisAlignment: WrapCrossAlignment.center,
                            children: <Widget>[
                              AppStatusBadge(status: _activeSurat!.status),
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
                    const Icon(
                      LucideIcons.chevronRight,
                      size: 18,
                      color: AppColors.textSecondary,
                    ),
                  ],
                ),
              )
            else if (_activePengaduan != null)
              AppCard(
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
                      width: 40,
                      height: 40,
                      decoration: const BoxDecoration(
                        color: AppColors.mutedSurface,
                        borderRadius: AppRadii.smRadius,
                      ),
                      child: const Icon(
                        LucideIcons.messageSquare,
                        size: 18,
                        color: AppColors.primary,
                      ),
                    ),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            _activePengaduan!.judul,
                            style: AppTypography.cardTitle,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                          const SizedBox(height: 4),
                          Wrap(
                            spacing: AppSpacing.sm,
                            runSpacing: 4,
                            crossAxisAlignment: WrapCrossAlignment.center,
                            children: <Widget>[
                              AppStatusBadge(status: _activePengaduan!.status),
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
                    const Icon(
                      LucideIcons.chevronRight,
                      size: 18,
                      color: AppColors.textSecondary,
                    ),
                  ],
                ),
              ),
            const SizedBox(height: AppSpacing.lg),
          ],

          // Kartu Ringkasan APBDes
          if (_isLoading)
            const AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  AppLoadingSkeleton(width: 150, height: 18),
                  SizedBox(height: AppSpacing.sm),
                  AppLoadingSkeleton(height: 16),
                  SizedBox(height: AppSpacing.sm),
                  AppLoadingSkeleton(height: 10),
                ],
              ),
            )
          else if (_apbdes != null)
            AppCard(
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
                        ),
                      ),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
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
                  const SizedBox(height: AppSpacing.sm),
                  ClipRRect(
                    borderRadius: AppRadii.smRadius,
                    child: LinearProgressIndicator(
                      value: (_apbdes!.summary.persentaseRealisasi / 100)
                          .clamp(0.0, 1.0),
                      minHeight: 8,
                      backgroundColor: AppColors.mutedSurface,
                      valueColor: const AlwaysStoppedAnimation<Color>(
                        AppColors.fresh,
                      ),
                    ),
                  ),
                  const SizedBox(height: AppSpacing.sm),
                  Row(
                    children: <Widget>[
                      Expanded(
                        child: Text(
                          'Realisasi ${AppFormatters.rupiah(_apbdes!.summary.totalBelanjaRealisasi)} / ${AppFormatters.rupiah(_apbdes!.summary.totalBelanjaAnggaran)}',
                          style: AppTypography.tabular(AppTypography.caption),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      const SizedBox(width: AppSpacing.xs),
                      Text(
                        'Lihat Rincian',
                        style: AppTypography.caption.copyWith(
                          color: AppColors.primary,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          const SizedBox(height: AppSpacing.md),

          // Pintasan Profil Resmi Desa Tanjung Baru
          AppCard(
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
                      ),
                      SizedBox(height: 2),
                      Text(
                        'Visi misi, jam pelayanan kantor desa, alamat, dan kontak.',
                        style: AppTypography.caption,
                      ),
                    ],
                  ),
                ),
                Icon(
                  LucideIcons.chevronRight,
                  size: 18,
                  color: AppColors.textSecondary,
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.lg),

          // 3 Informasi Publik Terbaru
          Row(
            children: <Widget>[
              const Expanded(
                child: Text(
                  'Informasi Publik Terbaru',
                  style: AppTypography.sectionTitle,
                ),
              ),
              TextButton(
                onPressed: () {
                  Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => const InformasiPublikListScreen(),
                    ),
                  );
                },
                child: Text(
                  'Lihat Semua',
                  style: AppTypography.caption.copyWith(
                    color: AppColors.primary,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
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
          const SizedBox(height: AppSpacing.xl),
        ],
      ),
    );
  }
}

class _QuickActionTile extends StatelessWidget {
  const _QuickActionTile({
    required this.icon,
    required this.label,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.md,
        vertical: AppSpacing.md,
      ),
      onTap: onTap,
      child: ConstrainedBox(
        constraints: const BoxConstraints(minHeight: 48),
        child: Row(
          children: <Widget>[
            Container(
              width: 38,
              height: 38,
              decoration: const BoxDecoration(
                color: AppColors.mutedSurface,
                borderRadius: AppRadii.smRadius,
              ),
              child: Icon(icon, size: 19, color: AppColors.primary),
            ),
            const SizedBox(width: AppSpacing.sm),
            Expanded(
              child: Text(
                label,
                style: AppTypography.label,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

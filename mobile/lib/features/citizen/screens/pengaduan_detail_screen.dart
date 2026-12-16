import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/app_status_badge.dart';
import '../../../core/widgets/auth_network_image.dart';
import '../../auth/widgets/server_settings_sheet.dart';
import '../models/village_models.dart';
import '../services/village_api_service.dart';

/// Halaman Detail Pengaduan Warga beserta kronologi tanggapan & foto bukti
/// penyelesaian lapangan (UC-08).
class PengaduanDetailScreen extends StatefulWidget {
  const PengaduanDetailScreen({
    super.key,
    required this.pengaduanId,
    this.initialSummary,
  });

  final int pengaduanId;
  final PengaduanModel? initialSummary;

  @override
  State<PengaduanDetailScreen> createState() => _PengaduanDetailScreenState();
}

class _PengaduanDetailScreenState extends State<PengaduanDetailScreen> {
  PengaduanModel? _pengaduan;
  bool _isLoading = true;
  String? _error;
  bool _isConnectionError = false;

  @override
  void initState() {
    super.initState();
    _pengaduan = widget.initialSummary;
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _isLoading = _pengaduan == null;
      _error = null;
      _isConnectionError = false;
    });

    try {
      final PengaduanModel detail = await context
          .read<VillageApiService>()
          .fetchMyPengaduanDetail(widget.pengaduanId);
      if (!mounted) return;
      setState(() {
        _pengaduan = detail;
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
        _error = 'Gagal memuat detail pengaduan.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Detail Pengaduan'),
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.of(context).pop(),
          icon: const Icon(LucideIcons.arrowLeft, size: 20),
        ),
      ),
      body: SafeArea(
        top: false,
        bottom: true,
        child: RefreshIndicator(
          color: AppColors.primary,
          onRefresh: _load,
          child: _buildBody(),
        ),
      ),
    );
  }

  Widget _buildBody() {
    if (_isLoading) {
      return ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: const <Widget>[
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                AppLoadingSkeleton(width: 140, height: 18),
                SizedBox(height: AppSpacing.sm),
                AppLoadingSkeleton(height: 22),
                SizedBox(height: AppSpacing.md),
                AppLoadingSkeleton(height: 80),
              ],
            ),
          ),
        ],
      );
    }

    if (_error != null && _pengaduan == null) {
      return ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: <Widget>[
          AppErrorState(
            title: 'Detail Pengaduan Gagal Dimuat',
            message: _error!,
            onRetry: _load,
            onOpenServerSettings: _isConnectionError
                ? () => ServerSettingsSheet.show(context)
                : null,
          ),
        ],
      );
    }

    final PengaduanModel p = _pengaduan!;

    return ListView(
      padding: EdgeInsets.fromLTRB(
        AppSpacing.lg,
        AppSpacing.lg,
        AppSpacing.lg,
        MediaQuery.paddingOf(context).bottom + 24,
      ),
      children: <Widget>[
        // Header Tiket & Deskripsi
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Row(
                children: <Widget>[
                  Expanded(
                    child: Text(
                      p.kodePengaduan,
                      style: AppTypography.tabular(
                        AppTypography.caption.copyWith(
                          color: AppColors.primary,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                  ),
                  AppStatusBadge(status: p.status),
                ],
              ),
              const SizedBox(height: AppSpacing.sm),
              Text(p.judul, style: AppTypography.sectionTitle),
              const SizedBox(height: AppSpacing.sm),
              Wrap(
                spacing: AppSpacing.sm,
                runSpacing: AppSpacing.xs,
                children: <Widget>[
                  AppStatusBadge(
                    status: p.kategori,
                    customLabel: p.kategoriLabel,
                    customTone: AppBadgeTone.neutral,
                    customIcon: LucideIcons.tag,
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.md),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  const Padding(
                    padding: EdgeInsets.only(top: 2),
                    child: Icon(
                      LucideIcons.mapPin,
                      size: 15,
                      color: AppColors.earthFiber,
                    ),
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      p.lokasiLengkap,
                      style: AppTypography.caption.copyWith(
                        color: AppColors.textPrimary,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.xs),
              Text(
                'Dilaporkan: ${AppFormatters.dateTime(p.createdAt)}',
                style: AppTypography.tabular(AppTypography.caption),
              ),
              const SizedBox(height: AppSpacing.md),
              const Divider(),
              const SizedBox(height: AppSpacing.md),
              Text('Uraian Laporan', style: AppTypography.label),
              const SizedBox(height: 4),
              Text(p.deskripsi, style: AppTypography.body),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.md),

        // Info Petugas Ditugaskan (RT / Kepala Dusun)
        if (p.petugasNama != null && p.petugasNama!.isNotEmpty) ...<Widget>[
          AppCard(
            backgroundColor: AppColors.infoBg.withValues(alpha: 0.65),
            borderColor: AppColors.infoText.withValues(alpha: 0.25),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const Icon(
                  LucideIcons.shieldCheck,
                  size: 20,
                  color: AppColors.infoText,
                ),
                const SizedBox(width: AppSpacing.sm),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        'Ditugaskan ke RT / Kepala Dusun',
                        style: AppTypography.label.copyWith(
                          color: AppColors.infoText,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        [
                          p.petugasNama!,
                          if (p.petugasWilayahDusun != null &&
                              p.petugasWilayahDusun!.isNotEmpty)
                            p.petugasWilayahDusun!,
                        ].join(' • '),
                        style: AppTypography.body.copyWith(
                          fontSize: 13,
                          color: AppColors.infoText,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.md),
        ],

        // Foto Kondisi Awal (Privat Terautentikasi)
        if (p.hasFotoAwal &&
            p.fotoAwalUrl != null &&
            p.fotoAwalUrl!.isNotEmpty) ...<Widget>[
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const Text(
                  'Foto Kondisi Awal (Pelapor)',
                  style: AppTypography.cardTitle,
                ),
                const SizedBox(height: AppSpacing.sm),
                AuthNetworkImage(
                  url: p.fotoAwalUrl!,
                  requiresAuth: true,
                  height: 200,
                  previewTitle: 'Foto Kondisi Awal — ${p.kodePengaduan}',
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.md),
        ],

        // Kronologi Tanggapan & Foto Bukti Penyelesaian Lapangan
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              const Text(
                'Tanggapan & Tindak Lanjut',
                style: AppTypography.cardTitle,
              ),
              const SizedBox(height: AppSpacing.md),
              if (p.tanggapan.isEmpty)
                Text(
                  'Belum ada tanggapan resmi. Laporan Anda sedang menunggu peninjauan Staf Desa.',
                  style: AppTypography.caption,
                )
              else
                ...p.tanggapan.asMap().entries.map((entry) {
                  final bool isLast = entry.key == p.tanggapan.length - 1;
                  final TanggapanPengaduanModel t = entry.value;
                  return Container(
                    margin: EdgeInsets.only(
                      bottom: isLast ? 0 : AppSpacing.md,
                    ),
                    padding: const EdgeInsets.all(AppSpacing.md),
                    decoration: BoxDecoration(
                      color: AppColors.background,
                      borderRadius: AppRadii.smRadius,
                      border: Border.all(color: AppColors.border),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: <Widget>[
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: <Widget>[
                                  Text(
                                    t.userNama ?? 'Petugas Desa',
                                    style: AppTypography.label,
                                  ),
                                  Text(
                                    '${t.actorRoleLabel} • ${AppFormatters.dateTime(t.createdAt)}',
                                    style: AppTypography.tabular(
                                      AppTypography.caption,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            if (t.statusTujuan != null &&
                                t.statusTujuan!.isNotEmpty)
                              AppStatusBadge(status: t.statusTujuan!),
                          ],
                        ),
                        const SizedBox(height: AppSpacing.sm),
                        Text(t.pesan, style: AppTypography.body),
                        if (t.hasFotoPenyelesaian &&
                            t.fotoPenyelesaianUrl != null &&
                            t.fotoPenyelesaianUrl!.isNotEmpty) ...<Widget>[
                          const SizedBox(height: AppSpacing.md),
                          Row(
                            children: <Widget>[
                              const Icon(
                                LucideIcons.circleCheck,
                                size: 15,
                                color: AppColors.successText,
                              ),
                              const SizedBox(width: 6),
                              Text(
                                'Foto Bukti Penyelesaian Lapangan',
                                style: AppTypography.caption.copyWith(
                                  color: AppColors.successText,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: AppSpacing.xs),
                          AuthNetworkImage(
                            url: t.fotoPenyelesaianUrl!,
                            requiresAuth: true,
                            height: 190,
                            previewTitle:
                                'Foto Bukti Penyelesaian — ${p.kodePengaduan}',
                          ),
                        ],
                      ],
                    ),
                  );
                }),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.xl),
      ],
    );
  }
}

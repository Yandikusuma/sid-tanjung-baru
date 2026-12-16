import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/app_button.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/app_status_badge.dart';
import '../../../core/widgets/auth_network_image.dart';
import '../../auth/widgets/server_settings_sheet.dart';
import '../../citizen/models/village_models.dart';
import '../../citizen/services/village_api_service.dart';
import 'rt_follow_up_screen.dart';

/// Halaman Detail Tugas Disposisi Lapangan untuk RT / Kepala Dusun (UC-11).
class RtPengaduanDetailScreen extends StatefulWidget {
  const RtPengaduanDetailScreen({
    super.key,
    required this.pengaduanId,
    this.initialSummary,
  });

  final int pengaduanId;
  final PengaduanModel? initialSummary;

  @override
  State<RtPengaduanDetailScreen> createState() =>
      _RtPengaduanDetailScreenState();
}

class _RtPengaduanDetailScreenState extends State<RtPengaduanDetailScreen> {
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
          .fetchRtPengaduanDetail(widget.pengaduanId);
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
        _error = 'Gagal memuat detail disposisi tugas lapangan.';
      });
    }
  }

  Future<void> _openFollowUp(PengaduanModel p) async {
    final Object? updated = await Navigator.of(context).push<Object?>(
      MaterialPageRoute<Object?>(
        builder: (_) => RtFollowUpScreen(pengaduan: p),
      ),
    );
    if (updated != null && mounted) {
      await _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    final PengaduanModel? p = _pengaduan;
    final bool canAct = p != null &&
        (p.status == 'didisposisikan' || p.status == 'diproses');

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Detail Tugas Lapangan'),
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
      bottomNavigationBar: canAct
          ? SafeArea(
              child: Container(
                padding: const EdgeInsets.all(AppSpacing.lg),
                decoration: const BoxDecoration(
                  color: AppColors.surface,
                  border: Border(
                    top: BorderSide(color: AppColors.border, width: 1),
                  ),
                ),
                child: AppButton(
                  label: 'Beri Tanggapan & Bukti Lapangan',
                  icon: LucideIcons.camera,
                  variant: AppButtonVariant.primary,
                  onPressed: () => _openFollowUp(p),
                ),
              ),
            )
          : null,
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
                AppLoadingSkeleton(height: 70),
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
            title: 'Detail Disposisi Tidak Dapat Dimuat',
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
        // Metadata Tiket & Pelapor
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
              _MetaItem(
                icon: LucideIcons.user,
                label: 'Pelapor',
                value: [
                  p.pelaporNama ?? 'Warga Desa',
                  if (p.pelaporNoHp != null && p.pelaporNoHp!.isNotEmpty)
                    p.pelaporNoHp!,
                ].join(' • '),
              ),
              const SizedBox(height: AppSpacing.xs),
              _MetaItem(
                icon: LucideIcons.mapPin,
                label: 'Lokasi',
                value: p.lokasiLengkap,
              ),
              const SizedBox(height: AppSpacing.xs),
              _MetaItem(
                icon: LucideIcons.tag,
                label: 'Kategori',
                value: p.kategoriLabel,
              ),
              const SizedBox(height: AppSpacing.md),
              const Divider(),
              const SizedBox(height: AppSpacing.md),
              const Text('Laporan Warga', style: AppTypography.label),
              const SizedBox(height: 4),
              Text(p.deskripsi, style: AppTypography.body),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.md),

        // Instruksi Disposisi dari Staf Desa
        if (p.catatanDisposisi != null &&
            p.catatanDisposisi!.trim().isNotEmpty) ...<Widget>[
          Container(
            padding: const EdgeInsets.all(AppSpacing.lg),
            decoration: BoxDecoration(
              color: AppColors.infoBg,
              borderRadius: AppRadii.mdRadius,
              border: Border.all(
                color: AppColors.infoText.withValues(alpha: 0.25),
              ),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const Padding(
                  padding: EdgeInsets.only(top: 1),
                  child: Icon(
                    LucideIcons.clipboardList,
                    size: 20,
                    color: AppColors.infoText,
                  ),
                ),
                const SizedBox(width: AppSpacing.sm),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        'Instruksi Disposisi Staf Desa',
                        style: AppTypography.label.copyWith(
                          color: AppColors.infoText,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        p.catatanDisposisi!.trim(),
                        style: AppTypography.body.copyWith(
                          fontSize: 13,
                          color: AppColors.infoText,
                        ),
                      ),
                      if (p.didisposisikanAt != null) ...<Widget>[
                        const SizedBox(height: 4),
                        Text(
                          'Didisposisikan: ${AppFormatters.dateTime(p.didisposisikanAt)}',
                          style: AppTypography.tabular(
                            AppTypography.caption.copyWith(
                              color: AppColors.infoText,
                            ),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.md),
        ],

        // Foto Kondisi Awal dari Warga
        if (p.hasFotoAwal &&
            p.fotoAwalUrl != null &&
            p.fotoAwalUrl!.isNotEmpty) ...<Widget>[
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const Text(
                  'Foto Kondisi Awal Warga',
                  style: AppTypography.cardTitle,
                ),
                const SizedBox(height: AppSpacing.sm),
                AuthNetworkImage(
                  url: p.fotoAwalUrl!,
                  requiresAuth: true,
                  height: 200,
                  previewTitle: 'Foto Awal — ${p.kodePengaduan}',
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.md),
        ],

        // Riwayat Tanggapan & Foto Bukti Penyelesaian
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              const Text(
                'Riwayat Tindak Lanjut',
                style: AppTypography.cardTitle,
              ),
              const SizedBox(height: AppSpacing.md),
              if (p.tanggapan.isEmpty)
                Text(
                  'Belum ada catatan tindak lanjut sebelumnya.',
                  style: AppTypography.caption,
                )
              else
                ...p.tanggapan.asMap().entries.map((entry) {
                  final bool isLast = entry.key == p.tanggapan.length - 1;
                  final TanggapanPengaduanModel t = entry.value;
                  return Container(
                    margin: EdgeInsets.only(bottom: isLast ? 0 : AppSpacing.md),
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
                                    t.userNama ?? 'Petugas',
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
                                'Bukti Penyelesaian — ${p.kodePengaduan}',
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

class _MetaItem extends StatelessWidget {
  const _MetaItem({
    required this.icon,
    required this.label,
    required this.value,
  });

  final IconData icon;
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        Padding(
          padding: const EdgeInsets.only(top: 2),
          child: Icon(icon, size: 14, color: AppColors.earthFiber),
        ),
        const SizedBox(width: 6),
        Text('$label: ', style: AppTypography.caption),
        Expanded(
          child: Text(
            value,
            style: AppTypography.caption.copyWith(
              color: AppColors.textPrimary,
              fontWeight: FontWeight.w500,
            ),
          ),
        ),
      ],
    );
  }
}

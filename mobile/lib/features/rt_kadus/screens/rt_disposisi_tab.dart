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
import '../../auth/models/user_model.dart';
import '../../auth/providers/auth_provider.dart';
import '../../auth/widgets/server_settings_sheet.dart';
import '../../citizen/models/village_models.dart';
import '../../citizen/services/village_api_service.dart';
import 'rt_pengaduan_detail_screen.dart';

/// Tab 1 (`Disposisi` aktif) & Tab 2 (`Riwayat` selesai) untuk shell RT / Kepala Dusun (UC-11).
class RtDisposisiTab extends StatefulWidget {
  const RtDisposisiTab({
    super.key,
    required this.completedOnly,
    this.onDataMutated,
  });

  final bool completedOnly;
  final VoidCallback? onDataMutated;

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
      final String? queryStatus =
          widget.completedOnly ? 'selesai' : (_statusFilter.isEmpty ? null : _statusFilter);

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

  @override
  Widget build(BuildContext context) {
    final UserModel? user = context.watch<AuthProvider>().currentUser;

    return RefreshIndicator(
      color: AppColors.primary,
      onRefresh: reload,
      child: ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: <Widget>[
          if (!widget.completedOnly) ...<Widget>[
            // Banner Wilayah Tugas + 2 KPI Real dari API
            AppCard(
              padding: const EdgeInsets.all(AppSpacing.md),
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
                      LucideIcons.mapPin,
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
                          user?.nama ?? 'Petugas Wilayah',
                          style: AppTypography.cardTitle,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        Text(
                          'Wilayah Tugas: ${user?.displayWilayah ?? 'Desa Tanjung Baru'}',
                          style: AppTypography.caption.copyWith(
                            color: AppColors.secondary,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: AppSpacing.sm),

            Row(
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
            const SizedBox(height: AppSpacing.md),

            // Filter Chips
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
                      backgroundColor: AppColors.mutedSurface,
                      side: BorderSide(
                        color: active ? AppColors.primary : AppColors.border,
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
          ] else ...<Widget>[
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
          ],

          if (_isLoading)
            ...List<Widget>.generate(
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
            )
          else if (_error != null)
            AppErrorState(
              title: 'Data Tugas Gagal Dimuat',
              message: _error!,
              onRetry: reload,
              onOpenServerSettings: _isConnectionError
                  ? () => ServerSettingsSheet.show(context)
                  : null,
            )
          else if (_items.isEmpty)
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
            )
          else
            ..._items.map(
              (item) => Padding(
                padding: const EdgeInsets.only(bottom: AppSpacing.sm),
                child: AppCard(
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
                      Text(item.judul, style: AppTypography.cardTitle),
                      const SizedBox(height: 4),
                      Text(
                        '${item.pelaporNama ?? 'Warga'} • ${item.lokasiLengkap}',
                        style: AppTypography.caption,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                      if (item.catatanDisposisi != null &&
                          item.catatanDisposisi!.trim().isNotEmpty &&
                          !widget.completedOnly) ...<Widget>[
                        const SizedBox(height: AppSpacing.sm),
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(AppSpacing.sm),
                          decoration: BoxDecoration(
                            color: AppColors.mutedSurface,
                            borderRadius: AppRadii.smRadius,
                          ),
                          child: Text(
                            'Instruksi: ${item.catatanDisposisi!.trim()}',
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
            ),
          const SizedBox(height: AppSpacing.xl),
        ],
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
      padding: const EdgeInsets.all(AppSpacing.md),
      child: Row(
        children: <Widget>[
          Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(
              color: bgColor,
              borderRadius: AppRadii.smRadius,
            ),
            child: Icon(icon, size: 18, color: toneColor),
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

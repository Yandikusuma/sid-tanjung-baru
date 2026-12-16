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
import '../../auth/widgets/server_settings_sheet.dart';
import '../models/village_models.dart';
import '../services/village_api_service.dart';
import 'pengaduan_detail_screen.dart';
import 'surat_detail_screen.dart';

/// Tab 3 CitizenShell — Aktivitas & Pelacakan Pengajuan Surat serta Pengaduan (UC-07, UC-08).
class CitizenActivityTab extends StatefulWidget {
  const CitizenActivityTab({
    super.key,
    required this.onGoToServices,
  });

  final VoidCallback onGoToServices;

  @override
  State<CitizenActivityTab> createState() => CitizenActivityTabState();
}

class CitizenActivityTabState extends State<CitizenActivityTab> {
  int _segmentIndex = 0; // 0 = Pengajuan Surat, 1 = Pengaduan
  String _suratFilter = '';
  String _pengaduanFilter = '';

  List<PengajuanSuratModel> _suratList = <PengajuanSuratModel>[];
  List<PengaduanModel> _pengaduanList = <PengaduanModel>[];

  bool _isLoading = true;
  String? _error;
  bool _isConnectionError = false;

  static const List<(String, String)> _suratStatuses = <(String, String)>[
    ('', 'Semua'),
    ('menunggu_verifikasi', 'Verifikasi'),
    ('perlu_perbaikan', 'Perbaikan'),
    ('menunggu_persetujuan', 'Persetujuan'),
    ('disetujui', 'Disetujui'),
    ('ditolak', 'Ditolak'),
  ];

  static const List<(String, String)> _pengaduanStatuses = <(String, String)>[
    ('', 'Semua'),
    ('baru', 'Baru'),
    ('didisposisikan', 'Didisposisikan'),
    ('diproses', 'Diproses'),
    ('selesai', 'Selesai'),
    ('ditolak', 'Ditolak'),
  ];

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
      final VillageApiService api = context.read<VillageApiService>();
      if (_segmentIndex == 0) {
        final List<PengajuanSuratModel> res =
            await api.fetchMySurat(status: _suratFilter);
        if (!mounted) return;
        setState(() {
          _suratList = res;
          _isLoading = false;
        });
      } else {
        final List<PengaduanModel> res =
            await api.fetchMyPengaduan(status: _pengaduanFilter);
        if (!mounted) return;
        setState(() {
          _pengaduanList = res;
          _isLoading = false;
        });
      }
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
        _error = 'Gagal memuat riwayat aktivitas Anda.';
      });
    }
  }

  Future<void> _openSuratDetail(PengajuanSuratModel item) async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => SuratDetailScreen(
          suratId: item.id,
          initialSummary: item,
        ),
      ),
    );
    if (mounted) reload();
  }

  Future<void> _openPengaduanDetail(PengaduanModel item) async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => PengaduanDetailScreen(
          pengaduanId: item.id,
          initialSummary: item,
        ),
      ),
    );
    if (mounted) reload();
  }

  @override
  Widget build(BuildContext context) {
    final List<(String, String)> filters =
        _segmentIndex == 0 ? _suratStatuses : _pengaduanStatuses;
    final String activeFilter =
        _segmentIndex == 0 ? _suratFilter : _pengaduanFilter;

    return Column(
      children: <Widget>[
        Container(
          color: AppColors.surface,
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.lg,
            AppSpacing.md,
            AppSpacing.lg,
            AppSpacing.md,
          ),
          child: Column(
            children: <Widget>[
              // Segmented Switch: Pengajuan Surat | Pengaduan
              Container(
                padding: const EdgeInsets.all(4),
                decoration: BoxDecoration(
                  color: AppColors.mutedSurface,
                  borderRadius: AppRadii.smRadius,
                  border: Border.all(color: AppColors.border),
                ),
                child: Row(
                  children: <Widget>[
                    Expanded(
                      child: _SegmentButton(
                        label: 'Pengajuan Surat',
                        icon: LucideIcons.fileText,
                        selected: _segmentIndex == 0,
                        onTap: () {
                          if (_segmentIndex == 0) return;
                          setState(() => _segmentIndex = 0);
                          reload();
                        },
                      ),
                    ),
                    Expanded(
                      child: _SegmentButton(
                        label: 'Pengaduan',
                        icon: LucideIcons.messageSquare,
                        selected: _segmentIndex == 1,
                        onTap: () {
                          if (_segmentIndex == 1) return;
                          setState(() => _segmentIndex = 1);
                          reload();
                        },
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.md),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: filters.map((item) {
                    final bool active = activeFilter == item.$1;
                    return Padding(
                      padding: const EdgeInsets.only(right: AppSpacing.sm),
                      child: ChoiceChip(
                        label: Text(item.$2),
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
                          setState(() {
                            if (_segmentIndex == 0) {
                              _suratFilter = item.$1;
                            } else {
                              _pengaduanFilter = item.$1;
                            }
                          });
                          reload();
                        },
                      ),
                    );
                  }).toList(),
                ),
              ),
            ],
          ),
        ),
        const Divider(height: 1),
        Expanded(
          child: RefreshIndicator(
            color: AppColors.primary,
            onRefresh: reload,
            child: _buildList(),
          ),
        ),
      ],
    );
  }

  Widget _buildList() {
    if (_isLoading) {
      return ListView.separated(
        padding: const EdgeInsets.all(AppSpacing.lg),
        itemCount: 3,
        separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.sm),
        itemBuilder: (_, _) => const AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              AppLoadingSkeleton(width: 130, height: 16),
              SizedBox(height: AppSpacing.sm),
              AppLoadingSkeleton(height: 18),
              SizedBox(height: AppSpacing.xs),
              AppLoadingSkeleton(width: 190, height: 14),
            ],
          ),
        ),
      );
    }

    if (_error != null) {
      return ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: <Widget>[
          AppErrorState(
            title: 'Aktivitas Tidak Dapat Dimuat',
            message: _error!,
            onRetry: reload,
            onOpenServerSettings: _isConnectionError
                ? () => ServerSettingsSheet.show(context)
                : null,
          ),
        ],
      );
    }

    if (_segmentIndex == 0) {
      if (_suratList.isEmpty) {
        return ListView(
          padding: const EdgeInsets.all(AppSpacing.lg),
          children: <Widget>[
            AppEmptyState(
              icon: LucideIcons.fileText,
              title: 'Belum Ada Pengajuan Surat',
              message: _suratFilter.isEmpty
                  ? 'Anda belum memiliki pengajuan surat. Mulai ajukan surat melalui tab Layanan.'
                  : 'Tidak ada pengajuan surat dengan status tersebut.',
              actionLabel: _suratFilter.isEmpty
                  ? 'Ajukan Surat Pertama'
                  : 'Tampilkan Semua',
              onAction: _suratFilter.isEmpty
                  ? widget.onGoToServices
                  : () {
                      setState(() => _suratFilter = '');
                      reload();
                    },
            ),
          ],
        );
      }

      return ListView.separated(
        padding: const EdgeInsets.all(AppSpacing.lg),
        itemCount: _suratList.length,
        separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.sm),
        itemBuilder: (_, index) {
          final PengajuanSuratModel item = _suratList[index];
          return AppCard(
            onTap: () => _openSuratDetail(item),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    Expanded(
                      child: Text(
                        item.kodePengajuan,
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
                  cleanDisplayText(item.jenisSuratNama),
                  style: AppTypography.cardTitle,
                ),
                const SizedBox(height: 4),
                Text(
                  cleanDisplayText(item.keperluan),
                  style: AppTypography.caption,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: AppSpacing.sm),
                Row(
                  children: <Widget>[
                    Expanded(
                      child: Text(
                        AppFormatters.dateTime(item.updatedAt ?? item.createdAt),
                        style: AppTypography.tabular(AppTypography.caption),
                      ),
                    ),
                    if (item.isApproved)
                      const Row(
                        mainAxisSize: MainAxisSize.min,
                        children: <Widget>[
                          Icon(
                            LucideIcons.qrCode,
                            size: 14,
                            color: AppColors.successText,
                          ),
                          SizedBox(width: 4),
                          Text(
                            'PDF & QR Siap',
                            style: TextStyle(
                              fontFamily: AppTypography.fontFamily,
                              fontSize: 12,
                              fontWeight: FontWeight.w600,
                              color: AppColors.successText,
                            ),
                          ),
                        ],
                      )
                    else if (item.needsRepair)
                      const Text(
                        'Perlu Unggah Ulang',
                        style: TextStyle(
                          fontFamily: AppTypography.fontFamily,
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                          color: AppColors.warningText,
                        ),
                      ),
                  ],
                ),
              ],
            ),
          );
        },
      );
    }

    // Segment 1: Pengaduan
    if (_pengaduanList.isEmpty) {
      return ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: <Widget>[
          AppEmptyState(
            icon: LucideIcons.messageSquare,
            title: 'Belum Ada Pengaduan',
            message: _pengaduanFilter.isEmpty
                ? 'Anda belum pernah mengirimkan laporan pengaduan masyarakat.'
                : 'Tidak ada pengaduan dengan status tersebut.',
            actionLabel: _pengaduanFilter.isEmpty
                ? 'Ke Menu Layanan'
                : 'Tampilkan Semua',
            onAction: _pengaduanFilter.isEmpty
                ? widget.onGoToServices
                : () {
                    setState(() => _pengaduanFilter = '');
                    reload();
                  },
          ),
        ],
      );
    }

    return ListView.separated(
      padding: const EdgeInsets.all(AppSpacing.lg),
      itemCount: _pengaduanList.length,
      separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.sm),
      itemBuilder: (_, index) {
        final PengaduanModel item = _pengaduanList[index];
        return AppCard(
          onTap: () => _openPengaduanDetail(item),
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
                '${item.kategoriLabel} • ${item.lokasiLengkap}',
                style: AppTypography.caption,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
              ),
              const SizedBox(height: AppSpacing.sm),
              Text(
                AppFormatters.dateTime(item.updatedAt ?? item.createdAt),
                style: AppTypography.tabular(AppTypography.caption),
              ),
            ],
          ),
        );
      },
    );
  }
}

class _SegmentButton extends StatelessWidget {
  const _SegmentButton({
    required this.label,
    required this.icon,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final IconData icon;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: AppRadii.smRadius,
      child: AnimatedContainer(
        duration: AppDurations.fast,
        height: 40,
        decoration: BoxDecoration(
          color: selected ? AppColors.primary : Colors.transparent,
          borderRadius: AppRadii.smRadius,
        ),
        alignment: Alignment.center,
        padding: const EdgeInsets.symmetric(horizontal: AppSpacing.sm),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: <Widget>[
            Icon(
              icon,
              size: 15,
              color: selected ? AppColors.textOnPrimary : AppColors.textSecondary,
            ),
            const SizedBox(width: 6),
            Flexible(
              child: Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: AppTypography.caption.copyWith(
                  color: selected
                      ? AppColors.textOnPrimary
                      : AppColors.textPrimary,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

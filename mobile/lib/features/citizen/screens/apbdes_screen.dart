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

/// Halaman Transparansi APBDes Desa Tanjung Baru (UC-05).
/// Menggunakan progress bar `#83A65D` dengan teks kontras wajib `#222A23` (dilarang putih).
class ApbdesScreen extends StatefulWidget {
  const ApbdesScreen({super.key, this.initialData});

  final ApbdesResponseModel? initialData;

  @override
  State<ApbdesScreen> createState() => _ApbdesScreenState();
}

class _ApbdesScreenState extends State<ApbdesScreen> {
  ApbdesResponseModel? _data;
  int? _selectedYear;
  bool _isLoading = true;
  String? _error;
  bool _isConnectionError = false;

  @override
  void initState() {
    super.initState();
    if (widget.initialData != null) {
      _data = widget.initialData;
      _selectedYear = widget.initialData!.tahun;
      _isLoading = false;
    } else {
      _load();
    }
  }

  Future<void> _load({int? tahun}) async {
    setState(() {
      _isLoading = true;
      _error = null;
      _isConnectionError = false;
    });

    try {
      final ApbdesResponseModel result = await context
          .read<VillageApiService>()
          .fetchApbdes(tahun: tahun ?? _selectedYear);
      if (!mounted) return;
      setState(() {
        _data = result;
        _selectedYear = result.tahun;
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
        _error = 'Gagal memuat data transparansi APBDes.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Transparansi APBDes'),
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.of(context).pop(),
          icon: const Icon(LucideIcons.arrowLeft, size: 20),
        ),
      ),
      body: RefreshIndicator(
        color: AppColors.primary,
        onRefresh: () => _load(tahun: _selectedYear),
        child: _buildBody(),
      ),
    );
  }

  Widget _buildBody() {
    if (_isLoading) {
      return ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: const <Widget>[
          AppLoadingSkeleton(height: 52),
          SizedBox(height: AppSpacing.md),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                AppLoadingSkeleton(width: 150, height: 16),
                SizedBox(height: AppSpacing.sm),
                AppLoadingSkeleton(height: 24),
                SizedBox(height: AppSpacing.md),
                AppLoadingSkeleton(height: 12),
              ],
            ),
          ),
          SizedBox(height: AppSpacing.md),
          AppCard(child: AppLoadingSkeleton(height: 110)),
        ],
      );
    }

    if (_error != null) {
      return ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: <Widget>[
          AppErrorState(
            title: 'Data APBDes Gagal Dimuat',
            message: _error!,
            onRetry: () => _load(tahun: _selectedYear),
            onOpenServerSettings: _isConnectionError
                ? () => ServerSettingsSheet.show(context)
                : null,
          ),
        ],
      );
    }

    final ApbdesResponseModel? data = _data;
    if (data == null) {
      return ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: const <Widget>[
          AppEmptyState(
            icon: LucideIcons.wallet,
            title: 'Data APBDes Belum Tersedia',
            message: 'Belum ada data anggaran desa yang dipublikasikan.',
          ),
        ],
      );
    }

    final List<int> years = data.tahunTersedia.isNotEmpty
        ? data.tahunTersedia
        : <int>[data.tahun];
    final int activeYear = years.contains(_selectedYear)
        ? _selectedYear!
        : data.tahun;
    final AnggaranSummaryModel summary = data.summary;
    final double ratio =
        (summary.persentaseRealisasi / 100).clamp(0.0, 1.0);

    // Kelompokkan rincian item berdasarkan bidang agar mudah ditelusuri warga.
    final Map<String, List<AnggaranDesaItemModel>> groupedItems =
        <String, List<AnggaranDesaItemModel>>{};
    for (final AnggaranDesaItemModel item in data.items) {
      groupedItems
          .putIfAbsent(item.bidang, () => <AnggaranDesaItemModel>[])
          .add(item);
    }

    return ListView(
      padding: const EdgeInsets.all(AppSpacing.lg),
      children: <Widget>[
        // Pemilih Tahun Anggaran
        AppCard(
          padding: const EdgeInsets.symmetric(
            horizontal: AppSpacing.lg,
            vertical: AppSpacing.md,
          ),
          child: Row(
            children: <Widget>[
              const Icon(
                LucideIcons.calendar,
                size: 18,
                color: AppColors.primary,
              ),
              const SizedBox(width: AppSpacing.sm),
              const Expanded(
                child: Text(
                  'Tahun Anggaran',
                  style: AppTypography.label,
                ),
              ),
              DropdownButtonHideUnderline(
                child: DropdownButton<int>(
                  key: const Key('apbdes_year_dropdown'),
                  value: activeYear,
                  borderRadius: AppRadii.smRadius,
                  dropdownColor: AppColors.surface,
                  style: AppTypography.tabular(
                    AppTypography.label.copyWith(color: AppColors.primary),
                  ),
                  items: years
                      .map(
                        (year) => DropdownMenuItem<int>(
                          value: year,
                          child: Text('Tahun $year'),
                        ),
                      )
                      .toList(),
                  onChanged: (nextYear) {
                    if (nextYear == null || nextYear == activeYear) return;
                    setState(() => _selectedYear = nextYear);
                    _load(tahun: nextYear);
                  },
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.md),

        if (data.items.isEmpty) ...<Widget>[
          AppEmptyState(
            icon: LucideIcons.wallet,
            title: 'Belum Ada Publikasi APBDes $activeYear',
            message:
                'Pemerintah Desa Tanjung Baru belum mempublikasikan rincian anggaran untuk tahun $activeYear.',
          ),
        ] else ...<Widget>[
          // 4 Kartu Ringkasan KPI (2x2 responsif bebas overflow)
          Row(
            children: <Widget>[
              Expanded(
                child: _ApbdesMetricCard(
                  label: 'Total Pendapatan',
                  value: AppFormatters.rupiah(summary.totalPendapatanAnggaran),
                  subLabel:
                      'Realisasi ${AppFormatters.rupiah(summary.totalPendapatanRealisasi)}',
                  icon: LucideIcons.banknote,
                ),
              ),
              const SizedBox(width: AppSpacing.sm),
              Expanded(
                child: _ApbdesMetricCard(
                  label: 'Total Anggaran',
                  value: AppFormatters.rupiah(summary.totalBelanjaAnggaran),
                  subLabel: 'Pagu Belanja $activeYear',
                  icon: LucideIcons.wallet,
                ),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.sm),
          Row(
            children: <Widget>[
              Expanded(
                child: _ApbdesMetricCard(
                  label: 'Total Pengeluaran',
                  value: AppFormatters.rupiah(summary.totalBelanjaRealisasi),
                  subLabel: 'Realisasi Belanja',
                  icon: LucideIcons.trendingUp,
                ),
              ),
              const SizedBox(width: AppSpacing.sm),
              Expanded(
                child: _ApbdesMetricCard(
                  label: 'Realisasi Belanja',
                  value: AppFormatters.percent(summary.persentaseRealisasi),
                  subLabel: 'Serapan APBDes',
                  icon: LucideIcons.activity,
                  highlightFresh: true,
                ),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.md),

          // Kartu Progress Realisasi (#83A65D dengan teks kontras #222A23)
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    const Expanded(
                      child: Text(
                        'Capaian Serapan Belanja Desa',
                        style: AppTypography.cardTitle,
                      ),
                    ),
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 10,
                        vertical: 4,
                      ),
                      decoration: const BoxDecoration(
                        color: AppColors.fresh,
                        borderRadius: AppRadii.smRadius,
                      ),
                      child: Text(
                        AppFormatters.percent(summary.persentaseRealisasi),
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
                ClipRRect(
                  borderRadius: AppRadii.smRadius,
                  child: LinearProgressIndicator(
                    value: ratio,
                    minHeight: 10,
                    backgroundColor: AppColors.mutedSurface,
                    valueColor: const AlwaysStoppedAnimation<Color>(
                      AppColors.fresh,
                    ),
                  ),
                ),
                const SizedBox(height: AppSpacing.sm),
                Text(
                  'Terealisasi ${AppFormatters.rupiah(summary.totalBelanjaRealisasi)} dari total pagu belanja ${AppFormatters.rupiah(summary.totalBelanjaAnggaran)}.',
                  style: AppTypography.tabular(AppTypography.caption),
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.lg),

          const Text(
            'Rincian Per Bidang',
            style: AppTypography.sectionTitle,
          ),
          const SizedBox(height: AppSpacing.sm),

          ...data.perBidang.map((bidang) {
            final List<AnggaranDesaItemModel> childItems =
                groupedItems[bidang.bidang] ?? <AnggaranDesaItemModel>[];
            final double bRatio = (bidang.persentase / 100).clamp(0.0, 1.0);

            return Padding(
              padding: const EdgeInsets.only(bottom: AppSpacing.sm),
              child: AppCard(
                padding: EdgeInsets.zero,
                child: Theme(
                  data: Theme.of(context).copyWith(
                    dividerColor: Colors.transparent,
                  ),
                  child: ExpansionTile(
                    tilePadding: const EdgeInsets.symmetric(
                      horizontal: AppSpacing.lg,
                      vertical: AppSpacing.xs,
                    ),
                    childrenPadding: const EdgeInsets.fromLTRB(
                      AppSpacing.lg,
                      0,
                      AppSpacing.lg,
                      AppSpacing.md,
                    ),
                    title: Text(
                      bidang.bidang,
                      style: AppTypography.cardTitle,
                    ),
                    subtitle: Padding(
                      padding: const EdgeInsets.only(top: 6),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Row(
                            children: <Widget>[
                              AppStatusBadge(
                                status: bidang.jenis,
                                customLabel: bidang.jenis == 'pendapatan'
                                    ? 'Pendapatan'
                                    : (bidang.jenis == 'pembiayaan'
                                        ? 'Pembiayaan'
                                        : 'Belanja'),
                                customTone: bidang.jenis == 'pendapatan'
                                    ? AppBadgeTone.success
                                    : AppBadgeTone.info,
                              ),
                              const SizedBox(width: AppSpacing.sm),
                              Expanded(
                                child: Text(
                                  AppFormatters.rupiah(bidang.anggaran),
                                  textAlign: TextAlign.end,
                                  style: AppTypography.tabular(
                                    AppTypography.label,
                                  ),
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 8),
                          ClipRRect(
                            borderRadius: AppRadii.smRadius,
                            child: LinearProgressIndicator(
                              value: bRatio,
                              minHeight: 6,
                              backgroundColor: AppColors.mutedSurface,
                              valueColor: const AlwaysStoppedAnimation<Color>(
                                AppColors.fresh,
                              ),
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            'Realisasi ${AppFormatters.rupiah(bidang.realisasi)} (${AppFormatters.percent(bidang.persentase)}) • ${bidang.jumlahPos} pos',
                            style: AppTypography.tabular(AppTypography.caption),
                          ),
                        ],
                      ),
                    ),
                    children: <Widget>[
                      const Divider(),
                      const SizedBox(height: AppSpacing.sm),
                      ...childItems.map(
                        (item) => Container(
                          margin: const EdgeInsets.only(bottom: AppSpacing.sm),
                          padding: const EdgeInsets.all(AppSpacing.md),
                          decoration: BoxDecoration(
                            color: AppColors.background,
                            borderRadius: AppRadii.smRadius,
                            border: Border.all(color: AppColors.border),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: <Widget>[
                              Text(item.uraian, style: AppTypography.label),
                              if (item.sumberDana != null &&
                                  item.sumberDana!.isNotEmpty) ...<Widget>[
                                const SizedBox(height: 2),
                                Text(
                                  'Sumber Dana: ${item.sumberDana}',
                                  style: AppTypography.caption,
                                ),
                              ],
                              const SizedBox(height: AppSpacing.sm),
                              Row(
                                children: <Widget>[
                                  Expanded(
                                    child: Text(
                                      'Anggaran: ${AppFormatters.rupiah(item.anggaran)}',
                                      style: AppTypography.tabular(
                                        AppTypography.caption,
                                      ),
                                    ),
                                  ),
                                  Text(
                                    AppFormatters.percent(item.persentase),
                                    style: AppTypography.tabular(
                                      AppTypography.caption.copyWith(
                                        color: AppColors.primary,
                                        fontWeight: FontWeight.w700,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 2),
                              Text(
                                'Realisasi: ${AppFormatters.rupiah(item.realisasi)}',
                                style: AppTypography.tabular(
                                  AppTypography.caption.copyWith(
                                    color: AppColors.textPrimary,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            );
          }),
        ],
        const SizedBox(height: AppSpacing.xl),
      ],
    );
  }
}

class _ApbdesMetricCard extends StatelessWidget {
  const _ApbdesMetricCard({
    required this.label,
    required this.value,
    required this.subLabel,
    required this.icon,
    this.highlightFresh = false,
  });

  final String label;
  final String value;
  final String subLabel;
  final IconData icon;
  final bool highlightFresh;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.all(AppSpacing.md),
      backgroundColor: highlightFresh ? AppColors.fresh : AppColors.surface,
      borderColor: highlightFresh
          ? AppColors.secondary.withValues(alpha: 0.45)
          : AppColors.border,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              Icon(
                icon,
                size: 15,
                color: highlightFresh
                    ? AppColors.textOnFresh
                    : AppColors.secondary,
              ),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: AppTypography.caption.copyWith(
                    color: highlightFresh
                        ? AppColors.textOnFresh
                        : AppColors.textSecondary,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.sm),
          Text(
            value,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: AppTypography.tabular(
              AppTypography.cardTitle.copyWith(
                fontSize: 14,
                color: highlightFresh
                    ? AppColors.textOnFresh
                    : AppColors.textPrimary,
              ),
            ),
          ),
          const SizedBox(height: 2),
          Text(
            subLabel,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: AppTypography.caption.copyWith(
              fontSize: 11,
              color: highlightFresh
                  ? AppColors.textOnFresh.withValues(alpha: 0.82)
                  : AppColors.textSecondary,
            ),
          ),
        ],
      ),
    );
  }
}

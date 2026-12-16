import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_motion.dart';
import '../../../core/widgets/app_states.dart';
import '../../auth/widgets/server_settings_sheet.dart';
import '../models/village_models.dart';
import '../services/village_api_service.dart';
import 'pengaduan_form_screen.dart';
import 'surat_form_screen.dart';

/// Tab 2 CitizenShell — Pusat Layanan Warga (Pengaduan & 7 Jenis Surat Dinamis — UC-06, UC-08).
class CitizenServicesTab extends StatefulWidget {
  const CitizenServicesTab({
    super.key,
    required this.onSubmittedActivity,
  });

  final VoidCallback onSubmittedActivity;

  @override
  State<CitizenServicesTab> createState() => _CitizenServicesTabState();
}

class _CitizenServicesTabState extends State<CitizenServicesTab> {
  final TextEditingController _searchController = TextEditingController();
  List<JenisSuratModel> _jenisSurat = <JenisSuratModel>[];
  bool _isLoading = true;
  String? _error;
  bool _isConnectionError = false;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _isLoading = true;
      _error = null;
      _isConnectionError = false;
    });

    try {
      final List<JenisSuratModel> list =
          await context.read<VillageApiService>().fetchJenisSurat();
      if (!mounted) return;
      setState(() {
        _jenisSurat = list;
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
        _error = 'Gagal memuat daftar layanan surat desa.';
      });
    }
  }

  Future<void> _openSuratForm(JenisSuratModel jenis) async {
    final Object? result = await Navigator.of(context).push<Object?>(
      MaterialPageRoute<Object?>(
        builder: (_) => SuratFormScreen(jenisSurat: jenis),
      ),
    );
    if (result != null && mounted) {
      widget.onSubmittedActivity();
    }
  }

  Future<void> _openPengaduanForm() async {
    final Object? result = await Navigator.of(context).push<Object?>(
      MaterialPageRoute<Object?>(
        builder: (_) => const PengaduanFormScreen(),
      ),
    );
    if (result != null && mounted) {
      widget.onSubmittedActivity();
    }
  }

  @override
  Widget build(BuildContext context) {
    final String query = _searchController.text.trim().toLowerCase();
    final List<JenisSuratModel> filtered = query.isEmpty
        ? _jenisSurat
        : _jenisSurat.where((j) {
            return j.nama.toLowerCase().contains(query) ||
                j.kode.toLowerCase().contains(query) ||
                (j.deskripsi ?? '').toLowerCase().contains(query);
          }).toList();

    return RefreshIndicator(
      color: AppColors.primary,
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: <Widget>[
          // Featured Dark-Emerald Pengaduan Banner Card
          FadeSlideIn(
            child: Container(
              decoration: BoxDecoration(
                color: AppColors.primary,
                borderRadius: BorderRadius.circular(18),
                boxShadow: const <BoxShadow>[
                  BoxShadow(
                    color: Color(0x14222A23),
                    blurRadius: 18,
                    offset: Offset(0, 6),
                  ),
                ],
              ),
              clipBehavior: Clip.antiAlias,
              child: Material(
                color: Colors.transparent,
                child: InkWell(
                  onTap: _openPengaduanForm,
                  splashColor: AppColors.surface.withValues(alpha: 0.1),
                  child: CustomPaint(
                    painter: const ContourPatternPainter(),
                    child: Padding(
                      padding: const EdgeInsets.all(18),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: <Widget>[
                          Row(
                            children: <Widget>[
                              Container(
                                width: 44,
                                height: 44,
                                decoration: BoxDecoration(
                                  color:
                                      AppColors.accent.withValues(alpha: 0.2),
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: AppColors.accent
                                        .withValues(alpha: 0.55),
                                  ),
                                ),
                                child: const Icon(
                                  LucideIcons.messageSquare,
                                  size: 20,
                                  color: Color(0xFFE5C98F),
                                ),
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: <Widget>[
                                    Text(
                                      'Pengaduan Masyarakat',
                                      style: AppTypography.cardTitle.copyWith(
                                        color: AppColors.surface,
                                        fontSize: 16,
                                      ),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      'Laporkan kendala fasilitas atau layanan desa disertai foto bukti.',
                                      style: AppTypography.caption.copyWith(
                                        color: AppColors.textOnPrimary
                                            .withValues(alpha: 0.8),
                                      ),
                                      maxLines: 2,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 14),
                          Align(
                            alignment: Alignment.centerRight,
                            child: Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 14,
                                vertical: 9,
                              ),
                              decoration: BoxDecoration(
                                color: AppColors.surface,
                                borderRadius: BorderRadius.circular(10),
                                border: Border.all(
                                  color:
                                      AppColors.accent.withValues(alpha: 0.65),
                                ),
                              ),
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: <Widget>[
                                  Text(
                                    'Buat Aduan',
                                    style: AppTypography.label.copyWith(
                                      color: AppColors.primary,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                  const SizedBox(width: 6),
                                  const Icon(
                                    LucideIcons.arrowRight,
                                    size: 15,
                                    color: AppColors.primary,
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
          const SizedBox(height: AppSpacing.xl),

          // Bagian Pelayanan Surat Administrasi
          const Text(
            'Pelayanan Surat Administrasi',
            style: AppTypography.sectionTitle,
          ),
          const SizedBox(height: 3),
          Text(
            'Pilih jenis surat untuk melihat syarat berkas dan mengajukan secara online.',
            style: AppTypography.caption,
          ),
          const SizedBox(height: AppSpacing.md),

          TextField(
            controller: _searchController,
            decoration: InputDecoration(
              hintText: 'Cari jenis surat (SKD, SKU, SKTM...)',
              fillColor: AppColors.surface,
              border: OutlineInputBorder(
                borderRadius: BorderRadius.circular(14),
                borderSide: const BorderSide(color: AppColors.border),
              ),
              enabledBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(14),
                borderSide: const BorderSide(color: AppColors.border),
              ),
              focusedBorder: OutlineInputBorder(
                borderRadius: BorderRadius.circular(14),
                borderSide: const BorderSide(
                  color: AppColors.primary,
                  width: 1.5,
                ),
              ),
              prefixIcon: const Icon(
                LucideIcons.search,
                size: 18,
                color: AppColors.textSecondary,
              ),
              suffixIcon: _searchController.text.isNotEmpty
                  ? IconButton(
                      tooltip: 'Hapus pencarian',
                      onPressed: () {
                        _searchController.clear();
                        setState(() {});
                      },
                      icon: const Icon(LucideIcons.x, size: 18),
                    )
                  : null,
            ),
            onChanged: (_) => setState(() {}),
          ),
          const SizedBox(height: AppSpacing.md),

          if (_isLoading)
            ...List<Widget>.generate(
              3,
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
                      AppLoadingSkeleton(width: 210, height: 14),
                    ],
                  ),
                ),
              ),
            )
          else if (_error != null)
            AppErrorState(
              title: 'Daftar Jenis Surat Gagal Dimuat',
              message: _error!,
              onRetry: _load,
              onOpenServerSettings: _isConnectionError
                  ? () => ServerSettingsSheet.show(context)
                  : null,
            )
          else if (filtered.isEmpty)
            AppEmptyState(
              icon: LucideIcons.fileText,
              title: 'Jenis Surat Tidak Ditemukan',
              message:
                  'Tidak ada jenis surat aktif yang sesuai dengan kata kunci pencarian Anda.',
              actionLabel: query.isNotEmpty ? 'Tampilkan Semua' : null,
              onAction: query.isNotEmpty
                  ? () {
                      _searchController.clear();
                      setState(() {});
                    }
                  : null,
            )
          else
            ...filtered.map(
              (jenis) => Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: AppCard(
                  padding: const EdgeInsets.all(14),
                  onTap: () => _openSuratForm(jenis),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      // Lencana Kode Surat
                      Container(
                        constraints: const BoxConstraints(
                          minWidth: 52,
                          minHeight: 46,
                        ),
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 10,
                        ),
                        decoration: BoxDecoration(
                          color: AppColors.mutedSurface,
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(
                            color: AppColors.border.withValues(alpha: 0.8),
                          ),
                        ),
                        alignment: Alignment.center,
                        child: Text(
                          jenis.kode,
                          style: AppTypography.tabular(
                            AppTypography.caption.copyWith(
                              color: AppColors.primary,
                              fontWeight: FontWeight.w700,
                              fontSize: 12,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: <Widget>[
                            Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: <Widget>[
                                Expanded(
                                  child: Text(
                                    cleanDisplayText(jenis.nama),
                                    style: AppTypography.cardTitle,
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                                const SizedBox(width: 6),
                                const Padding(
                                  padding: EdgeInsets.only(top: 2),
                                  child: Icon(
                                    LucideIcons.chevronRight,
                                    size: 17,
                                    color: AppColors.textSecondary,
                                  ),
                                ),
                              ],
                            ),
                            if (jenis.deskripsi != null &&
                                cleanDisplayText(jenis.deskripsi)
                                    .isNotEmpty) ...<Widget>[
                              const SizedBox(height: 3),
                              Text(
                                cleanDisplayText(jenis.deskripsi),
                                style: AppTypography.caption,
                                maxLines: 2,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ],
                            const SizedBox(height: 10),
                            Wrap(
                              spacing: 8,
                              runSpacing: 6,
                              children: <Widget>[
                                _MicroMetaChip(
                                  icon: LucideIcons.clock,
                                  text: 'Estimasi ${jenis.estimasiHari} hari',
                                ),
                                _MicroMetaChip(
                                  icon: LucideIcons.fileCheck,
                                  text:
                                      '${jenis.syaratLampiran.length} berkas syarat',
                                ),
                              ],
                            ),
                          ],
                        ),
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

class _MicroMetaChip extends StatelessWidget {
  const _MicroMetaChip({
    required this.icon,
    required this.text,
  });

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: AppColors.background,
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: AppColors.border),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          Icon(icon, size: 12, color: AppColors.secondary),
          const SizedBox(width: 5),
          Flexible(
            child: Text(
              text,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: AppTypography.tabular(
                AppTypography.caption.copyWith(
                  fontSize: 11,
                  fontWeight: FontWeight.w600,
                  color: AppColors.textSecondary,
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

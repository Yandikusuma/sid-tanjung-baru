import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/app_button.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_states.dart';
import '../../auth/widgets/server_settings_sheet.dart';
import '../../verification/screens/qr_verify_screen.dart';
import '../models/village_models.dart';
import '../services/village_api_service.dart';
import 'apbdes_screen.dart';
import 'pengaduan_form_screen.dart';
import 'surat_form_screen.dart';

/// Tab 2 CitizenShell — Pusat Layanan Warga (7 Jenis Surat Dinamis, Pengaduan,
/// Transparansi APBDes, dan Verifikasi QR — UC-06, UC-08, UC-09).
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
          // Aksi Pengaduan & Layanan Terkait
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: <Widget>[
                Row(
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
                        size: 20,
                        color: AppColors.primary,
                      ),
                    ),
                    const SizedBox(width: AppSpacing.md),
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            'Pengaduan Masyarakat',
                            style: AppTypography.cardTitle,
                          ),
                          Text(
                            'Laporkan kendala fasilitas atau layanan desa disertai foto bukti.',
                            style: AppTypography.caption,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: AppSpacing.md),
                AppButton(
                  label: 'Buat Pengaduan Baru',
                  icon: LucideIcons.plus,
                  variant: AppButtonVariant.primary,
                  onPressed: _openPengaduanForm,
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.sm),

          Row(
            children: <Widget>[
              Expanded(
                child: AppCard(
                  padding: const EdgeInsets.all(AppSpacing.md),
                  onTap: () {
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => const ApbdesScreen(),
                      ),
                    );
                  },
                  child: const Row(
                    children: <Widget>[
                      Icon(
                        LucideIcons.wallet,
                        size: 18,
                        color: AppColors.secondary,
                      ),
                      SizedBox(width: AppSpacing.sm),
                      Expanded(
                        child: Text(
                          'APBDes',
                          style: AppTypography.label,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      Icon(
                        LucideIcons.chevronRight,
                        size: 16,
                        color: AppColors.textSecondary,
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: AppSpacing.sm),
              Expanded(
                child: AppCard(
                  padding: const EdgeInsets.all(AppSpacing.md),
                  onTap: () {
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => const QrVerifyScreen(),
                      ),
                    );
                  },
                  child: const Row(
                    children: <Widget>[
                      Icon(
                        LucideIcons.qrCode,
                        size: 18,
                        color: AppColors.primary,
                      ),
                      SizedBox(width: AppSpacing.sm),
                      Expanded(
                        child: Text(
                          'Verifikasi QR',
                          style: AppTypography.label,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                      Icon(
                        LucideIcons.chevronRight,
                        size: 16,
                        color: AppColors.textSecondary,
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.xl),

          // Bagian Pelayanan Surat Administrasi
          const Text(
            'Pelayanan Surat Administrasi',
            style: AppTypography.sectionTitle,
          ),
          const SizedBox(height: 4),
          Text(
            'Pilih jenis surat di bawah untuk melihat persyaratan berkas dan mengajukan permohonan online.',
            style: AppTypography.caption,
          ),
          const SizedBox(height: AppSpacing.md),

          TextField(
            controller: _searchController,
            decoration: InputDecoration(
              hintText: 'Cari jenis surat (SKD, SKU, SKTM...)',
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
                padding: const EdgeInsets.only(bottom: AppSpacing.sm),
                child: AppCard(
                  onTap: () => _openSuratForm(jenis),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Row(
                        children: <Widget>[
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 4,
                            ),
                            decoration: const BoxDecoration(
                              color: AppColors.mutedSurface,
                              borderRadius: AppRadii.smRadius,
                            ),
                            child: Text(
                              jenis.kode,
                              style: AppTypography.tabular(
                                AppTypography.caption.copyWith(
                                  color: AppColors.primary,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(width: AppSpacing.sm),
                          Expanded(
                            child: Text(
                              'Estimasi ${jenis.estimasiHari} hari kerja',
                              style: AppTypography.caption,
                            ),
                          ),
                          const Icon(
                            LucideIcons.chevronRight,
                            size: 18,
                            color: AppColors.textSecondary,
                          ),
                        ],
                      ),
                      const SizedBox(height: AppSpacing.sm),
                      Text(jenis.nama, style: AppTypography.cardTitle),
                      if (jenis.deskripsi != null &&
                          jenis.deskripsi!.trim().isNotEmpty) ...<Widget>[
                        const SizedBox(height: 2),
                        Text(
                          jenis.deskripsi!.trim(),
                          style: AppTypography.caption,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
                      if (jenis.syaratLampiran.isNotEmpty) ...<Widget>[
                        const SizedBox(height: AppSpacing.sm),
                        Text(
                          'Syarat: ${jenis.syaratLampiran.take(3).join(', ')}${jenis.syaratLampiran.length > 3 ? ' (+${jenis.syaratLampiran.length - 3} lainnya)' : ''}',
                          style: AppTypography.caption.copyWith(
                            color: AppColors.secondary,
                            fontWeight: FontWeight.w500,
                          ),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                        ),
                      ],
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

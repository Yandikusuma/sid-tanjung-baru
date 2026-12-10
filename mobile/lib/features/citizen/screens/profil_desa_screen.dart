import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_states.dart';
import '../../auth/widgets/server_settings_sheet.dart';
import '../models/village_models.dart';
import '../services/village_api_service.dart';

/// Halaman Profil Resmi Desa Tanjung Baru (UC-04).
class ProfilDesaScreen extends StatefulWidget {
  const ProfilDesaScreen({super.key, this.initialData});

  final ProfilDesaModel? initialData;

  @override
  State<ProfilDesaScreen> createState() => _ProfilDesaScreenState();
}

class _ProfilDesaScreenState extends State<ProfilDesaScreen> {
  ProfilDesaModel? _profil;
  bool _isLoading = true;
  String? _error;
  bool _isConnectionError = false;

  @override
  void initState() {
    super.initState();
    if (widget.initialData != null) {
      _profil = widget.initialData;
      _isLoading = false;
    } else {
      _load();
    }
  }

  Future<void> _load() async {
    setState(() {
      _isLoading = true;
      _error = null;
      _isConnectionError = false;
    });

    try {
      final ProfilDesaModel data =
          await context.read<VillageApiService>().fetchProfilDesa();
      if (!mounted) return;
      setState(() {
        _profil = data;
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
        _error = 'Gagal memuat profil resmi desa.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Profil Resmi Desa'),
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.of(context).pop(),
          icon: const Icon(LucideIcons.arrowLeft, size: 20),
        ),
      ),
      body: RefreshIndicator(
        color: AppColors.primary,
        onRefresh: _load,
        child: _buildBody(),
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
                AppLoadingSkeleton(width: 180, height: 20),
                SizedBox(height: AppSpacing.sm),
                AppLoadingSkeleton(height: 14),
                SizedBox(height: AppSpacing.sm),
                AppLoadingSkeleton(width: 220, height: 14),
              ],
            ),
          ),
          SizedBox(height: AppSpacing.md),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                AppLoadingSkeleton(width: 140, height: 18),
                SizedBox(height: AppSpacing.md),
                AppLoadingSkeleton(height: 60),
              ],
            ),
          ),
        ],
      );
    }

    if (_error != null) {
      return ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: <Widget>[
          AppErrorState(
            title: 'Profil Desa Tidak Dapat Dimuat',
            message: _error!,
            onRetry: _load,
            onOpenServerSettings: _isConnectionError
                ? () => ServerSettingsSheet.show(context)
                : null,
          ),
        ],
      );
    }

    final ProfilDesaModel? p = _profil;
    if (p == null) {
      return ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: const <Widget>[
          AppEmptyState(
            icon: LucideIcons.landmark,
            title: 'Profil Desa Belum Tersedia',
            message: 'Data profil resmi Desa Tanjung Baru belum dipublikasikan.',
          ),
        ],
      );
    }

    return ListView(
      padding: const EdgeInsets.all(AppSpacing.lg),
      children: <Widget>[
        // Identitas Instansi Desa
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Row(
                children: <Widget>[
                  const SidMonogram(size: 48),
                  const SizedBox(width: AppSpacing.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Text(p.namaDesa, style: AppTypography.pageTitle),
                        const SizedBox(height: 2),
                        Text(
                          'Kec. ${p.kecamatan} • Kab. ${p.kabupaten}',
                          style: AppTypography.caption,
                        ),
                        Text(
                          'Provinsi ${p.provinsi}${p.kodePos != null ? ' • ${p.kodePos}' : ''}',
                          style: AppTypography.caption,
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.lg),
              const Divider(),
              const SizedBox(height: AppSpacing.md),
              if (p.namaKepalaDesa != null && p.namaKepalaDesa!.isNotEmpty)
                _ProfilRow(
                  icon: LucideIcons.badgeCheck,
                  label: 'Kepala Desa',
                  value: p.namaKepalaDesa!,
                ),
              if (p.alamatKantor != null && p.alamatKantor!.isNotEmpty)
                _ProfilRow(
                  icon: LucideIcons.mapPin,
                  label: 'Alamat Kantor',
                  value: p.alamatKantor!,
                ),
              if (p.jamPelayanan != null && p.jamPelayanan!.isNotEmpty)
                _ProfilRow(
                  icon: LucideIcons.clock,
                  label: 'Jam Pelayanan',
                  value: p.jamPelayanan!,
                ),
              if (p.telepon != null && p.telepon!.isNotEmpty)
                _ProfilRow(
                  icon: LucideIcons.phone,
                  label: 'Telepon',
                  value: p.telepon!,
                ),
              if (p.email != null && p.email!.isNotEmpty)
                _ProfilRow(
                  icon: LucideIcons.mail,
                  label: 'Email Resmi',
                  value: p.email!,
                ),
              if (p.luasWilayah != null && p.luasWilayah!.isNotEmpty)
                _ProfilRow(
                  icon: LucideIcons.map,
                  label: 'Luas Wilayah',
                  value: p.luasWilayah!,
                ),
            ],
          ),
        ),
        if (p.visi != null && p.visi!.trim().isNotEmpty) ...<Widget>[
          const SizedBox(height: AppSpacing.md),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const _SectionHeading(
                  icon: LucideIcons.shieldCheck,
                  title: 'Visi Desa',
                ),
                const SizedBox(height: AppSpacing.sm),
                Text(p.visi!.trim(), style: AppTypography.body),
              ],
            ),
          ),
        ],
        if (p.misi != null && p.misi!.trim().isNotEmpty) ...<Widget>[
          const SizedBox(height: AppSpacing.md),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const _SectionHeading(
                  icon: LucideIcons.clipboardCheck,
                  title: 'Misi Desa',
                ),
                const SizedBox(height: AppSpacing.sm),
                Text(p.misi!.trim(), style: AppTypography.body),
              ],
            ),
          ),
        ],
        if (p.sejarah != null && p.sejarah!.trim().isNotEmpty) ...<Widget>[
          const SizedBox(height: AppSpacing.md),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const _SectionHeading(
                  icon: LucideIcons.landmark,
                  title: 'Sejarah & Gambaran Umum',
                ),
                const SizedBox(height: AppSpacing.sm),
                Text(p.sejarah!.trim(), style: AppTypography.body),
              ],
            ),
          ),
        ],
        if (p.batasWilayah.isNotEmpty) ...<Widget>[
          const SizedBox(height: AppSpacing.md),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const _SectionHeading(
                  icon: LucideIcons.globe,
                  title: 'Batas Wilayah Desa',
                ),
                const SizedBox(height: AppSpacing.md),
                ...p.batasWilayah.entries.map(
                  (entry) => Padding(
                    padding: const EdgeInsets.only(bottom: AppSpacing.sm),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        SizedBox(
                          width: 96,
                          child: Text(
                            _capitalize(entry.key),
                            style: AppTypography.caption,
                          ),
                        ),
                        Expanded(
                          child: Text(
                            entry.value,
                            style: AppTypography.label,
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
        const SizedBox(height: AppSpacing.xl),
      ],
    );
  }

  String _capitalize(String raw) {
    final String t = raw.trim();
    if (t.isEmpty) return t;
    return t[0].toUpperCase() + t.substring(1);
  }
}

class _SectionHeading extends StatelessWidget {
  const _SectionHeading({required this.icon, required this.title});

  final IconData icon;
  final String title;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: <Widget>[
        Icon(icon, size: 18, color: AppColors.primary),
        const SizedBox(width: AppSpacing.sm),
        Text(title, style: AppTypography.sectionTitle),
      ],
    );
  }
}

class _ProfilRow extends StatelessWidget {
  const _ProfilRow({
    required this.icon,
    required this.label,
    required this.value,
  });

  final IconData icon;
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: AppSpacing.md),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Padding(
            padding: const EdgeInsets.only(top: 2),
            child: Icon(icon, size: 16, color: AppColors.earthFiber),
          ),
          const SizedBox(width: AppSpacing.sm),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(label, style: AppTypography.caption),
                const SizedBox(height: 2),
                Text(value, style: AppTypography.body),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

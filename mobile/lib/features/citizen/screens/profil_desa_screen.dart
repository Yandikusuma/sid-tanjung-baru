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

  /// Memecah teks Misi bernomor (`1. ...`, `2. ...`, atau per baris) menjadi daftar rapi.
  List<String> _parseMisiItems(String rawMisi) {
    final String cleaned = cleanDisplayText(rawMisi);
    if (cleaned.isEmpty) return <String>[];

    // Pecah berdasarkan baris baru terlebih dahulu, lalu cek pola angka inline.
    List<String> lines = cleaned
        .split(RegExp(r'\r?\n'))
        .map((e) => e.trim())
        .where((e) => e.isNotEmpty)
        .toList();

    if (lines.length == 1 && RegExp(r'\b[1-9]\.\s').hasMatch(lines.first)) {
      lines = lines.first
          .split(RegExp(r'(?=\b[1-9]\.\s)'))
          .map((e) => e.trim())
          .where((e) => e.isNotEmpty)
          .toList();
    }

    return lines
        .map((e) => e.replaceFirst(RegExp(r'^\d+[\.\)\-]\s*'), '').trim())
        .where((e) => e.isNotEmpty)
        .toList();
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
      body: SafeArea(
        top: false,
        bottom: true,
        child: RefreshIndicator(
          color: AppColors.primary,
          onRefresh: _load,
          child: _buildBody(context),
        ),
      ),
    );
  }

  Widget _buildBody(BuildContext context) {
    final double bottomPad = MediaQuery.paddingOf(context).bottom + 24;

    if (_isLoading) {
      return ListView(
        padding: EdgeInsets.fromLTRB(
          AppSpacing.lg,
          AppSpacing.lg,
          AppSpacing.lg,
          bottomPad,
        ),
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
        padding: EdgeInsets.fromLTRB(
          AppSpacing.lg,
          AppSpacing.lg,
          AppSpacing.lg,
          bottomPad,
        ),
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
        padding: EdgeInsets.fromLTRB(
          AppSpacing.lg,
          AppSpacing.lg,
          AppSpacing.lg,
          bottomPad,
        ),
        children: const <Widget>[
          AppEmptyState(
            icon: LucideIcons.landmark,
            title: 'Profil Desa Belum Tersedia',
            message: 'Data profil resmi Desa Tanjung Baru belum dipublikasikan.',
          ),
        ],
      );
    }

    final List<({IconData icon, String label, String value})> facts =
        <({IconData icon, String label, String value})>[
      if (p.namaKepalaDesa != null && p.namaKepalaDesa!.trim().isNotEmpty)
        (
          icon: LucideIcons.badgeCheck,
          label: 'Kepala Desa',
          value: cleanDisplayText(p.namaKepalaDesa),
        ),
      if (p.jamPelayanan != null && p.jamPelayanan!.trim().isNotEmpty)
        (
          icon: LucideIcons.clock,
          label: 'Jam Pelayanan',
          value: cleanDisplayText(p.jamPelayanan),
        ),
      if (p.telepon != null && p.telepon!.trim().isNotEmpty)
        (
          icon: LucideIcons.phone,
          label: 'Telepon',
          value: cleanDisplayText(p.telepon),
        ),
      if (p.email != null && p.email!.trim().isNotEmpty)
        (
          icon: LucideIcons.mail,
          label: 'Email Resmi',
          value: cleanDisplayText(p.email),
        ),
      if (p.luasWilayah != null && p.luasWilayah!.trim().isNotEmpty)
        (
          icon: LucideIcons.map,
          label: 'Luas Wilayah',
          value: cleanDisplayText(p.luasWilayah),
        ),
      if (p.alamatKantor != null && p.alamatKantor!.trim().isNotEmpty)
        (
          icon: LucideIcons.mapPin,
          label: 'Alamat Kantor',
          value: cleanDisplayText(p.alamatKantor),
        ),
    ];

    final List<String> misiItems =
        p.misi != null ? _parseMisiItems(p.misi!) : <String>[];

    final List<MapEntry<String, String>> batasEntries =
        p.batasWilayah.entries.toList();

    return ListView(
      padding: EdgeInsets.fromLTRB(
        AppSpacing.lg,
        AppSpacing.lg,
        AppSpacing.lg,
        bottomPad,
      ),
      children: <Widget>[
        // Kartu Header Instansi Gelap #263D2D + Kontur Vektor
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
            child: CustomPaint(
              painter: const ContourPatternPainter(),
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.center,
                  children: <Widget>[
                    const SidMonogram(size: 54),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            'PEMERINTAH DESA',
                            style: AppTypography.caption.copyWith(
                              color: const Color(0xFFE5C98F),
                              fontSize: 10.5,
                              fontWeight: FontWeight.w700,
                              letterSpacing: 1.1,
                            ),
                          ),
                          const SizedBox(height: 3),
                          Text(
                            cleanDisplayText(p.namaDesa),
                            style: AppTypography.pageTitle.copyWith(
                              color: AppColors.surface,
                              fontSize: 20,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            'Kec. ${p.kecamatan} • Kab. ${p.kabupaten}${p.kodePos != null && p.kodePos!.trim().isNotEmpty ? ' • ${p.kodePos!.trim()}' : ''}',
                            style: AppTypography.caption.copyWith(
                              color: AppColors.textOnPrimary
                                  .withValues(alpha: 0.82),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),

        // Kartu Informasi Kantor & Kontak Terstruktur
        if (facts.isNotEmpty) ...<Widget>[
          const SizedBox(height: AppSpacing.md),
          FadeSlideIn(
            delayFraction: 0.08,
            child: AppCard(
              padding: const EdgeInsets.symmetric(
                horizontal: AppSpacing.lg,
                vertical: AppSpacing.md,
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  const _SectionHeading(
                    icon: LucideIcons.building2,
                    title: 'Informasi Kantor & Layanan',
                  ),
                  const SizedBox(height: AppSpacing.md),
                  for (int i = 0; i < facts.length; i++) ...<Widget>[
                    _ProfilFactTile(
                      icon: facts[i].icon,
                      label: facts[i].label,
                      value: facts[i].value,
                    ),
                    if (i < facts.length - 1)
                      const Divider(
                        height: 20,
                        color: AppColors.mutedSurface,
                      ),
                  ],
                ],
              ),
            ),
          ),
        ],

        // Visi Desa — Editorial Quote Card beraksen #AE8546 di sisi kiri
        if (p.visi != null && cleanDisplayText(p.visi).isNotEmpty) ...<Widget>[
          const SizedBox(height: AppSpacing.md),
          FadeSlideIn(
            delayFraction: 0.14,
            child: AppCard(
              accentBarColor: AppColors.accent,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  const _SectionHeading(
                    icon: LucideIcons.shieldCheck,
                    title: 'Visi Desa',
                  ),
                  const SizedBox(height: AppSpacing.sm),
                  Text(
                    '“${cleanDisplayText(p.visi)}”',
                    style: AppTypography.body.copyWith(
                      fontSize: 15,
                      fontWeight: FontWeight.w500,
                      height: 1.55,
                      color: AppColors.textPrimary,
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],

        // Misi Desa — Daftar Bernomor 01, 02, 03
        if (misiItems.isNotEmpty) ...<Widget>[
          const SizedBox(height: AppSpacing.md),
          FadeSlideIn(
            delayFraction: 0.18,
            child: AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  const _SectionHeading(
                    icon: LucideIcons.clipboardCheck,
                    title: 'Misi Desa',
                  ),
                  const SizedBox(height: AppSpacing.md),
                  for (int i = 0; i < misiItems.length; i++) ...<Widget>[
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Container(
                          width: 28,
                          height: 28,
                          decoration: BoxDecoration(
                            color: AppColors.primary,
                            borderRadius: BorderRadius.circular(14),
                          ),
                          alignment: Alignment.center,
                          child: Text(
                            (i + 1).toString().padLeft(2, '0'),
                            style: AppTypography.tabular(
                              const TextStyle(
                                fontFamily: AppTypography.fontFamily,
                                fontSize: 11,
                                fontWeight: FontWeight.w700,
                                color: AppColors.surface,
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Padding(
                            padding: const EdgeInsets.only(top: 3),
                            child: Text(
                              misiItems[i],
                              style: AppTypography.body.copyWith(height: 1.5),
                            ),
                          ),
                        ),
                      ],
                    ),
                    if (i < misiItems.length - 1)
                      const SizedBox(height: AppSpacing.md),
                  ],
                ],
              ),
            ),
          ),
        ],

        // Sejarah & Gambaran Umum
        if (p.sejarah != null &&
            cleanDisplayText(p.sejarah).isNotEmpty) ...<Widget>[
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
                Text(
                  cleanDisplayText(p.sejarah),
                  style: AppTypography.body.copyWith(height: 1.6),
                ),
              ],
            ),
          ),
        ],

        // Batas Wilayah Desa — Grid Kompas 2x2
        if (batasEntries.isNotEmpty) ...<Widget>[
          const SizedBox(height: AppSpacing.md),
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const _SectionHeading(
                  icon: LucideIcons.compass,
                  title: 'Batas Wilayah Desa',
                ),
                const SizedBox(height: AppSpacing.md),
                for (int i = 0; i < batasEntries.length; i += 2) ...<Widget>[
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Expanded(
                        child: _CompassTile(
                          direction: _capitalize(batasEntries[i].key),
                          value: cleanDisplayText(batasEntries[i].value),
                        ),
                      ),
                      const SizedBox(width: AppSpacing.sm),
                      if (i + 1 < batasEntries.length)
                        Expanded(
                          child: _CompassTile(
                            direction: _capitalize(batasEntries[i + 1].key),
                            value: cleanDisplayText(batasEntries[i + 1].value),
                          ),
                        )
                      else
                        const Expanded(child: SizedBox.shrink()),
                    ],
                  ),
                  if (i + 2 < batasEntries.length)
                    const SizedBox(height: AppSpacing.sm),
                ],
              ],
            ),
          ),
        ],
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
        Expanded(
          child: Text(title, style: AppTypography.sectionTitle),
        ),
      ],
    );
  }
}

class _ProfilFactTile extends StatelessWidget {
  const _ProfilFactTile({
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
        Container(
          width: 36,
          height: 36,
          decoration: BoxDecoration(
            color: AppColors.mutedSurface,
            borderRadius: BorderRadius.circular(10),
          ),
          child: Icon(icon, size: 17, color: AppColors.primary),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Text(label, style: AppTypography.caption),
              const SizedBox(height: 2),
              Text(
                value,
                style: AppTypography.body.copyWith(
                  fontWeight: FontWeight.w500,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

class _CompassTile extends StatelessWidget {
  const _CompassTile({
    required this.direction,
    required this.value,
  });

  final String direction;
  final String value;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppColors.background,
        borderRadius: AppRadii.mdRadius,
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(
            children: <Widget>[
              Container(
                width: 6,
                height: 6,
                decoration: const BoxDecoration(
                  color: AppColors.accent,
                  shape: BoxShape.circle,
                ),
              ),
              const SizedBox(width: 6),
              Expanded(
                child: Text(
                  direction.toUpperCase(),
                  style: AppTypography.caption.copyWith(
                    fontSize: 10.5,
                    fontWeight: FontWeight.w700,
                    letterSpacing: 0.6,
                    color: AppColors.secondary,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
          const SizedBox(height: 6),
          Text(
            value,
            style: AppTypography.label.copyWith(fontSize: 13),
          ),
        ],
      ),
    );
  }
}

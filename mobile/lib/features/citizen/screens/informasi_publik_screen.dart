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

/// Halaman Daftar Informasi Publik Desa (Berita, Pengumuman, Kegiatan — UC-04).
class InformasiPublikListScreen extends StatefulWidget {
  const InformasiPublikListScreen({super.key, this.initialCategory = ''});

  final String initialCategory;

  @override
  State<InformasiPublikListScreen> createState() =>
      _InformasiPublikListScreenState();
}

class _InformasiPublikListScreenState extends State<InformasiPublikListScreen> {
  final TextEditingController _searchController = TextEditingController();
  late String _selectedCategory;
  List<InformasiPublikModel> _items = <InformasiPublikModel>[];
  bool _isLoading = true;
  String? _error;
  bool _isConnectionError = false;

  static const List<(String, String)> _categories = <(String, String)>[
    ('', 'Semua'),
    ('berita', 'Berita'),
    ('pengumuman', 'Pengumuman'),
    ('kegiatan', 'Kegiatan'),
  ];

  @override
  void initState() {
    super.initState();
    _selectedCategory = widget.initialCategory;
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
      final List<InformasiPublikModel> data =
          await context.read<VillageApiService>().fetchInformasiPublik(
                kategori: _selectedCategory,
                search: _searchController.text,
                perPage: 25,
              );
      if (!mounted) return;
      setState(() {
        _items = data;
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
        _error = 'Gagal memuat informasi publik desa.';
      });
    }
  }

  void _openDetail(InformasiPublikModel item) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => InformasiPublikDetailScreen(
          slug: item.slug,
          previewItem: item,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Informasi Publik Desa'),
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.of(context).pop(),
          icon: const Icon(LucideIcons.arrowLeft, size: 20),
        ),
      ),
      body: SafeArea(
        top: false,
        bottom: true,
        child: Column(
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
                TextField(
                  controller: _searchController,
                  textInputAction: TextInputAction.search,
                  onSubmitted: (_) => _load(),
                  decoration: InputDecoration(
                    hintText: 'Cari berita, pengumuman, atau kegiatan...',
                    prefixIcon: const Icon(
                      LucideIcons.search,
                      size: 18,
                      color: AppColors.textSecondary,
                    ),
                    suffixIcon: _searchController.text.isNotEmpty
                        ? IconButton(
                            tooltip: 'Bersihkan pencarian',
                            onPressed: () {
                              _searchController.clear();
                              _load();
                            },
                            icon: const Icon(
                              LucideIcons.x,
                              size: 18,
                              color: AppColors.textSecondary,
                            ),
                          )
                        : null,
                  ),
                  onChanged: (_) => setState(() {}),
                ),
                const SizedBox(height: AppSpacing.md),
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: _categories.map((cat) {
                      final bool active = _selectedCategory == cat.$1;
                      return Padding(
                        padding: const EdgeInsets.only(right: AppSpacing.sm),
                        child: ChoiceChip(
                          label: Text(cat.$2),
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
                            setState(() => _selectedCategory = cat.$1);
                            _load();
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
              onRefresh: _load,
              child: _buildList(),
            ),
          ),
        ],
        ),
      ),
    );
  }

  Widget _buildList() {
    if (_isLoading) {
      return ListView.separated(
        padding: const EdgeInsets.all(AppSpacing.lg),
        itemCount: 3,
        separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
        itemBuilder: (_, _) => const AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              AppLoadingSkeleton(height: 120),
              SizedBox(height: AppSpacing.md),
              AppLoadingSkeleton(width: 100, height: 18),
              SizedBox(height: AppSpacing.sm),
              AppLoadingSkeleton(height: 16),
              SizedBox(height: AppSpacing.xs),
              AppLoadingSkeleton(width: 220, height: 14),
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
            title: 'Informasi Publik Gagal Dimuat',
            message: _error!,
            onRetry: _load,
            onOpenServerSettings: _isConnectionError
                ? () => ServerSettingsSheet.show(context)
                : null,
          ),
        ],
      );
    }

    if (_items.isEmpty) {
      return ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: <Widget>[
          AppEmptyState(
            icon: LucideIcons.newspaper,
            title: 'Belum Ada Informasi Publik',
            message:
                'Belum terdapat berita, pengumuman, atau kegiatan yang cocok dengan filter Anda.',
            actionLabel: _selectedCategory.isNotEmpty ||
                    _searchController.text.isNotEmpty
                ? 'Reset Filter'
                : null,
            onAction: _selectedCategory.isNotEmpty ||
                    _searchController.text.isNotEmpty
                ? () {
                    setState(() {
                      _selectedCategory = '';
                      _searchController.clear();
                    });
                    _load();
                  }
                : null,
          ),
        ],
      );
    }

    return ListView.separated(
      padding: EdgeInsets.fromLTRB(
        AppSpacing.lg,
        AppSpacing.lg,
        AppSpacing.lg,
        MediaQuery.paddingOf(context).bottom + 24,
      ),
      itemCount: _items.length,
      separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
      itemBuilder: (_, index) {
        final InformasiPublikModel item = _items[index];
        return InformasiPublikCard(
          item: item,
          onTap: () => _openDetail(item),
        );
      },
    );
  }
}

class InformasiPublikCard extends StatelessWidget {
  const InformasiPublikCard({
    super.key,
    required this.item,
    required this.onTap,
    this.compact = false,
  });

  final InformasiPublikModel item;
  final VoidCallback onTap;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: EdgeInsets.zero,
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          if (!compact &&
              item.gambarUrl != null &&
              item.gambarUrl!.isNotEmpty)
            AuthNetworkImage(
              url: item.gambarUrl!,
              requiresAuth: false,
              height: 156,
              borderRadius: const BorderRadius.vertical(
                top: Radius.circular(AppRadii.md - 1),
              ),
              enableFullscreenPreview: false,
            ),
          Padding(
            padding: const EdgeInsets.all(AppSpacing.lg),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: <Widget>[
                    Flexible(
                      child: AppStatusBadge(
                        status: item.kategori,
                        customLabel: item.kategoriLabel,
                        customTone: switch (item.kategori.toLowerCase()) {
                          'pengumuman' => AppBadgeTone.warning,
                          'kegiatan' => AppBadgeTone.info,
                          _ => AppBadgeTone.success,
                        },
                        customIcon: switch (item.kategori.toLowerCase()) {
                          'pengumuman' => LucideIcons.megaphone,
                          'kegiatan' => LucideIcons.calendar,
                          _ => LucideIcons.newspaper,
                        },
                      ),
                    ),
                    const SizedBox(width: AppSpacing.sm),
                    Text(
                      AppFormatters.shortDate(
                        item.publishedAt ?? item.createdAt,
                      ),
                      style: AppTypography.tabular(AppTypography.caption),
                    ),
                  ],
                ),
                const SizedBox(height: AppSpacing.sm),
                Text(
                  cleanDisplayText(item.judul),
                  style: AppTypography.cardTitle,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                if (item.ringkasan != null &&
                    cleanDisplayText(item.ringkasan).isNotEmpty) ...<Widget>[
                  const SizedBox(height: AppSpacing.xs),
                  Text(
                    cleanDisplayText(item.ringkasan),
                    style: AppTypography.bodySecondary.copyWith(fontSize: 13),
                    maxLines: compact ? 2 : 3,
                    overflow: TextOverflow.ellipsis,
                  ),
                ],
                if (item.tanggalKegiatan != null &&
                    item.tanggalKegiatan!.isNotEmpty) ...<Widget>[
                  const SizedBox(height: AppSpacing.sm),
                  Row(
                    children: <Widget>[
                      const Icon(
                        LucideIcons.calendar,
                        size: 14,
                        color: AppColors.secondary,
                      ),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          'Jadwal: ${AppFormatters.longDate(item.tanggalKegiatan)}',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: AppTypography.tabular(
                            AppTypography.caption.copyWith(
                              color: AppColors.secondary,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Halaman Detail Artikel Informasi Publik (UC-04).
class InformasiPublikDetailScreen extends StatefulWidget {
  const InformasiPublikDetailScreen({
    super.key,
    required this.slug,
    this.previewItem,
  });

  final String slug;
  final InformasiPublikModel? previewItem;

  @override
  State<InformasiPublikDetailScreen> createState() =>
      _InformasiPublikDetailScreenState();
}

class _InformasiPublikDetailScreenState
    extends State<InformasiPublikDetailScreen> {
  InformasiPublikModel? _detail;
  bool _isLoading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _detail = widget.previewItem;
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _isLoading = _detail == null;
      _error = null;
    });

    try {
      final InformasiPublikModel fresh = await context
          .read<VillageApiService>()
          .fetchInformasiPublikDetail(widget.slug);
      if (!mounted) return;
      setState(() {
        _detail = fresh;
        _isLoading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        if (_detail == null) _error = e.message;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        if (_detail == null) _error = 'Gagal memuat detail informasi publik.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final InformasiPublikModel? item = _detail;

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Detail Informasi'),
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.of(context).pop(),
          icon: const Icon(LucideIcons.arrowLeft, size: 20),
        ),
      ),
      body: _isLoading
          ? ListView(
              padding: const EdgeInsets.all(AppSpacing.lg),
              children: const <Widget>[
                AppLoadingSkeleton(height: 190),
                SizedBox(height: AppSpacing.lg),
                AppLoadingSkeleton(height: 24),
                SizedBox(height: AppSpacing.sm),
                AppLoadingSkeleton(width: 180, height: 14),
                SizedBox(height: AppSpacing.lg),
                AppLoadingSkeleton(height: 120),
              ],
            )
          : _error != null || item == null
              ? ListView(
                  padding: const EdgeInsets.all(AppSpacing.lg),
                  children: <Widget>[
                    AppErrorState(
                      message: _error ?? 'Artikel tidak ditemukan.',
                      onRetry: _load,
                    ),
                  ],
                )
              : SafeArea(
                  top: false,
                  bottom: true,
                  child: ListView(
                    padding: EdgeInsets.fromLTRB(
                      AppSpacing.lg,
                      AppSpacing.lg,
                      AppSpacing.lg,
                      MediaQuery.paddingOf(context).bottom + 24,
                    ),
                    children: <Widget>[
                      if (item.gambarUrl != null &&
                          item.gambarUrl!.isNotEmpty) ...<Widget>[
                        AuthNetworkImage(
                          url: item.gambarUrl!,
                          requiresAuth: false,
                          height: 210,
                          borderRadius: AppRadii.mdRadius,
                          previewTitle: cleanDisplayText(item.judul),
                        ),
                        const SizedBox(height: AppSpacing.lg),
                      ],
                      AppCard(
                        padding: const EdgeInsets.all(AppSpacing.xl),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: <Widget>[
                            Wrap(
                              spacing: AppSpacing.sm,
                              runSpacing: AppSpacing.xs,
                              crossAxisAlignment: WrapCrossAlignment.center,
                              children: <Widget>[
                                AppStatusBadge(
                                  status: item.kategori,
                                  customLabel: item.kategoriLabel,
                                  customTone: switch (item.kategori.toLowerCase()) {
                                    'pengumuman' => AppBadgeTone.warning,
                                    'kegiatan' => AppBadgeTone.info,
                                    _ => AppBadgeTone.success,
                                  },
                                ),
                                Text(
                                  AppFormatters.longDate(
                                    item.publishedAt ?? item.createdAt,
                                  ),
                                  style: AppTypography.tabular(
                                    AppTypography.caption,
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: AppSpacing.md),
                            Text(
                              cleanDisplayText(item.judul),
                              style: AppTypography.pageTitle,
                            ),
                            if (item.penulisNama != null &&
                                cleanDisplayText(item.penulisNama)
                                    .isNotEmpty) ...<Widget>[
                              const SizedBox(height: AppSpacing.xs),
                              Text(
                                'Dipublikasikan oleh ${cleanDisplayText(item.penulisNama)}',
                                style: AppTypography.caption,
                              ),
                            ],
                            if (item.tanggalKegiatan != null &&
                                item.tanggalKegiatan!.isNotEmpty) ...<Widget>[
                              const SizedBox(height: AppSpacing.md),
                              Container(
                                padding: const EdgeInsets.all(AppSpacing.md),
                                decoration: BoxDecoration(
                                  color: AppColors.infoBg,
                                  borderRadius: AppRadii.smRadius,
                                  border: Border.all(
                                    color: AppColors.infoText
                                        .withValues(alpha: 0.2),
                                  ),
                                ),
                                child: Row(
                                  children: <Widget>[
                                    const Icon(
                                      LucideIcons.calendar,
                                      size: 16,
                                      color: AppColors.infoText,
                                    ),
                                    const SizedBox(width: AppSpacing.sm),
                                    Expanded(
                                      child: Text(
                                        'Tanggal Kegiatan: ${AppFormatters.longDate(item.tanggalKegiatan)}',
                                        style: AppTypography.tabular(
                                          AppTypography.label.copyWith(
                                            color: AppColors.infoText,
                                          ),
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ],
                            const SizedBox(height: AppSpacing.lg),
                            const Divider(),
                            const SizedBox(height: AppSpacing.lg),
                            Text(
                              cleanDisplayText(item.konten).isNotEmpty
                                  ? cleanDisplayText(item.konten)
                                  : cleanDisplayText(item.ringkasan ?? '-'),
                              style: AppTypography.body.copyWith(height: 1.65),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
    );
  }
}

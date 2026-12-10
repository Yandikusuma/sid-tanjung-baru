import 'dart:typed_data';

import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../network/api_client.dart';
import '../theme/app_colors.dart';
import '../theme/app_theme.dart';
import 'app_states.dart';

/// Menampilkan gambar privat (dengan Sanctum Bearer token) maupun gambar publik
/// secara aman terhadap `baseUrl` lokal aktif, lengkap dengan skeleton hangat
/// `#EFECE3`, fallback error yang dapat dicoba ulang, serta pratinjau layar penuh.
class AuthNetworkImage extends StatefulWidget {
  const AuthNetworkImage({
    super.key,
    required this.url,
    this.requiresAuth = true,
    this.width,
    this.height = 180,
    this.fit = BoxFit.cover,
    this.borderRadius = AppRadii.smRadius,
    this.enableFullscreenPreview = true,
    this.previewTitle,
  });

  final String url;
  final bool requiresAuth;
  final double? width;
  final double? height;
  final BoxFit fit;
  final BorderRadius borderRadius;
  final bool enableFullscreenPreview;
  final String? previewTitle;

  static final Map<String, Uint8List> _memoryCache = <String, Uint8List>{};
  static const int _maxCacheEntries = 40;

  static void clearCache() => _memoryCache.clear();

  @override
  State<AuthNetworkImage> createState() => _AuthNetworkImageState();
}

class _AuthNetworkImageState extends State<AuthNetworkImage> {
  Uint8List? _bytes;
  bool _isLoading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void didUpdateWidget(covariant AuthNetworkImage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.url != widget.url ||
        oldWidget.requiresAuth != widget.requiresAuth) {
      _load();
    }
  }

  Future<void> _load({bool bypassCache = false}) async {
    final ApiClient apiClient = context.read<ApiClient>();
    final String resolved = apiClient.serverConfig.resolveMediaUrl(widget.url);
    final String cacheKey = '${widget.requiresAuth ? 'auth' : 'pub'}::$resolved';

    if (!bypassCache && AuthNetworkImage._memoryCache.containsKey(cacheKey)) {
      if (!mounted) return;
      setState(() {
        _bytes = AuthNetworkImage._memoryCache[cacheKey];
        _isLoading = false;
        _error = null;
      });
      return;
    }

    if (mounted) {
      setState(() {
        _isLoading = true;
        _error = null;
      });
    }

    try {
      final Uint8List data = await apiClient.getBytes(
        widget.url,
        requiresAuth: widget.requiresAuth,
      );
      if (AuthNetworkImage._memoryCache.length >=
          AuthNetworkImage._maxCacheEntries) {
        AuthNetworkImage._memoryCache
            .remove(AuthNetworkImage._memoryCache.keys.first);
      }
      AuthNetworkImage._memoryCache[cacheKey] = data;

      if (!mounted) return;
      setState(() {
        _bytes = data;
        _isLoading = false;
        _error = null;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _bytes = null;
        _isLoading = false;
        _error = 'Gambar tidak dapat dimuat.';
      });
    }
  }

  void _openFullscreen() {
    if (!widget.enableFullscreenPreview || _bytes == null) return;
    showDialog<void>(
      context: context,
      barrierColor: const Color(0xE6161B17),
      builder: (ctx) => Dialog.fullscreen(
        backgroundColor: const Color(0xFF161B17),
        child: SafeArea(
          child: Column(
            children: <Widget>[
              Padding(
                padding: const EdgeInsets.symmetric(
                  horizontal: AppSpacing.md,
                  vertical: AppSpacing.sm,
                ),
                child: Row(
                  children: <Widget>[
                    Expanded(
                      child: Text(
                        widget.previewTitle ?? 'Pratinjau Foto',
                        style: AppTypography.cardTitle.copyWith(
                          color: AppColors.surface,
                        ),
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    IconButton(
                      tooltip: 'Tutup',
                      onPressed: () => Navigator.of(ctx).pop(),
                      icon: const Icon(
                        LucideIcons.x,
                        size: 22,
                        color: AppColors.surface,
                      ),
                    ),
                  ],
                ),
              ),
              Expanded(
                child: InteractiveViewer(
                  minScale: 0.8,
                  maxScale: 4.0,
                  child: Center(
                    child: Image.memory(
                      _bytes!,
                      fit: BoxFit.contain,
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    if (_isLoading) {
      return AppLoadingSkeleton(
        width: widget.width ?? double.infinity,
        height: widget.height ?? 180,
        borderRadius: widget.borderRadius,
      );
    }

    if (_error != null || _bytes == null) {
      return InkWell(
        onTap: () => _load(bypassCache: true),
        borderRadius: widget.borderRadius,
        child: Container(
          width: widget.width ?? double.infinity,
          height: widget.height ?? 140,
          decoration: BoxDecoration(
            color: AppColors.mutedSurface,
            borderRadius: widget.borderRadius,
            border: Border.all(color: AppColors.border, width: 1),
          ),
          alignment: Alignment.center,
          padding: const EdgeInsets.all(AppSpacing.md),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              const Icon(
                LucideIcons.image,
                size: 24,
                color: AppColors.earthFiber,
              ),
              const SizedBox(height: AppSpacing.xs),
              Text(
                'Gagal memuat foto. Ketuk untuk mencoba lagi.',
                textAlign: TextAlign.center,
                style: AppTypography.caption,
              ),
            ],
          ),
        ),
      );
    }

    final Widget imageWidget = ClipRRect(
      borderRadius: widget.borderRadius,
      child: Stack(
        children: <Widget>[
          Image.memory(
            _bytes!,
            width: widget.width ?? double.infinity,
            height: widget.height,
            fit: widget.fit,
            errorBuilder: (_, _, _) => Container(
              width: widget.width ?? double.infinity,
              height: widget.height ?? 140,
              color: AppColors.mutedSurface,
              alignment: Alignment.center,
              child: const Icon(
                LucideIcons.image,
                size: 24,
                color: AppColors.earthFiber,
              ),
            ),
          ),
          if (widget.enableFullscreenPreview)
            Positioned(
              right: 8,
              bottom: 8,
              child: Container(
                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                decoration: BoxDecoration(
                  color: AppColors.primary.withValues(alpha: 0.85),
                  borderRadius: AppRadii.smRadius,
                ),
                child: const Row(
                  mainAxisSize: MainAxisSize.min,
                  children: <Widget>[
                    Icon(
                      LucideIcons.zoomIn,
                      size: 13,
                      color: AppColors.surface,
                    ),
                    SizedBox(width: 4),
                    Text(
                      'Perbesar',
                      style: TextStyle(
                        fontFamily: AppTypography.fontFamily,
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: AppColors.surface,
                      ),
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );

    if (!widget.enableFullscreenPreview) {
      return imageWidget;
    }

    return GestureDetector(
      onTap: _openFullscreen,
      child: imageWidget,
    );
  }
}

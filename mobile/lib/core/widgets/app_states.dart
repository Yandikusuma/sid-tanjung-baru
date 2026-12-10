import 'package:material_ui/material_ui.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';
import 'app_button.dart';
import 'app_card.dart';

/// Skeleton placeholder hangat `#EFECE3` dengan pulse lembut untuk Loading State.
class AppLoadingSkeleton extends StatefulWidget {
  const AppLoadingSkeleton({
    super.key,
    this.width = double.infinity,
    this.height = 16,
    this.borderRadius = AppRadii.smRadius,
  });

  final double width;
  final double height;
  final BorderRadius borderRadius;

  @override
  State<AppLoadingSkeleton> createState() => _AppLoadingSkeletonState();
}

class _AppLoadingSkeletonState extends State<AppLoadingSkeleton>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1100),
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _controller,
      builder: (context, _) {
        final double alpha = 0.65 + (_controller.value * 0.35);
        return Container(
          width: widget.width,
          height: widget.height,
          decoration: BoxDecoration(
            color: AppColors.mutedSurface.withValues(alpha: alpha),
            borderRadius: widget.borderRadius,
          ),
        );
      },
    );
  }
}

/// Empty state bersih dengan ikon Lucide `#938572`, judul ringkas,
/// penjelasan satu kalimat, dan tombol aksi opsional.
class AppEmptyState extends StatelessWidget {
  const AppEmptyState({
    super.key,
    required this.title,
    required this.message,
    this.icon = LucideIcons.inbox,
    this.actionLabel,
    this.onAction,
  });

  final String title;
  final String message;
  final IconData icon;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.xl,
        vertical: AppSpacing.xxl,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          Container(
            width: 52,
            height: 52,
            decoration: const BoxDecoration(
              color: AppColors.mutedSurface,
              borderRadius: AppRadii.mdRadius,
            ),
            child: Icon(icon, size: 24, color: AppColors.earthFiber),
          ),
          const SizedBox(height: AppSpacing.lg),
          Text(
            title,
            textAlign: TextAlign.center,
            style: AppTypography.cardTitle,
          ),
          const SizedBox(height: AppSpacing.xs),
          Text(
            message,
            textAlign: TextAlign.center,
            style: AppTypography.bodySecondary,
          ),
          if (actionLabel != null && onAction != null) ...<Widget>[
            const SizedBox(height: AppSpacing.lg),
            AppButton(
              label: actionLabel!,
              onPressed: onAction,
              variant: AppButtonVariant.outline,
              fullWidth: false,
            ),
          ],
        ],
      ),
    );
  }
}

/// Error state ramah pengguna berbahasa Indonesia dengan aksi Coba Lagi
/// serta pintasan opsional ke Pengaturan Server Lokal.
class AppErrorState extends StatelessWidget {
  const AppErrorState({
    super.key,
    required this.message,
    this.title = 'Terjadi Kendala',
    this.onRetry,
    this.onOpenServerSettings,
  });

  final String title;
  final String message;
  final VoidCallback? onRetry;
  final VoidCallback? onOpenServerSettings;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(AppSpacing.lg),
      decoration: BoxDecoration(
        color: AppColors.dangerBg,
        borderRadius: AppRadii.mdRadius,
        border: Border.all(
          color: AppColors.dangerText.withValues(alpha: 0.25),
          width: 1,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              const Padding(
                padding: EdgeInsets.only(top: 2),
                child: Icon(
                  LucideIcons.circleAlert,
                  size: 18,
                  color: AppColors.dangerText,
                ),
              ),
              const SizedBox(width: AppSpacing.sm),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Text(
                      title,
                      style: AppTypography.label.copyWith(
                        color: AppColors.dangerText,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      message,
                      style: AppTypography.body.copyWith(
                        fontSize: 13,
                        color: AppColors.dangerText,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          if (onRetry != null || onOpenServerSettings != null) ...<Widget>[
            const SizedBox(height: AppSpacing.md),
            Wrap(
              spacing: AppSpacing.sm,
              runSpacing: AppSpacing.sm,
              children: <Widget>[
                if (onRetry != null)
                  AppButton(
                    label: 'Coba Lagi',
                    icon: LucideIcons.refreshCw,
                    variant: AppButtonVariant.outline,
                    fullWidth: false,
                    onPressed: onRetry,
                  ),
                if (onOpenServerSettings != null)
                  AppButton(
                    label: 'Pengaturan Server',
                    icon: LucideIcons.server,
                    variant: AppButtonVariant.outline,
                    fullWidth: false,
                    onPressed: onOpenServerSettings,
                  ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

/// Helper notifikasi singkat (Snackbar/Toast) Success, Error, dan Info.
abstract final class AppToast {
  static void showSuccess(BuildContext context, String message) {
    _show(
      context,
      message: message,
      backgroundColor: AppColors.successBg,
      foregroundColor: AppColors.successText,
      icon: LucideIcons.circleCheck,
    );
  }

  static void showError(BuildContext context, String message) {
    _show(
      context,
      message: message,
      backgroundColor: AppColors.dangerBg,
      foregroundColor: AppColors.dangerText,
      icon: LucideIcons.circleAlert,
    );
  }

  static void showInfo(BuildContext context, String message) {
    _show(
      context,
      message: message,
      backgroundColor: AppColors.infoBg,
      foregroundColor: AppColors.infoText,
      icon: LucideIcons.info,
    );
  }

  static void _show(
    BuildContext context, {
    required String message,
    required Color backgroundColor,
    required Color foregroundColor,
    required IconData icon,
  }) {
    final ScaffoldMessengerState? messenger =
        ScaffoldMessenger.maybeOf(context);
    if (messenger == null) return;

    messenger.hideCurrentSnackBar();
    messenger.showSnackBar(
      SnackBar(
        backgroundColor: backgroundColor,
        duration: const Duration(seconds: 4),
        shape: RoundedRectangleBorder(
          borderRadius: AppRadii.smRadius,
          side: BorderSide(
            color: foregroundColor.withValues(alpha: 0.25),
            width: 1,
          ),
        ),
        content: Row(
          children: <Widget>[
            Icon(icon, size: 18, color: foregroundColor),
            const SizedBox(width: AppSpacing.sm),
            Expanded(
              child: Text(
                message,
                style: AppTypography.body.copyWith(
                  fontSize: 13,
                  fontWeight: FontWeight.w500,
                  color: foregroundColor,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

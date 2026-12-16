import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';

enum AppButtonVariant {
  primary,
  secondary,
  outline,
  danger,
}

/// Tombol standar SID Tanjung Baru dengan tinggi sentuh minimal 48dp,
/// dukungan state loading, dan varian sesuai Design System.
class AppButton extends StatelessWidget {
  const AppButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.variant = AppButtonVariant.primary,
    this.icon,
    this.isLoading = false,
    this.fullWidth = true,
    this.height = 48,
    this.borderRadius = AppRadii.mdRadius,
  });

  final String label;
  final VoidCallback? onPressed;
  final AppButtonVariant variant;
  final IconData? icon;
  final bool isLoading;
  final bool fullWidth;
  final double height;
  final BorderRadius borderRadius;

  @override
  Widget build(BuildContext context) {
    final bool effectiveEnabled = onPressed != null && !isLoading;

    final (Color bg, Color pressedBg, Color fg, BorderSide? border) =
        switch (variant) {
      AppButtonVariant.primary => (
          AppColors.primary,
          AppColors.primaryPressed,
          AppColors.textOnPrimary,
          null,
        ),
      AppButtonVariant.secondary => (
          AppColors.secondary,
          AppColors.primary,
          AppColors.surface,
          null,
        ),
      AppButtonVariant.outline => (
          AppColors.surface,
          AppColors.mutedSurface,
          AppColors.textPrimary,
          const BorderSide(color: AppColors.border, width: 1),
        ),
      AppButtonVariant.danger => (
          AppColors.dangerText,
          const Color(0xFF7E2421),
          AppColors.surface,
          null,
        ),
    };

    final ButtonStyle style = ButtonStyle(
      minimumSize: WidgetStatePropertyAll<Size>(
        Size(fullWidth ? double.infinity : 0, height),
      ),
      padding: const WidgetStatePropertyAll<EdgeInsetsGeometry>(
        EdgeInsets.symmetric(horizontal: 18, vertical: 12),
      ),
      elevation: const WidgetStatePropertyAll<double>(0),
      shadowColor: const WidgetStatePropertyAll<Color>(Colors.transparent),
      animationDuration: AppDurations.fast,
      backgroundColor: WidgetStateProperty.resolveWith((states) {
        if (states.contains(WidgetState.disabled)) {
          return bg.withValues(alpha: 0.45);
        }
        if (states.contains(WidgetState.pressed)) {
          return pressedBg;
        }
        return bg;
      }),
      foregroundColor: WidgetStateProperty.resolveWith((states) {
        if (states.contains(WidgetState.disabled)) {
          return fg.withValues(alpha: 0.8);
        }
        return fg;
      }),
      shape: WidgetStatePropertyAll<OutlinedBorder>(
        RoundedRectangleBorder(
          borderRadius: borderRadius,
          side: border ?? BorderSide.none,
        ),
      ),
      textStyle: WidgetStatePropertyAll<TextStyle>(
        AppTypography.label.copyWith(fontSize: 14),
      ),
    );

    final Widget child = isLoading
        ? SizedBox(
            height: 20,
            width: 20,
            child: CircularProgressIndicator(
              strokeWidth: 2.2,
              valueColor: AlwaysStoppedAnimation<Color>(fg),
            ),
          )
        : Row(
            mainAxisSize: fullWidth ? MainAxisSize.max : MainAxisSize.min,
            mainAxisAlignment: MainAxisAlignment.center,
            children: <Widget>[
              if (icon != null) ...<Widget>[
                Icon(icon, size: 18, color: fg),
                const SizedBox(width: AppSpacing.sm),
              ],
              Flexible(
                child: Text(
                  label,
                  overflow: TextOverflow.ellipsis,
                  maxLines: 1,
                ),
              ),
            ],
          );

    return ElevatedButton(
      onPressed: effectiveEnabled ? onPressed : null,
      style: style,
      child: child,
    );
  }
}

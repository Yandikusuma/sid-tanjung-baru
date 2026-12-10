import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';

/// Kartu datar khas Premium Natural (`#FFFDF7`, border 1px `#DED9CB`, radius 12dp).
class AppCard extends StatelessWidget {
  const AppCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(AppSpacing.lg),
    this.backgroundColor = AppColors.surface,
    this.borderColor = AppColors.border,
    this.borderRadius = AppRadii.mdRadius,
    this.onTap,
  });

  final Widget child;
  final EdgeInsetsGeometry padding;
  final Color backgroundColor;
  final Color borderColor;
  final BorderRadius borderRadius;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final Widget content = Padding(padding: padding, child: child);

    return Material(
      color: backgroundColor,
      shape: RoundedRectangleBorder(
        borderRadius: borderRadius,
        side: BorderSide(color: borderColor, width: 1),
      ),
      clipBehavior: Clip.antiAlias,
      child: onTap != null
          ? InkWell(
              onTap: onTap,
              splashColor: AppColors.primary.withValues(alpha: 0.06),
              highlightColor: AppColors.mutedSurface.withValues(alpha: 0.6),
              child: content,
            )
          : content,
    );
  }
}

/// Monogram geometris bersih "SID" tanpa logo generatif palsu.
class SidMonogram extends StatelessWidget {
  const SidMonogram({
    super.key,
    this.size = 44,
    this.inverted = false,
  });

  final double size;
  final bool inverted;

  @override
  Widget build(BuildContext context) {
    final Color bg = inverted ? AppColors.surface : AppColors.primary;
    final Color fg = inverted ? AppColors.primary : AppColors.textOnPrimary;

    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(size * 0.24),
        border: Border.all(
          color: inverted ? AppColors.border : AppColors.accent.withValues(alpha: 0.6),
          width: 1.2,
        ),
      ),
      alignment: Alignment.center,
      child: Stack(
        alignment: Alignment.center,
        children: <Widget>[
          Text(
            'SID',
            style: TextStyle(
              fontFamily: AppTypography.fontFamily,
              fontSize: size * 0.34,
              fontWeight: FontWeight.w700,
              letterSpacing: 0.5,
              color: fg,
            ),
          ),
          Positioned(
            bottom: size * 0.14,
            child: Container(
              width: size * 0.44,
              height: 2,
              decoration: BoxDecoration(
                color: AppColors.accent,
                borderRadius: BorderRadius.circular(2),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';

/// Kartu modern Premium Natural (`#FFFDF7`, border 1px `#DED9CB`, radius 16dp,
/// dengan elevasi kertas hangat ultra-halus dan dukungan bilah aksen sisi kiri).
class AppCard extends StatelessWidget {
  const AppCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(AppSpacing.lg),
    this.backgroundColor = AppColors.surface,
    this.borderColor = AppColors.border,
    this.borderRadius = AppRadii.lgRadius,
    this.accentBarColor,
    this.elevated = true,
    this.onTap,
  });

  final Widget child;
  final EdgeInsetsGeometry padding;
  final Color backgroundColor;
  final Color borderColor;
  final BorderRadius borderRadius;
  final Color? accentBarColor;
  final bool elevated;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    Widget content = Padding(padding: padding, child: child);

    if (accentBarColor != null) {
      content = IntrinsicHeight(
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: <Widget>[
            Container(
              width: 4,
              color: accentBarColor,
            ),
            Expanded(child: content),
          ],
        ),
      );
    }

    return Container(
      decoration: BoxDecoration(
        borderRadius: borderRadius,
        boxShadow: elevated
            ? const <BoxShadow>[
                BoxShadow(
                  color: Color(0x0A222A23),
                  blurRadius: 16,
                  offset: Offset(0, 4),
                ),
              ]
            : null,
      ),
      child: Material(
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
                highlightColor: AppColors.mutedSurface.withValues(alpha: 0.55),
                child: content,
              )
            : content,
      ),
    );
  }
}

/// Monogram geometris bersih "TB" (Desa Tanjung Baru) dengan bingkai ganda beraksen emas `#AE8546`.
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
    final Color outerBg =
        inverted ? AppColors.surface : AppColors.primary;
    final Color innerBg = inverted
        ? AppColors.background
        : AppColors.surface.withValues(alpha: 0.08);
    final Color fg = inverted ? AppColors.primary : AppColors.surface;
    final double outerRadius = size * 0.26;
    final double innerRadius = size * 0.20;

    return Container(
      width: size,
      height: size,
      padding: EdgeInsets.all(size * 0.065),
      decoration: BoxDecoration(
        color: outerBg,
        borderRadius: BorderRadius.circular(outerRadius),
        border: Border.all(
          color: AppColors.accent.withValues(alpha: inverted ? 0.75 : 0.85),
          width: 1.4,
        ),
      ),
      child: Container(
        decoration: BoxDecoration(
          color: innerBg,
          borderRadius: BorderRadius.circular(innerRadius),
          border: Border.all(
            color: inverted
                ? AppColors.border
                : AppColors.surface.withValues(alpha: 0.16),
            width: 0.8,
          ),
        ),
        alignment: Alignment.center,
        child: FittedBox(
          fit: BoxFit.scaleDown,
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            mainAxisSize: MainAxisSize.min,
            children: <Widget>[
              Text(
                'TB',
                textScaler: TextScaler.noScaling,
                style: TextStyle(
                  fontFamily: AppTypography.fontFamily,
                  fontSize: size * 0.34,
                  fontWeight: FontWeight.w700,
                  height: 1.0,
                  letterSpacing: 0.6,
                  color: fg,
                ),
              ),
              SizedBox(height: size * 0.06),
              Container(
                width: size * 0.36,
                height: size >= 52 ? 2.4 : 1.8,
                decoration: BoxDecoration(
                  color: AppColors.accent,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

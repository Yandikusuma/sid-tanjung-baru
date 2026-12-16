import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';

/// Animasi masuk halus (`fade` + geser vertikal 14dp) berbasis [TweenAnimationBuilder].
/// Menggunakan [Interval] sehingga bebas kebocoran Timer saat pengujian widget.
class FadeSlideIn extends StatelessWidget {
  const FadeSlideIn({
    super.key,
    required this.child,
    this.duration = const Duration(milliseconds: 360),
    this.delayFraction = 0.0,
    this.offsetY = 14.0,
  });

  final Widget child;
  final Duration duration;

  /// Fraksi tunda 0.0..0.6 untuk efek stagger ringan tanpa Timer eksternal.
  final double delayFraction;
  final double offsetY;

  @override
  Widget build(BuildContext context) {
    final bool disableAnim = MediaQuery.disableAnimationsOf(context);
    if (disableAnim) return child;

    final double start = delayFraction.clamp(0.0, 0.6);
    final Duration totalDuration = Duration(
      milliseconds: (duration.inMilliseconds * (1.0 + start)).round(),
    );

    return TweenAnimationBuilder<double>(
      tween: Tween<double>(begin: 0.0, end: 1.0),
      duration: totalDuration,
      curve: Interval(start, 1.0, curve: Curves.easeOutCubic),
      builder: (context, value, widgetChild) {
        return Opacity(
          opacity: value.clamp(0.0, 1.0),
          child: Transform.translate(
            offset: Offset(0, offsetY * (1.0 - value)),
            child: widgetChild,
          ),
        );
      },
      child: child,
    );
  }
}

/// Bilah progres teranimasi halus menggunakan [LinearProgressIndicator] untuk
/// serapan APBDes (`#83A65D` / `#657B51`) tanpa gradien berlebih.
class AnimatedProgressBar extends StatelessWidget {
  const AnimatedProgressBar({
    super.key,
    required this.value,
    this.height = 8,
    this.color = AppColors.fresh,
    this.backgroundColor = AppColors.mutedSurface,
    this.borderRadius = AppRadii.smRadius,
    this.duration = const Duration(milliseconds: 520),
  });

  final double value;
  final double height;
  final Color color;
  final Color backgroundColor;
  final BorderRadius borderRadius;
  final Duration duration;

  @override
  Widget build(BuildContext context) {
    final double clamped = value.clamp(0.0, 1.0);
    final bool disableAnim = MediaQuery.disableAnimationsOf(context);

    if (disableAnim) {
      return ClipRRect(
        borderRadius: borderRadius,
        child: LinearProgressIndicator(
          value: clamped,
          minHeight: height,
          backgroundColor: backgroundColor,
          valueColor: AlwaysStoppedAnimation<Color>(color),
        ),
      );
    }

    return TweenAnimationBuilder<double>(
      tween: Tween<double>(begin: 0.0, end: clamped),
      duration: duration,
      curve: Curves.easeOutCubic,
      builder: (context, animatedValue, _) {
        return ClipRRect(
          borderRadius: borderRadius,
          child: LinearProgressIndicator(
            value: animatedValue.clamp(0.0, 1.0),
            minHeight: height,
            backgroundColor: backgroundColor,
            valueColor: AlwaysStoppedAnimation<Color>(color),
          ),
        );
      },
    );
  }
}

/// Pelukis kontur topografi geometris ultra-halus (`#AE8546` 10% & `#FFFDF7` 4%)
/// untuk header gelap `#263D2D`, 100% vektor offline tanpa aset eksternal.
class ContourPatternPainter extends CustomPainter {
  const ContourPatternPainter({
    this.accentOpacity = 0.11,
    this.ivoryOpacity = 0.045,
  });

  final double accentOpacity;
  final double ivoryOpacity;

  @override
  void paint(Canvas canvas, Size size) {
    final Paint goldPaint = Paint()
      ..color = AppColors.accent.withValues(alpha: accentOpacity)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.1;

    final Paint ivoryPaint = Paint()
      ..color = AppColors.surface.withValues(alpha: ivoryOpacity)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 0.9;

    // Lengkung kontur topografi lembut di sisi kanan-atas
    final Offset topRightOrigin = Offset(size.width * 0.92, size.height * 0.12);
    for (int i = 0; i < 4; i++) {
      final double radius = 58.0 + (i * 38.0);
      canvas.drawCircle(topRightOrigin, radius, i.isEven ? goldPaint : ivoryPaint);
    }

    // Kurva arsitektural halus melintang di bagian bawah-kiri
    final Path wave1 = Path()
      ..moveTo(-20, size.height * 0.78)
      ..quadraticBezierTo(
        size.width * 0.28,
        size.height * 0.56,
        size.width * 0.62,
        size.height * 0.84,
      )
      ..quadraticBezierTo(
        size.width * 0.84,
        size.height * 0.98,
        size.width + 20,
        size.height * 0.74,
      );
    canvas.drawPath(wave1, goldPaint);

    final Path wave2 = Path()
      ..moveTo(-20, size.height * 0.92)
      ..quadraticBezierTo(
        size.width * 0.32,
        size.height * 0.72,
        size.width * 0.68,
        size.height * 0.96,
      )
      ..quadraticBezierTo(
        size.width * 0.88,
        size.height * 1.06,
        size.width + 20,
        size.height * 0.88,
      );
    canvas.drawPath(wave2, ivoryPaint);
  }

  @override
  bool shouldRepaint(covariant ContourPatternPainter oldDelegate) =>
      oldDelegate.accentOpacity != accentOpacity ||
      oldDelegate.ivoryOpacity != ivoryOpacity;
}

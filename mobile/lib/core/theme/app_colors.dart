import 'package:material_ui/material_ui.dart';

/// Palet warna resmi SID Desa Tanjung Baru — tema Premium Natural x Modern Fresh.
///
/// Seluruh token warna mengikuti `docs/DESIGN_SYSTEM.md` secara ketat.
/// Aturan kontras wajib: teks di atas [fresh] (`#83A65D`) WAJIB menggunakan
/// [textPrimary] (`#222A23`), dilarang menggunakan warna putih.
abstract final class AppColors {
  // Brand & Natural Core
  static const Color primary = Color(0xFF263D2D); // Palm Shadow
  static const Color primaryPressed = Color(0xFF1D3023);
  static const Color secondary = Color(0xFF657B51); // Olive Frond
  static const Color fresh = Color(0xFF83A65D); // Young Palm (text: #222A23)
  static const Color accent = Color(0xFFAE8546); // Palm Gold (terbatas)
  static const Color warmAccent = Color(0xFFD98B48); // Warm Accent
  static const Color earthFiber = Color(0xFF938572); // Earth Fiber

  // Neutral Surfaces & Borders (Light Theme Only)
  static const Color background = Color(0xFFF6F3EB); // Natural Ivory
  static const Color surface = Color(0xFFFFFDF7); // Card / Panel
  static const Color mutedSurface = Color(0xFFEFECE3);
  static const Color border = Color(0xFFDED9CB);

  // Typography
  static const Color textPrimary = Color(0xFF222A23);
  static const Color textSecondary = Color(0xFF6D7065);
  static const Color textOnPrimary = Color(0xFFF6F3EB);
  static const Color textOnFresh = Color(0xFF222A23);

  // Semantic Status Colors
  static const Color successBg = Color(0xFFEAF3EC);
  static const Color successText = Color(0xFF235334);

  static const Color warningBg = Color(0xFFFDF4E3);
  static const Color warningText = Color(0xFF855712);

  static const Color dangerBg = Color(0xFFFCECEB);
  static const Color dangerText = Color(0xFF9A2E2A);

  static const Color infoBg = Color(0xFFEBF3FA);
  static const Color infoText = Color(0xFF234B6E);

  static const Color neutralBg = Color(0xFFEFECE3);
  static const Color neutralText = Color(0xFF52574C);
}

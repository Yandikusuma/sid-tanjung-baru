import 'package:flutter/services.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/app_button.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_motion.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/app_text_field.dart';
import '../../verification/screens/qr_verify_screen.dart';
import '../providers/auth_provider.dart';
import '../widgets/server_settings_sheet.dart';
import 'register_screen.dart';

/// Halaman Masuk Aplikasi Mobile Desa Tanjung Baru (UC-02).
/// Mendukung login menggunakan Email atau NIK 16 digit untuk Masyarakat & RT/Kadus.
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();
  final TextEditingController _identifierController = TextEditingController();
  final TextEditingController _passwordController = TextEditingController();

  String? _generalError;
  bool _isConnectionError = false;
  Map<String, List<String>> _fieldErrors = const <String, List<String>>{};

  @override
  void dispose() {
    _identifierController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submitLogin() async {
    FocusScope.of(context).unfocus();
    setState(() {
      _generalError = null;
      _isConnectionError = false;
      _fieldErrors = const <String, List<String>>{};
    });

    if (!(_formKey.currentState?.validate() ?? false)) {
      return;
    }

    final AuthProvider auth = context.read<AuthProvider>();
    try {
      await auth.login(
        identifier: _identifierController.text,
        password: _passwordController.text,
      );
      if (!mounted) return;
      AppToast.showSuccess(context, 'Berhasil masuk ke layanan Desa Tanjung Baru.');
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _generalError = e.message;
        _isConnectionError = e.isConnectionError;
        _fieldErrors = e.fieldErrors;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _generalError = 'Gagal memproses login. Silakan coba kembali.';
      });
    }
  }

  void _openRegister() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => const RegisterScreen()),
    );
  }

  void _openQrVerify() {
    Navigator.of(context).push(
      MaterialPageRoute<void>(builder: (_) => const QrVerifyScreen()),
    );
  }

  String? _fieldError(String key) {
    final List<String>? list = _fieldErrors[key];
    if (list == null || list.isEmpty) return null;
    return list.first;
  }

  @override
  Widget build(BuildContext context) {
    final AuthProvider auth = context.watch<AuthProvider>();
    final String? displayError = _generalError ?? auth.sessionNotice;
    final double topInset = MediaQuery.paddingOf(context).top;
    final double bottomInset = MediaQuery.paddingOf(context).bottom;

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: const SystemUiOverlayStyle(
        statusBarColor: Colors.transparent,
        statusBarIconBrightness: Brightness.light,
        statusBarBrightness: Brightness.dark,
      ),
      child: Scaffold(
        backgroundColor: AppColors.background,
        body: SingleChildScrollView(
          padding: EdgeInsets.only(bottom: bottomInset + 28),
          child: Stack(
            children: <Widget>[
              // Latar Header Gelap #263D2D bersudut lengkung bawah + kontur vektor
              Container(
                width: double.infinity,
                height: topInset + 228,
                decoration: const BoxDecoration(
                  color: AppColors.primary,
                  borderRadius: BorderRadius.vertical(
                    bottom: Radius.circular(28),
                  ),
                ),
                child: const ClipRRect(
                  borderRadius: BorderRadius.vertical(
                    bottom: Radius.circular(28),
                  ),
                  child: CustomPaint(
                    painter: ContourPatternPainter(),
                  ),
                ),
              ),

              // Konten utama (Header Hero + Kartu Login Overlap + Aksi QR Ringkas)
              Center(
                child: ConstrainedBox(
                  constraints: const BoxConstraints(maxWidth: 460),
                  child: Padding(
                    padding: EdgeInsets.fromLTRB(
                      AppSpacing.lg,
                      topInset + 14,
                      AppSpacing.lg,
                      0,
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: <Widget>[
                        // Baris atas: Label institusi emas & tombol Pengaturan Server tunggal
                        Row(
                          children: <Widget>[
                            Expanded(
                              child: Row(
                                children: <Widget>[
                                  Container(
                                    width: 14,
                                    height: 2,
                                    decoration: BoxDecoration(
                                      color: AppColors.accent,
                                      borderRadius: BorderRadius.circular(2),
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  Flexible(
                                    child: Text(
                                      'PORTAL LAYANAN WARGA',
                                      style: AppTypography.caption.copyWith(
                                        color: const Color(0xFFE5C98F),
                                        fontSize: 11,
                                        fontWeight: FontWeight.w700,
                                        letterSpacing: 1.2,
                                      ),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(width: AppSpacing.sm),
                            Stack(
                              clipBehavior: Clip.none,
                              children: <Widget>[
                                Material(
                                  color: AppColors.surface.withValues(alpha: 0.08),
                                  shape: RoundedRectangleBorder(
                                    borderRadius: BorderRadius.circular(12),
                                    side: BorderSide(
                                      color: AppColors.surface
                                          .withValues(alpha: 0.22),
                                      width: 1,
                                    ),
                                  ),
                                  child: IconButton(
                                    key: const Key('server_settings_button'),
                                    tooltip: 'Pengaturan Server Lokal',
                                    constraints: const BoxConstraints(
                                      minWidth: 42,
                                      minHeight: 42,
                                    ),
                                    padding: EdgeInsets.zero,
                                    onPressed: () =>
                                        ServerSettingsSheet.show(context),
                                    icon: const Icon(
                                      LucideIcons.server,
                                      size: 18,
                                      color: AppColors.surface,
                                    ),
                                  ),
                                ),
                                Positioned(
                                  top: -2,
                                  right: -2,
                                  child: Container(
                                    width: 10,
                                    height: 10,
                                    decoration: BoxDecoration(
                                      color: AppColors.fresh,
                                      shape: BoxShape.circle,
                                      border: Border.all(
                                        color: AppColors.primary,
                                        width: 1.8,
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ],
                        ),
                        const SizedBox(height: 18),

                        // Hero Identitas Desa Tanjung Baru
                        FadeSlideIn(
                          offsetY: 10,
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.center,
                            children: <Widget>[
                              const SidMonogram(size: 52),
                              const SizedBox(width: 14),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: <Widget>[
                                    Text(
                                      'Desa Tanjung Baru',
                                      style: AppTypography.pageTitle.copyWith(
                                        color: AppColors.surface,
                                        fontSize: 22,
                                        letterSpacing: -0.3,
                                      ),
                                      maxLines: 1,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                    const SizedBox(height: 3),
                                    Text(
                                      'Kecamatan Bahar Selatan • Kab. Muaro Jambi',
                                      style: AppTypography.caption.copyWith(
                                        color: AppColors.textOnPrimary
                                            .withValues(alpha: 0.8),
                                      ),
                                      maxLines: 2,
                                      overflow: TextOverflow.ellipsis,
                                    ),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 24),

                        // Kartu Form Login Elevated dengan aksen 3px #AE8546 di atas
                        FadeSlideIn(
                          delayFraction: 0.1,
                          child: Container(
                            decoration: BoxDecoration(
                              borderRadius: BorderRadius.circular(20),
                              boxShadow: const <BoxShadow>[
                                BoxShadow(
                                  color: Color(0x12222A23),
                                  blurRadius: 24,
                                  offset: Offset(0, 8),
                                ),
                              ],
                            ),
                            child: Material(
                              color: AppColors.surface,
                              shape: RoundedRectangleBorder(
                                borderRadius: BorderRadius.circular(20),
                                side: const BorderSide(
                                  color: AppColors.border,
                                  width: 1,
                                ),
                              ),
                              clipBehavior: Clip.antiAlias,
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: <Widget>[
                                  // Garis aksen atas 3px khas instansi
                                  Row(
                                    children: <Widget>[
                                      Expanded(
                                        child: Container(
                                          height: 3,
                                          color: AppColors.primary,
                                        ),
                                      ),
                                      Container(
                                        width: 64,
                                        height: 3,
                                        color: AppColors.accent,
                                      ),
                                      Expanded(
                                        child: Container(
                                          height: 3,
                                          color: AppColors.primary,
                                        ),
                                      ),
                                    ],
                                  ),
                                  Padding(
                                    padding: const EdgeInsets.fromLTRB(
                                      22,
                                      22,
                                      22,
                                      24,
                                    ),
                                    child: Form(
                                      key: _formKey,
                                      child: Column(
                                        crossAxisAlignment:
                                            CrossAxisAlignment.stretch,
                                        children: <Widget>[
                                          const Text(
                                            'Selamat Datang',
                                            style: AppTypography.pageTitle,
                                          ),
                                          const SizedBox(height: 4),
                                          Text(
                                            'Masuk menggunakan Email atau NIK 16 digit.',
                                            style: AppTypography.bodySecondary
                                                .copyWith(fontSize: 13.5),
                                          ),
                                          if (displayError != null &&
                                              displayError
                                                  .trim()
                                                  .isNotEmpty) ...<Widget>[
                                            const SizedBox(height: AppSpacing.md),
                                            AppErrorState(
                                              title: _isConnectionError
                                                  ? 'Gagal Terhubung ke Server'
                                                  : 'Masuk Tidak Berhasil',
                                              message: displayError,
                                              onOpenServerSettings:
                                                  _isConnectionError
                                                      ? () =>
                                                          ServerSettingsSheet
                                                              .show(context)
                                                      : null,
                                            ),
                                          ],
                                          const SizedBox(height: 20),
                                          AppTextField(
                                            key: const Key(
                                              'login_identifier_field',
                                            ),
                                            label: 'Email atau NIK (16 Digit)',
                                            controller: _identifierController,
                                            isRequired: true,
                                            fillColor: AppColors.background,
                                            hintText:
                                                'Contoh: warga@desa.id atau 1505...',
                                            prefixIcon: LucideIcons.user,
                                            keyboardType:
                                                TextInputType.emailAddress,
                                            textInputAction:
                                                TextInputAction.next,
                                            errorText:
                                                _fieldError('identifier') ??
                                                    _fieldError('email'),
                                            onChanged: (_) {
                                              if (_fieldErrors.isNotEmpty ||
                                                  _generalError != null) {
                                                setState(() {
                                                  _fieldErrors = const <String,
                                                      List<String>>{};
                                                  _generalError = null;
                                                });
                                              }
                                            },
                                            validator: (value) {
                                              if (value == null ||
                                                  value.trim().isEmpty) {
                                                return 'Email atau NIK wajib diisi.';
                                              }
                                              return null;
                                            },
                                          ),
                                          const SizedBox(height: AppSpacing.lg),
                                          AppTextField(
                                            key: const Key(
                                              'login_password_field',
                                            ),
                                            label: 'Kata Sandi',
                                            controller: _passwordController,
                                            isRequired: true,
                                            isPassword: true,
                                            fillColor: AppColors.background,
                                            hintText:
                                                'Masukkan kata sandi akun',
                                            prefixIcon: LucideIcons.lock,
                                            textInputAction:
                                                TextInputAction.done,
                                            errorText: _fieldError('password'),
                                            onFieldSubmitted: (_) =>
                                                _submitLogin(),
                                            validator: (value) {
                                              if (value == null ||
                                                  value.isEmpty) {
                                                return 'Kata sandi wajib diisi.';
                                              }
                                              return null;
                                            },
                                          ),
                                          const SizedBox(height: 22),
                                          AppButton(
                                            key: const Key(
                                              'login_submit_button',
                                            ),
                                            label: 'Masuk',
                                            icon: LucideIcons.logIn,
                                            variant: AppButtonVariant.primary,
                                            height: 52,
                                            borderRadius:
                                                BorderRadius.circular(14),
                                            isLoading: auth.isBusy,
                                            onPressed: _submitLogin,
                                          ),
                                          const SizedBox(height: AppSpacing.lg),
                                          Wrap(
                                            alignment: WrapAlignment.center,
                                            crossAxisAlignment:
                                                WrapCrossAlignment.center,
                                            spacing: 4,
                                            runSpacing: 4,
                                            children: <Widget>[
                                              Text(
                                                'Belum punya akun?',
                                                style: AppTypography
                                                    .bodySecondary
                                                    .copyWith(fontSize: 13),
                                              ),
                                              InkWell(
                                                key: const Key(
                                                  'open_register_button',
                                                ),
                                                onTap: auth.isBusy
                                                    ? null
                                                    : _openRegister,
                                                borderRadius: AppRadii.smRadius,
                                                child: Padding(
                                                  padding: const EdgeInsets
                                                      .symmetric(
                                                    horizontal: 4,
                                                    vertical: 4,
                                                  ),
                                                  child: Text(
                                                    'Daftar Sekarang',
                                                    style: AppTypography.label
                                                        .copyWith(
                                                      color: AppColors.primary,
                                                      fontWeight:
                                                          FontWeight.w700,
                                                    ),
                                                  ),
                                                ),
                                              ),
                                            ],
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(height: AppSpacing.lg),

                        // Pill ringkas Verifikasi Keaslian Surat Tanpa Login (UC-09)
                        FadeSlideIn(
                          delayFraction: 0.2,
                          child: AppCard(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 14,
                              vertical: 12,
                            ),
                            borderRadius: BorderRadius.circular(14),
                            elevated: false,
                            onTap: _openQrVerify,
                            child: Row(
                              key: const Key('open_qr_verify_button'),
                              children: <Widget>[
                                Container(
                                  width: 36,
                                  height: 36,
                                  decoration: BoxDecoration(
                                    color: AppColors.mutedSurface,
                                    borderRadius: BorderRadius.circular(10),
                                  ),
                                  child: const Icon(
                                    LucideIcons.qrCode,
                                    size: 18,
                                    color: AppColors.primary,
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Text(
                                    'Verifikasi Keaslian Surat (Tanpa Login)',
                                    style: AppTypography.label.copyWith(
                                      color: AppColors.textPrimary,
                                    ),
                                    maxLines: 2,
                                    overflow: TextOverflow.ellipsis,
                                  ),
                                ),
                                const SizedBox(width: 8),
                                const Icon(
                                  LucideIcons.chevronRight,
                                  size: 18,
                                  color: AppColors.textSecondary,
                                ),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 20),

                        Text(
                          'Pemerintah Desa Tanjung Baru • Kab. Muaro Jambi',
                          style: AppTypography.caption.copyWith(
                            color: AppColors.textSecondary,
                          ),
                          textAlign: TextAlign.center,
                        ),
                      ],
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
}

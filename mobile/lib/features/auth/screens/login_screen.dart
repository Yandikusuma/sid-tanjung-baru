import 'package:material_ui/material_ui.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/server_config_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/app_button.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/app_text_field.dart';
import '../../verification/screens/qr_verify_screen.dart';
import '../providers/auth_provider.dart';
import '../widgets/server_settings_sheet.dart';
import 'register_screen.dart';

/// Halaman Masuk Aplikasi Mobile SID Tanjung Baru (UC-02).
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
      AppToast.showSuccess(context, 'Berhasil masuk ke SID Tanjung Baru.');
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
    final ServerConfigService serverConfig =
        context.watch<ServerConfigService>();
    final String? displayError = _generalError ?? auth.sessionNotice;

    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.symmetric(
            horizontal: AppSpacing.lg,
            vertical: AppSpacing.lg,
          ),
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 460),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: <Widget>[
                  // Baris Identitas Instansi & Tombol Pengaturan Server Lokal
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.center,
                    children: <Widget>[
                      const SidMonogram(size: 46),
                      const SizedBox(width: AppSpacing.md),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: <Widget>[
                            const Text(
                              'SID Tanjung Baru',
                              style: AppTypography.sectionTitle,
                            ),
                            Text(
                              'Desa Tanjung Baru • Kec. Bahar Selatan',
                              style: AppTypography.caption,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(width: AppSpacing.sm),
                      Material(
                        color: AppColors.surface,
                        shape: const RoundedRectangleBorder(
                          borderRadius: AppRadii.smRadius,
                          side: BorderSide(color: AppColors.border, width: 1),
                        ),
                        child: IconButton(
                          key: const Key('server_settings_button'),
                          tooltip: 'Pengaturan Server Lokal',
                          onPressed: () => ServerSettingsSheet.show(context),
                          icon: const Icon(
                            LucideIcons.server,
                            size: 20,
                            color: AppColors.primary,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: AppSpacing.md),

                  // Indikator Ringkas Server Aktif
                  InkWell(
                    onTap: () => ServerSettingsSheet.show(context),
                    borderRadius: AppRadii.smRadius,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: AppSpacing.md,
                        vertical: AppSpacing.sm,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.mutedSurface,
                        borderRadius: AppRadii.smRadius,
                        border: Border.all(color: AppColors.border, width: 1),
                      ),
                      child: Row(
                        children: <Widget>[
                          const Icon(
                            LucideIcons.wifi,
                            size: 14,
                            color: AppColors.secondary,
                          ),
                          const SizedBox(width: AppSpacing.sm),
                          Expanded(
                            child: Text(
                              'Server: ${serverConfig.baseUrl}',
                              style: AppTypography.tabular(
                                AppTypography.caption.copyWith(
                                  color: AppColors.textPrimary,
                                ),
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          Text(
                            'Ubah',
                            style: AppTypography.caption.copyWith(
                              color: AppColors.primary,
                              fontWeight: FontWeight.w600,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                  const SizedBox(height: AppSpacing.lg),

                  if (displayError != null &&
                      displayError.trim().isNotEmpty) ...<Widget>[
                    AppErrorState(
                      title: _isConnectionError
                          ? 'Gagal Terhubung ke Server'
                          : 'Masuk Tidak Berhasil',
                      message: displayError,
                      onOpenServerSettings: _isConnectionError
                          ? () => ServerSettingsSheet.show(context)
                          : null,
                    ),
                    const SizedBox(height: AppSpacing.lg),
                  ],

                  // Kartu Form Login
                  AppCard(
                    padding: const EdgeInsets.all(AppSpacing.xl),
                    child: Form(
                      key: _formKey,
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: <Widget>[
                          const Text(
                            'Masuk ke Layanan Desa',
                            style: AppTypography.pageTitle,
                          ),
                          const SizedBox(height: AppSpacing.xs),
                          Text(
                            'Gunakan akun Masyarakat atau RT/Kepala Dusun yang telah terverifikasi oleh Staf Desa.',
                            style: AppTypography.bodySecondary,
                          ),
                          const SizedBox(height: AppSpacing.xl),
                          AppTextField(
                            key: const Key('login_identifier_field'),
                            label: 'Email atau NIK (16 Digit)',
                            controller: _identifierController,
                            isRequired: true,
                            hintText: 'Contoh: warga@desa.id atau 1505...',
                            prefixIcon: LucideIcons.user,
                            keyboardType: TextInputType.emailAddress,
                            textInputAction: TextInputAction.next,
                            errorText: _fieldError('identifier') ??
                                _fieldError('email'),
                            onChanged: (_) {
                              if (_fieldErrors.isNotEmpty ||
                                  _generalError != null) {
                                setState(() {
                                  _fieldErrors = const <String, List<String>>{};
                                  _generalError = null;
                                });
                              }
                            },
                            validator: (value) {
                              if (value == null || value.trim().isEmpty) {
                                return 'Email atau NIK wajib diisi.';
                              }
                              return null;
                            },
                          ),
                          const SizedBox(height: AppSpacing.lg),
                          AppTextField(
                            key: const Key('login_password_field'),
                            label: 'Kata Sandi',
                            controller: _passwordController,
                            isRequired: true,
                            isPassword: true,
                            hintText: 'Masukkan kata sandi akun',
                            prefixIcon: LucideIcons.lock,
                            textInputAction: TextInputAction.done,
                            errorText: _fieldError('password'),
                            onFieldSubmitted: (_) => _submitLogin(),
                            validator: (value) {
                              if (value == null || value.isEmpty) {
                                return 'Kata sandi wajib diisi.';
                              }
                              return null;
                            },
                          ),
                          const SizedBox(height: AppSpacing.xl),
                          AppButton(
                            key: const Key('login_submit_button'),
                            label: 'Masuk',
                            icon: LucideIcons.shieldCheck,
                            variant: AppButtonVariant.primary,
                            isLoading: auth.isBusy,
                            onPressed: _submitLogin,
                          ),
                          const SizedBox(height: AppSpacing.lg),
                          Wrap(
                            alignment: WrapAlignment.center,
                            crossAxisAlignment: WrapCrossAlignment.center,
                            spacing: 4,
                            runSpacing: 4,
                            children: <Widget>[
                              Text(
                                'Belum memiliki akun warga?',
                                style: AppTypography.bodySecondary.copyWith(
                                  fontSize: 13,
                                ),
                              ),
                              InkWell(
                                key: const Key('open_register_button'),
                                onTap: auth.isBusy ? null : _openRegister,
                                borderRadius: AppRadii.smRadius,
                                child: Padding(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 4,
                                    vertical: 4,
                                  ),
                                  child: Text(
                                    'Daftar Sekarang',
                                    style: AppTypography.label.copyWith(
                                      color: AppColors.primary,
                                      decoration: TextDecoration.underline,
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
                  const SizedBox(height: AppSpacing.lg),

                  // Layanan Publik Tanpa Login: Verifikasi QR Dokumen (UC-09)
                  AppCard(
                    padding: const EdgeInsets.all(AppSpacing.lg),
                    onTap: _openQrVerify,
                    child: Row(
                      key: const Key('open_qr_verify_button'),
                      children: <Widget>[
                        Container(
                          width: 44,
                          height: 44,
                          decoration: const BoxDecoration(
                            color: AppColors.mutedSurface,
                            borderRadius: AppRadii.smRadius,
                          ),
                          child: const Icon(
                            LucideIcons.qrCode,
                            size: 22,
                            color: AppColors.primary,
                          ),
                        ),
                        const SizedBox(width: AppSpacing.md),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: <Widget>[
                              const Text(
                                'Verifikasi QR Dokumen',
                                style: AppTypography.cardTitle,
                              ),
                              const SizedBox(height: 2),
                              Text(
                                'Pindai QR surat atau masukkan kode cetak TB-XXXXXX tanpa perlu login.',
                                style: AppTypography.caption,
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: AppSpacing.sm),
                        const Icon(
                          LucideIcons.chevronRight,
                          size: 18,
                          color: AppColors.textSecondary,
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: AppSpacing.lg),
                  Text(
                    'Pemerintah Desa Tanjung Baru • Kab. Muaro Jambi\nPortal Staf & Kepala Desa diakses melalui aplikasi Web.',
                    style: AppTypography.caption,
                    textAlign: TextAlign.center,
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

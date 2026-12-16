import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/app_button.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/app_text_field.dart';
import '../providers/auth_provider.dart';
import '../widgets/server_settings_sheet.dart';

/// Halaman Registrasi Akun Masyarakat Baru (UC-01).
/// Akun yang didaftarkan berstatus `menunggu` hingga diverifikasi Staf Desa.
class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();
  final TextEditingController _nikController = TextEditingController();
  final TextEditingController _namaController = TextEditingController();
  final TextEditingController _emailController = TextEditingController();
  final TextEditingController _noHpController = TextEditingController();
  final TextEditingController _passwordController = TextEditingController();
  final TextEditingController _confirmPasswordController =
      TextEditingController();

  String? _generalError;
  bool _isConnectionError = false;
  Map<String, List<String>> _fieldErrors = const <String, List<String>>{};
  String? _successMessage;

  @override
  void dispose() {
    _nikController.dispose();
    _namaController.dispose();
    _emailController.dispose();
    _noHpController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  String? _fieldError(String key) {
    final List<String>? list = _fieldErrors[key];
    if (list == null || list.isEmpty) return null;
    return list.first;
  }

  Future<void> _submitRegister() async {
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
      final String message = await auth.register(
        nik: _nikController.text,
        nama: _namaController.text,
        email: _emailController.text,
        noHp: _noHpController.text,
        password: _passwordController.text,
        passwordConfirmation: _confirmPasswordController.text,
      );

      if (!mounted) return;
      setState(() {
        _successMessage = message;
      });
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
        _generalError = 'Pendaftaran belum berhasil. Silakan coba kembali.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final AuthProvider auth = context.watch<AuthProvider>();

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Daftar Akun Warga'),
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.of(context).pop(),
          icon: const Icon(LucideIcons.arrowLeft, size: 20),
        ),
      ),
      body: SafeArea(
        top: false,
        bottom: true,
        child: SingleChildScrollView(
          padding: EdgeInsets.fromLTRB(
            AppSpacing.lg,
            AppSpacing.lg,
            AppSpacing.lg,
            MediaQuery.paddingOf(context).bottom + 24,
          ),
          child: Center(
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 480),
              child: _successMessage != null
                  ? _buildSuccessState(context)
                  : _buildForm(auth),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildSuccessState(BuildContext context) {
    return AppCard(
      padding: const EdgeInsets.all(AppSpacing.xl),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: <Widget>[
          Center(
            child: Container(
              width: 56,
              height: 56,
              decoration: const BoxDecoration(
                color: AppColors.successBg,
                borderRadius: AppRadii.mdRadius,
              ),
              child: const Icon(
                LucideIcons.userCheck,
                size: 28,
                color: AppColors.successText,
              ),
            ),
          ),
          const SizedBox(height: AppSpacing.lg),
          const Text(
            'Pendaftaran Diterima',
            style: AppTypography.pageTitle,
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: AppSpacing.sm),
          Text(
            _successMessage ??
                'Akun warga Anda berhasil didaftarkan dan sedang menunggu verifikasi Staf Desa Tanjung Baru.',
            style: AppTypography.bodySecondary,
            textAlign: TextAlign.center,
          ),
          const SizedBox(height: AppSpacing.lg),
          Container(
            padding: const EdgeInsets.all(AppSpacing.md),
            decoration: BoxDecoration(
              color: AppColors.warningBg,
              borderRadius: AppRadii.smRadius,
              border: Border.all(
                color: AppColors.warningText.withValues(alpha: 0.25),
              ),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const Padding(
                  padding: EdgeInsets.only(top: 1),
                  child: Icon(
                    LucideIcons.clock,
                    size: 16,
                    color: AppColors.warningText,
                  ),
                ),
                const SizedBox(width: AppSpacing.sm),
                Expanded(
                  child: Text(
                    'Staf Desa akan mencocokkan NIK Anda dengan data kependudukan desa sebelum akun diaktifkan untuk masuk.',
                    style: AppTypography.caption.copyWith(
                      color: AppColors.warningText,
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.xl),
          AppButton(
            label: 'Kembali ke Halaman Masuk',
            variant: AppButtonVariant.primary,
            onPressed: () => Navigator.of(context).pop(),
          ),
        ],
      ),
    );
  }

  Widget _buildForm(AuthProvider auth) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: <Widget>[
        if (_generalError != null) ...<Widget>[
          AppErrorState(
            title: 'Pendaftaran Belum Berhasil',
            message: _generalError!,
            onOpenServerSettings: _isConnectionError
                ? () => ServerSettingsSheet.show(context)
                : null,
          ),
          const SizedBox(height: AppSpacing.lg),
        ],
        AppCard(
          padding: const EdgeInsets.all(AppSpacing.xl),
          child: Form(
            key: _formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: <Widget>[
                const Text(
                  'Buat Akun Layanan Warga',
                  style: AppTypography.sectionTitle,
                ),
                const SizedBox(height: AppSpacing.xs),
                Text(
                  'Lengkapi identitas sesuai KTP untuk pendaftaran akun masyarakat Desa Tanjung Baru.',
                  style: AppTypography.bodySecondary,
                ),
                const SizedBox(height: AppSpacing.xl),
                AppTextField(
                  label: 'NIK (16 Digit)',
                  controller: _nikController,
                  isRequired: true,
                  hintText: 'Masukkan 16 digit NIK sesuai KTP',
                  prefixIcon: LucideIcons.idCard,
                  keyboardType: TextInputType.number,
                  textInputAction: TextInputAction.next,
                  maxLength: 16,
                  inputFormatters: <TextInputFormatter>[
                    FilteringTextInputFormatter.digitsOnly,
                  ],
                  errorText: _fieldError('nik'),
                  validator: (value) {
                    final String text = (value ?? '').trim();
                    if (text.isEmpty) return 'NIK wajib diisi.';
                    if (text.length != 16) return 'NIK harus terdiri dari tepat 16 digit angka.';
                    return null;
                  },
                ),
                const SizedBox(height: AppSpacing.lg),
                AppTextField(
                  label: 'Nama Lengkap',
                  controller: _namaController,
                  isRequired: true,
                  hintText: 'Nama lengkap sesuai KTP',
                  prefixIcon: LucideIcons.user,
                  textInputAction: TextInputAction.next,
                  errorText: _fieldError('nama'),
                  validator: (value) {
                    if (value == null || value.trim().length < 3) {
                      return 'Nama lengkap minimal 3 karakter.';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: AppSpacing.lg),
                AppTextField(
                  label: 'Alamat Email',
                  controller: _emailController,
                  isRequired: true,
                  hintText: 'nama@email.com',
                  prefixIcon: LucideIcons.mail,
                  keyboardType: TextInputType.emailAddress,
                  textInputAction: TextInputAction.next,
                  errorText: _fieldError('email'),
                  validator: (value) {
                    final String text = (value ?? '').trim();
                    if (text.isEmpty) return 'Email wajib diisi.';
                    if (!text.contains('@') || !text.contains('.')) {
                      return 'Format alamat email tidak valid.';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: AppSpacing.lg),
                AppTextField(
                  label: 'Nomor HP / WhatsApp',
                  controller: _noHpController,
                  isRequired: true,
                  hintText: 'Contoh: 081234567890',
                  prefixIcon: LucideIcons.phone,
                  keyboardType: TextInputType.phone,
                  textInputAction: TextInputAction.next,
                  errorText: _fieldError('no_hp'),
                  validator: (value) {
                    final String text = (value ?? '').trim();
                    if (text.isEmpty) return 'Nomor HP wajib diisi.';
                    if (text.length < 9) return 'Nomor HP minimal 9 digit.';
                    return null;
                  },
                ),
                const SizedBox(height: AppSpacing.lg),
                AppTextField(
                  label: 'Kata Sandi',
                  controller: _passwordController,
                  isRequired: true,
                  isPassword: true,
                  hintText: 'Minimal 8 karakter',
                  helperText: 'Gunakan kombinasi huruf dan angka minimal 8 karakter.',
                  prefixIcon: LucideIcons.lock,
                  textInputAction: TextInputAction.next,
                  errorText: _fieldError('password'),
                  validator: (value) {
                    if (value == null || value.length < 8) {
                      return 'Kata sandi minimal 8 karakter.';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: AppSpacing.lg),
                AppTextField(
                  label: 'Konfirmasi Kata Sandi',
                  controller: _confirmPasswordController,
                  isRequired: true,
                  isPassword: true,
                  hintText: 'Ulangi kata sandi di atas',
                  prefixIcon: LucideIcons.keyRound,
                  textInputAction: TextInputAction.done,
                  errorText: _fieldError('password_confirmation'),
                  onFieldSubmitted: (_) => _submitRegister(),
                  validator: (value) {
                    if (value != _passwordController.text) {
                      return 'Konfirmasi kata sandi tidak sesuai.';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: AppSpacing.xl),
                AppButton(
                  label: 'Daftar Akun Warga',
                  icon: LucideIcons.userPlus,
                  variant: AppButtonVariant.primary,
                  isLoading: auth.isBusy,
                  onPressed: _submitRegister,
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}

import 'package:material_ui/material_ui.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/server_config_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/app_button.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_confirm_dialog.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/app_status_badge.dart';
import '../../../core/widgets/app_text_field.dart';
import '../../verification/screens/qr_verify_screen.dart';
import '../models/user_model.dart';
import '../providers/auth_provider.dart';
import '../widgets/server_settings_sheet.dart';

/// Halaman Akun & Pengaturan Profil (UC-03), digunakan bersama oleh
/// shell Masyarakat maupun shell RT / Kepala Dusun.
class AccountScreen extends StatefulWidget {
  const AccountScreen({super.key});

  @override
  State<AccountScreen> createState() => _AccountScreenState();
}

class _AccountScreenState extends State<AccountScreen> {
  final GlobalKey<FormState> _profileFormKey = GlobalKey<FormState>();
  final GlobalKey<FormState> _passwordFormKey = GlobalKey<FormState>();

  late final TextEditingController _namaController;
  late final TextEditingController _noHpController;
  final TextEditingController _currentPasswordController =
      TextEditingController();
  final TextEditingController _newPasswordController = TextEditingController();
  final TextEditingController _confirmPasswordController =
      TextEditingController();

  bool _isSavingProfile = false;
  bool _isSavingPassword = false;
  Map<String, List<String>> _profileErrors = const <String, List<String>>{};
  Map<String, List<String>> _passwordErrors = const <String, List<String>>{};

  @override
  void initState() {
    super.initState();
    final UserModel? user = context.read<AuthProvider>().currentUser;
    _namaController = TextEditingController(text: user?.nama ?? '');
    _noHpController = TextEditingController(text: user?.noHp ?? '');
  }

  @override
  void dispose() {
    _namaController.dispose();
    _noHpController.dispose();
    _currentPasswordController.dispose();
    _newPasswordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  String? _err(Map<String, List<String>> map, String key) {
    final List<String>? list = map[key];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  Future<void> _saveProfile() async {
    FocusScope.of(context).unfocus();
    setState(() {
      _profileErrors = const <String, List<String>>{};
    });

    if (!(_profileFormKey.currentState?.validate() ?? false)) return;

    setState(() => _isSavingProfile = true);
    try {
      final String msg = await context.read<AuthProvider>().updateProfile(
            nama: _namaController.text,
            noHp: _noHpController.text,
          );
      if (!mounted) return;
      setState(() => _isSavingProfile = false);
      AppToast.showSuccess(context, msg);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _isSavingProfile = false;
        _profileErrors = e.fieldErrors;
      });
      AppToast.showError(context, e.message);
    } catch (_) {
      if (!mounted) return;
      setState(() => _isSavingProfile = false);
      AppToast.showError(context, 'Gagal menyimpan perubahan profil.');
    }
  }

  Future<void> _savePassword() async {
    FocusScope.of(context).unfocus();
    setState(() {
      _passwordErrors = const <String, List<String>>{};
    });

    if (!(_passwordFormKey.currentState?.validate() ?? false)) return;

    setState(() => _isSavingPassword = true);
    try {
      final String msg = await context.read<AuthProvider>().updatePassword(
            currentPassword: _currentPasswordController.text,
            password: _newPasswordController.text,
            passwordConfirmation: _confirmPasswordController.text,
          );
      if (!mounted) return;
      _currentPasswordController.clear();
      _newPasswordController.clear();
      _confirmPasswordController.clear();
      setState(() => _isSavingPassword = false);
      AppToast.showSuccess(context, msg);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _isSavingPassword = false;
        _passwordErrors = e.fieldErrors;
      });
      AppToast.showError(context, e.message);
    } catch (_) {
      if (!mounted) return;
      setState(() => _isSavingPassword = false);
      AppToast.showError(context, 'Gagal mengubah kata sandi.');
    }
  }

  Future<void> _confirmLogout() async {
    final bool confirmed = await AppConfirmDialog.show(
      context,
      title: 'Keluar dari Akun?',
      message:
          'Sesi masuk Anda di perangkat ini akan diakhiri. Anda dapat masuk kembali kapan saja menggunakan Email atau NIK.',
      confirmLabel: 'Ya, Keluar',
      cancelLabel: 'Batal',
      isDestructive: true,
      icon: LucideIcons.logOut,
    );

    if (!confirmed || !mounted) return;
    await context.read<AuthProvider>().logout();
  }

  @override
  Widget build(BuildContext context) {
    final AuthProvider auth = context.watch<AuthProvider>();
    final ServerConfigService serverConfig =
        context.watch<ServerConfigService>();
    final UserModel? user = auth.currentUser;

    if (user == null) {
      return const Center(
        child: Padding(
          padding: EdgeInsets.all(AppSpacing.lg),
          child: AppEmptyState(
            title: 'Data Akun Tidak Tersedia',
            message: 'Silakan masuk kembali untuk melihat informasi akun Anda.',
          ),
        ),
      );
    }

    return ListView(
      padding: const EdgeInsets.all(AppSpacing.lg),
      children: <Widget>[
        // Kartu Identitas Utama
        AppCard(
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Container(
                    width: 48,
                    height: 48,
                    decoration: const BoxDecoration(
                      color: AppColors.primary,
                      borderRadius: AppRadii.mdRadius,
                    ),
                    alignment: Alignment.center,
                    child: Text(
                      _initials(user.nama),
                      style: AppTypography.sectionTitle.copyWith(
                        color: AppColors.textOnPrimary,
                      ),
                    ),
                  ),
                  const SizedBox(width: AppSpacing.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Text(user.nama, style: AppTypography.sectionTitle),
                        const SizedBox(height: 2),
                        Text(user.email, style: AppTypography.caption),
                        const SizedBox(height: AppSpacing.sm),
                        Wrap(
                          spacing: AppSpacing.sm,
                          runSpacing: AppSpacing.xs,
                          children: <Widget>[
                            AppStatusBadge(status: user.role),
                            AppStatusBadge(status: user.statusAkun),
                          ],
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.lg),
              const Divider(),
              const SizedBox(height: AppSpacing.md),
              if (user.isRtKadus)
                _InfoRow(
                  icon: LucideIcons.mapPin,
                  label: 'Wilayah Tugas',
                  value: user.displayWilayah,
                )
              else ...<Widget>[
                _InfoRow(
                  icon: LucideIcons.idCard,
                  label: 'NIK Kependudukan',
                  value: user.displayNik,
                  isTabular: true,
                ),
                const SizedBox(height: AppSpacing.sm),
                _InfoRow(
                  icon: LucideIcons.mapPin,
                  label: 'Wilayah / Dusun',
                  value: user.displayWilayah,
                ),
              ],
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.lg),

        // Form Ubah Profil (UC-03)
        AppCard(
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: Form(
            key: _profileFormKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: <Widget>[
                const Text('Perbarui Data Profil', style: AppTypography.cardTitle),
                const SizedBox(height: AppSpacing.xs),
                Text(
                  'Perubahan nama tampilan dan nomor kontak berlaku untuk layanan surat dan pengaduan.',
                  style: AppTypography.caption,
                ),
                const SizedBox(height: AppSpacing.lg),
                AppTextField(
                  label: 'Nama Lengkap',
                  controller: _namaController,
                  isRequired: true,
                  prefixIcon: LucideIcons.user,
                  errorText: _err(_profileErrors, 'nama'),
                  validator: (value) {
                    if (value == null || value.trim().length < 3) {
                      return 'Nama lengkap minimal 3 karakter.';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: AppSpacing.md),
                AppTextField(
                  label: 'Nomor HP / WhatsApp',
                  controller: _noHpController,
                  isRequired: true,
                  prefixIcon: LucideIcons.phone,
                  keyboardType: TextInputType.phone,
                  errorText: _err(_profileErrors, 'no_hp'),
                  validator: (value) {
                    if (value == null || value.trim().length < 9) {
                      return 'Nomor HP minimal 9 digit.';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: AppSpacing.lg),
                AppButton(
                  label: 'Simpan Profil',
                  icon: LucideIcons.check,
                  variant: AppButtonVariant.primary,
                  isLoading: _isSavingProfile,
                  onPressed: _saveProfile,
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: AppSpacing.lg),

        // Form Ubah Kata Sandi (UC-03)
        AppCard(
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: Form(
            key: _passwordFormKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: <Widget>[
                const Text('Keamanan Kata Sandi', style: AppTypography.cardTitle),
                const SizedBox(height: AppSpacing.xs),
                Text(
                  'Gunakan kata sandi minimal 8 karakter yang sulit ditebak.',
                  style: AppTypography.caption,
                ),
                const SizedBox(height: AppSpacing.lg),
                AppTextField(
                  label: 'Kata Sandi Saat Ini',
                  controller: _currentPasswordController,
                  isRequired: true,
                  isPassword: true,
                  prefixIcon: LucideIcons.lock,
                  errorText: _err(_passwordErrors, 'current_password'),
                  validator: (value) {
                    if (value == null || value.isEmpty) {
                      return 'Kata sandi saat ini wajib diisi.';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: AppSpacing.md),
                AppTextField(
                  label: 'Kata Sandi Baru',
                  controller: _newPasswordController,
                  isRequired: true,
                  isPassword: true,
                  prefixIcon: LucideIcons.keyRound,
                  errorText: _err(_passwordErrors, 'password'),
                  validator: (value) {
                    if (value == null || value.length < 8) {
                      return 'Kata sandi baru minimal 8 karakter.';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: AppSpacing.md),
                AppTextField(
                  label: 'Konfirmasi Kata Sandi Baru',
                  controller: _confirmPasswordController,
                  isRequired: true,
                  isPassword: true,
                  prefixIcon: LucideIcons.keyRound,
                  errorText: _err(_passwordErrors, 'password_confirmation'),
                  validator: (value) {
                    if (value != _newPasswordController.text) {
                      return 'Konfirmasi kata sandi baru tidak sesuai.';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: AppSpacing.lg),
                AppButton(
                  label: 'Perbarui Kata Sandi',
                  icon: LucideIcons.shieldCheck,
                  variant: AppButtonVariant.outline,
                  isLoading: _isSavingPassword,
                  onPressed: _savePassword,
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: AppSpacing.lg),

        // Pengaturan Koneksi & Alat Bantu
        AppCard(
          padding: EdgeInsets.zero,
          child: Column(
            children: <Widget>[
              ListTile(
                leading: const Icon(
                  LucideIcons.qrCode,
                  size: 20,
                  color: AppColors.primary,
                ),
                title: const Text(
                  'Verifikasi QR Dokumen',
                  style: AppTypography.label,
                ),
                subtitle: Text(
                  'Periksa keaslian surat resmi Desa Tanjung Baru',
                  style: AppTypography.caption,
                ),
                trailing: const Icon(
                  LucideIcons.chevronRight,
                  size: 18,
                  color: AppColors.textSecondary,
                ),
                onTap: () {
                  Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => const QrVerifyScreen(),
                    ),
                  );
                },
              ),
              const Divider(),
              ListTile(
                leading: const Icon(
                  LucideIcons.server,
                  size: 20,
                  color: AppColors.primary,
                ),
                title: const Text(
                  'Pengaturan Server Lokal',
                  style: AppTypography.label,
                ),
                subtitle: Text(
                  serverConfig.baseUrl,
                  style: AppTypography.tabular(AppTypography.caption),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
                trailing: const Icon(
                  LucideIcons.chevronRight,
                  size: 18,
                  color: AppColors.textSecondary,
                ),
                onTap: () => ServerSettingsSheet.show(context),
              ),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.lg),

        // Tombol Keluar dengan Dialog Konfirmasi
        AppButton(
          label: 'Keluar dari Akun',
          icon: LucideIcons.logOut,
          variant: AppButtonVariant.danger,
          isLoading: auth.isBusy,
          onPressed: _confirmLogout,
        ),
        const SizedBox(height: AppSpacing.xl),
      ],
    );
  }

  String _initials(String name) {
    final List<String> parts = name
        .trim()
        .split(RegExp(r'\s+'))
        .where((e) => e.isNotEmpty)
        .toList();
    if (parts.isEmpty) return 'U';
    if (parts.length == 1) return parts.first.substring(0, 1).toUpperCase();
    return (parts.first.substring(0, 1) + parts[1].substring(0, 1))
        .toUpperCase();
  }
}

class _InfoRow extends StatelessWidget {
  const _InfoRow({
    required this.icon,
    required this.label,
    required this.value,
    this.isTabular = false,
  });

  final IconData icon;
  final String label;
  final String value;
  final bool isTabular;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: <Widget>[
        Icon(icon, size: 16, color: AppColors.earthFiber),
        const SizedBox(width: AppSpacing.sm),
        Expanded(
          child: Text(label, style: AppTypography.caption),
        ),
        const SizedBox(width: AppSpacing.sm),
        Flexible(
          child: Text(
            value,
            textAlign: TextAlign.end,
            style: isTabular
                ? AppTypography.tabular(
                    AppTypography.label.copyWith(fontSize: 13),
                  )
                : AppTypography.label.copyWith(fontSize: 13),
          ),
        ),
      ],
    );
  }
}

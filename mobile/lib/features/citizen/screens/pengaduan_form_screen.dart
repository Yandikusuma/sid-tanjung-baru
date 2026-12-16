import 'dart:io';

import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/file_pick_helper.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/app_button.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/app_text_field.dart';
import '../../auth/models/user_model.dart';
import '../../auth/providers/auth_provider.dart';
import '../models/village_models.dart';
import '../services/village_api_service.dart';

/// Formulir Pengaduan Masyarakat Baru (UC-08).
class PengaduanFormScreen extends StatefulWidget {
  const PengaduanFormScreen({super.key});

  @override
  State<PengaduanFormScreen> createState() => _PengaduanFormScreenState();
}

class _PengaduanFormScreenState extends State<PengaduanFormScreen> {
  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();
  final TextEditingController _judulController = TextEditingController();
  final TextEditingController _lokasiController = TextEditingController();
  final TextEditingController _rtController = TextEditingController();
  final TextEditingController _dusunController = TextEditingController();
  final TextEditingController _deskripsiController = TextEditingController();

  String _kategori = 'infrastruktur';
  PickedUploadFile? _fotoBukti;
  bool _isSubmitting = false;
  String? _generalError;
  Map<String, List<String>> _fieldErrors = const <String, List<String>>{};

  static const List<(String, String)> _kategoriOptions = <(String, String)>[
    ('infrastruktur', 'Infrastruktur (Jalan, Drainase, Lampu)'),
    ('pelayanan', 'Pelayanan Publik Desa'),
    ('keamanan', 'Keamanan & Ketertiban'),
    ('kebersihan', 'Kebersihan & Lingkungan'),
    ('lainnya', 'Lainnya'),
  ];

  @override
  void initState() {
    super.initState();
    final UserModel? user = context.read<AuthProvider>().currentUser;
    if (user?.masyarakat?.rt != null && user!.masyarakat!.rt!.isNotEmpty) {
      _rtController.text = user.masyarakat!.rt!;
    }
    final String? dusun = user?.masyarakat?.dusun ?? user?.wilayahDusun;
    if (dusun != null && dusun.isNotEmpty) {
      _dusunController.text = dusun;
    }
  }

  @override
  void dispose() {
    _judulController.dispose();
    _lokasiController.dispose();
    _rtController.dispose();
    _dusunController.dispose();
    _deskripsiController.dispose();
    super.dispose();
  }

  String? _fieldError(String key) {
    final List<String>? list = _fieldErrors[key];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  Future<void> _pickPhoto() async {
    final PickedUploadFile? picked = await FilePickHelper.showPickerSheet(
      context,
      title: 'Pilih Foto Bukti Pengaduan',
      allowPdf: false,
    );
    if (picked == null || !mounted) return;
    setState(() => _fotoBukti = picked);
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    setState(() {
      _generalError = null;
      _fieldErrors = const <String, List<String>>{};
    });

    if (!(_formKey.currentState?.validate() ?? false)) return;

    setState(() => _isSubmitting = true);
    try {
      final PengaduanModel created =
          await context.read<VillageApiService>().submitPengaduan(
                kategori: _kategori,
                judul: _judulController.text,
                lokasi: _lokasiController.text,
                deskripsi: _deskripsiController.text,
                rt: _rtController.text,
                dusun: _dusunController.text,
                fotoBukti: _fotoBukti,
              );
      if (!mounted) return;
      AppToast.showSuccess(
        context,
        'Pengaduan ${created.kodePengaduan} berhasil dikirim ke Pemerintah Desa.',
      );
      Navigator.of(context).pop(created);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _isSubmitting = false;
        _generalError = e.message;
        _fieldErrors = e.fieldErrors;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isSubmitting = false;
        _generalError = 'Gagal mengirim pengaduan. Silakan coba kembali.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Buat Pengaduan Baru'),
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.of(context).pop(),
          icon: const Icon(LucideIcons.arrowLeft, size: 20),
        ),
      ),
      body: SafeArea(
        top: false,
        bottom: true,
        child: ListView(
          padding: EdgeInsets.fromLTRB(
            AppSpacing.lg,
            AppSpacing.lg,
            AppSpacing.lg,
            MediaQuery.paddingOf(context).bottom + 24,
          ),
          children: <Widget>[
            if (_generalError != null) ...<Widget>[
              AppErrorState(
                title: 'Pengaduan Belum Terkirim',
                message: _generalError!,
              ),
              const SizedBox(height: AppSpacing.md),
            ],
            AppCard(
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: <Widget>[
                    const Text(
                      'Sampaikan Laporan Wilayah',
                      style: AppTypography.sectionTitle,
                    ),
                    const SizedBox(height: AppSpacing.xs),
                    Text(
                      'Laporan akan diterima Staf Desa dan dapat didisposisikan ke RT/Kepala Dusun terkait untuk penanganan lapangan.',
                      style: AppTypography.caption,
                    ),
                    const SizedBox(height: AppSpacing.lg),

                    // Kategori Dropdown
                    RichText(
                      text: const TextSpan(
                        text: 'Kategori Pengaduan',
                        style: AppTypography.label,
                        children: <InlineSpan>[
                          TextSpan(
                            text: ' *',
                            style: TextStyle(color: AppColors.dangerText),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 6),
                    DropdownButtonFormField<String>(
                      initialValue: _kategori,
                      isExpanded: true,
                      decoration: InputDecoration(
                        prefixIcon: const Icon(
                          LucideIcons.tag,
                          size: 18,
                          color: AppColors.textSecondary,
                        ),
                        errorText: _fieldError('kategori'),
                      ),
                      items: _kategoriOptions
                          .map(
                            (opt) => DropdownMenuItem<String>(
                              value: opt.$1,
                              child: Text(
                                opt.$2,
                                overflow: TextOverflow.ellipsis,
                                style: AppTypography.body,
                              ),
                            ),
                          )
                          .toList(),
                      onChanged: (val) {
                        if (val != null) setState(() => _kategori = val);
                      },
                    ),
                    const SizedBox(height: AppSpacing.md),

                    AppTextField(
                      label: 'Judul Pengaduan',
                      controller: _judulController,
                      isRequired: true,
                      hintText: 'Contoh: Gorong-gorong tersumbat di Jalan Poros',
                      prefixIcon: LucideIcons.messageSquare,
                      errorText: _fieldError('judul'),
                      validator: (value) {
                        final String text = (value ?? '').trim();
                        if (text.isEmpty) return 'Judul pengaduan wajib diisi.';
                        if (text.length < 5) {
                          return 'Judul pengaduan minimal 5 karakter.';
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: AppSpacing.md),

                    AppTextField(
                      label: 'Lokasi Kejadian',
                      controller: _lokasiController,
                      isRequired: true,
                      hintText: 'Contoh: Depan Masjid Al-Ikhlas Dusun I',
                      prefixIcon: LucideIcons.mapPin,
                      errorText: _fieldError('lokasi'),
                      validator: (value) {
                        final String text = (value ?? '').trim();
                        if (text.isEmpty) return 'Lokasi kejadian wajib diisi.';
                        if (text.length < 3) {
                          return 'Lokasi minimal 3 karakter.';
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: AppSpacing.md),

                    Row(
                      children: <Widget>[
                        Expanded(
                          child: AppTextField(
                            label: 'RT (Opsional)',
                            controller: _rtController,
                            hintText: '001',
                            maxLength: 5,
                            errorText: _fieldError('rt'),
                          ),
                        ),
                        const SizedBox(width: AppSpacing.sm),
                        Expanded(
                          flex: 2,
                          child: AppTextField(
                            label: 'Dusun (Opsional)',
                            controller: _dusunController,
                            hintText: 'Dusun I',
                            errorText: _fieldError('dusun'),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: AppSpacing.md),

                    AppTextField(
                      label: 'Uraian Pengaduan',
                      controller: _deskripsiController,
                      isRequired: true,
                      maxLines: 4,
                      hintText:
                          'Jelaskan kronologi, kondisi lapangan, dan dampak yang dirasakan warga...',
                      errorText: _fieldError('deskripsi'),
                      validator: (value) {
                        final String text = (value ?? '').trim();
                        if (text.isEmpty) {
                          return 'Uraian pengaduan wajib diisi.';
                        }
                        if (text.length < 10) {
                          return 'Uraian pengaduan minimal 10 karakter.';
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: AppSpacing.lg),

                    const Text(
                      'Foto Bukti Kondisi Awal (Opsional)',
                      style: AppTypography.label,
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Lampirkan foto JPG atau PNG (maks. 5 MB) agar petugas lebih cepat menilai kondisi lapangan.',
                      style: AppTypography.caption,
                    ),
                    const SizedBox(height: AppSpacing.sm),

                    if (_fotoBukti != null) ...<Widget>[
                      ClipRRect(
                        borderRadius: AppRadii.smRadius,
                        child: Stack(
                          children: <Widget>[
                            Image.file(
                              File(_fotoBukti!.path),
                              width: double.infinity,
                              height: 180,
                              fit: BoxFit.cover,
                            ),
                            Positioned(
                              top: 8,
                              right: 8,
                              child: Material(
                                color: AppColors.dangerText,
                                borderRadius: AppRadii.smRadius,
                                child: IconButton(
                                  tooltip: 'Hapus foto',
                                  onPressed: () =>
                                      setState(() => _fotoBukti = null),
                                  icon: const Icon(
                                    LucideIcons.trash2,
                                    size: 18,
                                    color: AppColors.surface,
                                  ),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                      const SizedBox(height: AppSpacing.xs),
                      Text(
                        '${_fotoBukti!.fileName} (${AppFormatters.fileSize(_fotoBukti!.sizeBytes)})',
                        style: AppTypography.tabular(AppTypography.caption),
                      ),
                      const SizedBox(height: AppSpacing.sm),
                    ],

                    AppButton(
                      label: _fotoBukti == null
                          ? 'Pilih / Ambil Foto Bukti'
                          : 'Ganti Foto Bukti',
                      icon: LucideIcons.camera,
                      variant: AppButtonVariant.outline,
                      onPressed: _isSubmitting ? null : _pickPhoto,
                    ),
                    const SizedBox(height: AppSpacing.xl),

                    AppButton(
                      label: 'Kirim Pengaduan',
                      icon: LucideIcons.send,
                      variant: AppButtonVariant.primary,
                      isLoading: _isSubmitting,
                      onPressed: _submit,
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: AppSpacing.xl),
          ],
        ),
      ),
    );
  }
}

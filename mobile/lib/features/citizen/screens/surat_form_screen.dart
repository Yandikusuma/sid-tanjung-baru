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
import '../models/village_models.dart';
import '../services/village_api_service.dart';

/// Formulir Pengajuan Surat Administrasi Warga (UC-06).
class SuratFormScreen extends StatefulWidget {
  const SuratFormScreen({super.key, required this.jenisSurat});

  final JenisSuratModel jenisSurat;

  @override
  State<SuratFormScreen> createState() => _SuratFormScreenState();
}

class _SuratFormScreenState extends State<SuratFormScreen> {
  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();
  final TextEditingController _keperluanController = TextEditingController();

  final Map<int, PickedUploadFile> _requirementFiles =
      <int, PickedUploadFile>{};
  final List<PickedUploadFile> _extraFiles = <PickedUploadFile>[];

  bool _isSubmitting = false;
  String? _generalError;
  Map<String, List<String>> _fieldErrors = const <String, List<String>>{};

  @override
  void dispose() {
    _keperluanController.dispose();
    super.dispose();
  }

  int get _totalFilesCount => _requirementFiles.length + _extraFiles.length;

  List<PickedUploadFile> get _allFiles => <PickedUploadFile>[
        ..._requirementFiles.entries.map((e) => e.value),
        ..._extraFiles,
      ];

  Future<void> _pickForRequirement(int index, String label) async {
    if (!_requirementFiles.containsKey(index) && _totalFilesCount >= 6) {
      AppToast.showError(context, 'Maksimal 6 berkas lampiran per pengajuan.');
      return;
    }

    final PickedUploadFile? picked = await FilePickHelper.showPickerSheet(
      context,
      title: 'Unggah $label',
      allowPdf: true,
      requirementLabel: label,
    );
    if (picked == null || !mounted) return;
    setState(() {
      _requirementFiles[index] = picked.copyWith(label: label);
    });
  }

  Future<void> _pickExtraFile() async {
    if (_totalFilesCount >= 6) {
      AppToast.showError(context, 'Maksimal 6 berkas lampiran per pengajuan.');
      return;
    }

    final PickedUploadFile? picked = await FilePickHelper.showPickerSheet(
      context,
      title: 'Tambah Berkas Pendukung',
      allowPdf: true,
      requirementLabel: 'Berkas Pendukung ${_extraFiles.length + 1}',
    );
    if (picked == null || !mounted) return;
    setState(() {
      _extraFiles.add(picked);
    });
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
      final PengajuanSuratModel created =
          await context.read<VillageApiService>().submitSurat(
                jenisSuratId: widget.jenisSurat.id,
                keperluan: _keperluanController.text,
                attachments: _allFiles,
              );
      if (!mounted) return;
      AppToast.showSuccess(
        context,
        'Pengajuan ${created.kodePengajuan} berhasil dikirim untuk verifikasi Staf Desa.',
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
        _generalError = 'Gagal mengirim pengajuan surat. Silakan coba kembali.';
      });
    }
  }

  String? _fieldError(String key) {
    final List<String>? list = _fieldErrors[key];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  @override
  Widget build(BuildContext context) {
    final JenisSuratModel jenis = widget.jenisSurat;

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: Text('Ajukan ${jenis.kode}'),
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
            // Info Jenis Surat & Daftar Persyaratan
            AppCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Row(
                    children: <Widget>[
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 10,
                          vertical: 5,
                        ),
                        decoration: const BoxDecoration(
                          color: AppColors.primary,
                          borderRadius: AppRadii.smRadius,
                        ),
                        child: Text(
                          jenis.kode,
                          style: AppTypography.tabular(
                            AppTypography.caption.copyWith(
                              color: AppColors.textOnPrimary,
                              fontWeight: FontWeight.w700,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: AppSpacing.sm),
                      Expanded(
                        child: Text(
                          'Estimasi ${jenis.estimasiHari} hari kerja',
                          style: AppTypography.caption,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: AppSpacing.sm),
                  Text(jenis.nama, style: AppTypography.sectionTitle),
                  if (jenis.deskripsi != null &&
                      jenis.deskripsi!.trim().isNotEmpty) ...<Widget>[
                    const SizedBox(height: AppSpacing.xs),
                    Text(
                      jenis.deskripsi!.trim(),
                      style: AppTypography.bodySecondary,
                    ),
                  ],
                  if (jenis.syaratLampiran.isNotEmpty) ...<Widget>[
                    const SizedBox(height: AppSpacing.md),
                    Container(
                      width: double.infinity,
                      padding: const EdgeInsets.all(AppSpacing.md),
                      decoration: BoxDecoration(
                        color: AppColors.mutedSurface,
                        borderRadius: AppRadii.smRadius,
                        border: Border.all(color: AppColors.border),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          const Text(
                            'Persyaratan Berkas',
                            style: AppTypography.label,
                          ),
                          const SizedBox(height: AppSpacing.xs),
                          ...jenis.syaratLampiran.map(
                            (item) => Padding(
                              padding: const EdgeInsets.only(top: 4),
                              child: Row(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: <Widget>[
                                  const Padding(
                                    padding: EdgeInsets.only(top: 2),
                                    child: Icon(
                                      LucideIcons.check,
                                      size: 14,
                                      color: AppColors.secondary,
                                    ),
                                  ),
                                  const SizedBox(width: 6),
                                  Expanded(
                                    child: Text(
                                      item,
                                      style: AppTypography.caption.copyWith(
                                        color: AppColors.textPrimary,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ],
              ),
            ),
            const SizedBox(height: AppSpacing.md),

            if (_generalError != null) ...<Widget>[
              AppErrorState(
                title: 'Pengajuan Belum Terkirim',
                message: _generalError!,
              ),
              const SizedBox(height: AppSpacing.md),
            ],

            // Formulir Keperluan & Lampiran
            AppCard(
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: <Widget>[
                    AppTextField(
                      key: const Key('surat_keperluan_field'),
                      label: 'Keperluan Pengajuan Surat',
                      controller: _keperluanController,
                      isRequired: true,
                      maxLines: 4,
                      hintText:
                          'Jelaskan keperluan surat secara singkat dan jelas (mis. persyaratan pengajuan kredit usaha / pendaftaran sekolah)...',
                      errorText: _fieldError('keperluan'),
                      validator: (value) {
                        final String text = (value ?? '').trim();
                        if (text.isEmpty) {
                          return 'Keperluan pengajuan surat wajib diisi.';
                        }
                        if (text.length < 5) {
                          return 'Keperluan surat minimal 5 karakter.';
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: AppSpacing.lg),
                    Row(
                      children: <Widget>[
                        const Expanded(
                          child: Text(
                            'Unggah Berkas Persyaratan',
                            style: AppTypography.label,
                          ),
                        ),
                        Text(
                          '$_totalFilesCount / 6 berkas',
                          style: AppTypography.tabular(AppTypography.caption),
                        ),
                      ],
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Format JPG, PNG, atau PDF dengan ukuran maksimal 5 MB per berkas.',
                      style: AppTypography.caption,
                    ),
                    const SizedBox(height: AppSpacing.md),

                    // Slot Lampiran Dinamis Berdasarkan Syarat Jenis Surat
                    ...jenis.syaratLampiran.asMap().entries.map((entry) {
                      final int idx = entry.key;
                      final String reqLabel = entry.value;
                      final PickedUploadFile? attached = _requirementFiles[idx];
                      return Padding(
                        padding: const EdgeInsets.only(bottom: AppSpacing.sm),
                        child: _AttachmentSlotTile(
                          label: reqLabel,
                          file: attached,
                          onPick: () => _pickForRequirement(idx, reqLabel),
                          onRemove: attached == null
                              ? null
                              : () => setState(
                                    () => _requirementFiles.remove(idx),
                                  ),
                        ),
                      );
                    }),

                    // Berkas Tambahan
                    ..._extraFiles.asMap().entries.map((entry) {
                      final int idx = entry.key;
                      final PickedUploadFile file = entry.value;
                      return Padding(
                        padding: const EdgeInsets.only(bottom: AppSpacing.sm),
                        child: _AttachmentSlotTile(
                          label: file.label ?? 'Berkas Tambahan',
                          file: file,
                          onPick: () async {
                            final PickedUploadFile? replacement =
                                await FilePickHelper.showPickerSheet(
                              context,
                              title: 'Ganti Berkas Pendukung',
                              allowPdf: true,
                              requirementLabel: file.label,
                            );
                            if (replacement == null || !mounted) return;
                            setState(() => _extraFiles[idx] = replacement);
                          },
                          onRemove: () =>
                              setState(() => _extraFiles.removeAt(idx)),
                        ),
                      );
                    }),

                    if (_totalFilesCount < 6)
                      AppButton(
                        label: 'Tambah Berkas Pendukung',
                        icon: LucideIcons.paperclip,
                        variant: AppButtonVariant.outline,
                        onPressed: _isSubmitting ? null : _pickExtraFile,
                      ),
                    const SizedBox(height: AppSpacing.xl),
                    AppButton(
                      key: const Key('surat_submit_button'),
                      label: 'Kirim Pengajuan Surat',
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

class _AttachmentSlotTile extends StatelessWidget {
  const _AttachmentSlotTile({
    required this.label,
    required this.file,
    required this.onPick,
    this.onRemove,
  });

  final String label;
  final PickedUploadFile? file;
  final VoidCallback onPick;
  final VoidCallback? onRemove;

  @override
  Widget build(BuildContext context) {
    final bool hasFile = file != null;
    return Container(
      padding: const EdgeInsets.all(AppSpacing.md),
      decoration: BoxDecoration(
        color: hasFile
            ? AppColors.successBg.withValues(alpha: 0.55)
            : AppColors.background,
        borderRadius: AppRadii.smRadius,
        border: Border.all(
          color: hasFile ? AppColors.secondary : AppColors.border,
        ),
      ),
      child: Row(
        children: <Widget>[
          Icon(
            hasFile
                ? (file!.isImage ? LucideIcons.image : LucideIcons.fileText)
                : LucideIcons.upload,
            size: 18,
            color: hasFile ? AppColors.successText : AppColors.earthFiber,
          ),
          const SizedBox(width: AppSpacing.sm),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Text(
                  label,
                  style: AppTypography.label.copyWith(fontSize: 13),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                ),
                const SizedBox(height: 2),
                Text(
                  hasFile
                      ? '${file!.fileName} (${AppFormatters.fileSize(file!.sizeBytes)})'
                      : 'Belum diunggah • Ketuk tombol Pilih',
                  style: AppTypography.tabular(AppTypography.caption),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          const SizedBox(width: AppSpacing.xs),
          TextButton(
            onPressed: onPick,
            child: Text(
              hasFile ? 'Ganti' : 'Pilih',
              style: AppTypography.label.copyWith(color: AppColors.primary),
            ),
          ),
          if (onRemove != null)
            IconButton(
              tooltip: 'Hapus berkas',
              onPressed: onRemove,
              icon: const Icon(
                LucideIcons.trash2,
                size: 17,
                color: AppColors.dangerText,
              ),
            ),
        ],
      ),
    );
  }
}

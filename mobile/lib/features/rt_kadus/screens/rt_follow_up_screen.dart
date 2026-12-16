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
import '../../../core/widgets/app_confirm_dialog.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/app_text_field.dart';
import '../../citizen/models/village_models.dart';
import '../../citizen/services/village_api_service.dart';

/// Formulir Tindak Lanjut Lapangan RT / Kepala Dusun (UC-11).
/// Mewajibkan `isi_tanggapan` (min. 5 karakter) serta foto bukti penyelesaian
/// lapangan ketika status `Selesai` dipilih.
class RtFollowUpScreen extends StatefulWidget {
  const RtFollowUpScreen({super.key, required this.pengaduan});

  final PengaduanModel pengaduan;

  @override
  State<RtFollowUpScreen> createState() => _RtFollowUpScreenState();
}

class _RtFollowUpScreenState extends State<RtFollowUpScreen> {
  final GlobalKey<FormState> _formKey = GlobalKey<FormState>();
  final TextEditingController _tanggapanController = TextEditingController();

  String _status = 'diproses';
  PickedUploadFile? _fotoPenyelesaian;
  String? _photoError;
  String? _generalError;
  Map<String, List<String>> _fieldErrors = const <String, List<String>>{};
  bool _isSubmitting = false;

  @override
  void dispose() {
    _tanggapanController.dispose();
    super.dispose();
  }

  String? _fieldError(String key) {
    final List<String>? list = _fieldErrors[key];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  Future<void> _pickProofPhoto() async {
    final PickedUploadFile? picked = await FilePickHelper.showPickerSheet(
      context,
      title: 'Pilih Foto Bukti Lapangan',
      allowPdf: false,
    );
    if (picked == null || !mounted) return;
    setState(() {
      _fotoPenyelesaian = picked;
      _photoError = null;
    });
  }

  Future<void> _submit() async {
    FocusScope.of(context).unfocus();
    setState(() {
      _generalError = null;
      _photoError = null;
      _fieldErrors = const <String, List<String>>{};
    });

    final bool formValid = _formKey.currentState?.validate() ?? false;
    final bool missingRequiredPhoto =
        _status == 'selesai' && _fotoPenyelesaian == null;

    if (missingRequiredPhoto) {
      setState(() {
        _photoError =
            'Foto bukti penyelesaian lapangan wajib diunggah saat menandai pengaduan Selesai.';
      });
    }

    if (!formValid || missingRequiredPhoto) {
      return;
    }

    final bool confirmed = await AppConfirmDialog.show(
      context,
      title: _status == 'selesai'
          ? 'Tandai Pengaduan Selesai?'
          : 'Kirim Pembaruan Tindak Lanjut?',
      message: _status == 'selesai'
          ? 'Status tiket ${widget.pengaduan.kodePengaduan} akan diperbarui menjadi Selesai disertai foto bukti lapangan dan diberitahukan kepada warga serta Staf Desa.'
          : 'Tanggapan progres lapangan Anda akan dicatat dan diberitahukan kepada pelapor serta Staf Desa.',
      confirmLabel: 'Ya, Kirim Laporan',
      cancelLabel: 'Batal',
      icon: LucideIcons.send,
    );

    if (!confirmed || !mounted) return;

    setState(() => _isSubmitting = true);
    try {
      final PengaduanModel updated =
          await context.read<VillageApiService>().submitRtFollowUp(
                pengaduanId: widget.pengaduan.id,
                status: _status,
                isiTanggapan: _tanggapanController.text,
                fotoPenyelesaian: _fotoPenyelesaian,
              );
      if (!mounted) return;
      AppToast.showSuccess(
        context,
        'Laporan tindak lanjut lapangan berhasil disimpan.',
      );
      Navigator.of(context).pop(updated);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _isSubmitting = false;
        _generalError = e.message;
        _fieldErrors = e.fieldErrors;
        _photoError =
            _fieldError('foto_penyelesaian') ?? _fieldError('foto_bukti');
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isSubmitting = false;
        _generalError =
            'Gagal menyimpan laporan tindak lanjut. Silakan coba kembali.';
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final bool isSelesai = _status == 'selesai';

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Tindak Lanjut Lapangan'),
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
            // Ringkasan Tiket
            AppCard(
              backgroundColor: AppColors.mutedSurface,
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Text(
                    widget.pengaduan.kodePengaduan,
                    style: AppTypography.tabular(
                      AppTypography.caption.copyWith(
                        color: AppColors.primary,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(widget.pengaduan.judul, style: AppTypography.cardTitle),
                  const SizedBox(height: 4),
                  Text(
                    widget.pengaduan.lokasiLengkap,
                    style: AppTypography.caption,
                  ),
                ],
              ),
            ),
            const SizedBox(height: AppSpacing.md),

            if (_generalError != null) ...<Widget>[
              AppErrorState(
                title: 'Tindak Lanjut Gagal Disimpan',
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
                    RichText(
                      text: const TextSpan(
                        text: 'Status Tindak Lanjut',
                        style: AppTypography.label,
                        children: <InlineSpan>[
                          TextSpan(
                            text: ' *',
                            style: TextStyle(color: AppColors.dangerText),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: AppSpacing.sm),
                    Row(
                      children: <Widget>[
                        Expanded(
                          child: _StatusOptionCard(
                            key: const Key('rt_status_diproses'),
                            label: 'Sedang Diproses',
                            description: 'Penanganan berlangsung',
                            icon: LucideIcons.wrench,
                            selected: _status == 'diproses',
                            onTap: () {
                              setState(() {
                                _status = 'diproses';
                                _photoError = null;
                              });
                            },
                          ),
                        ),
                        const SizedBox(width: AppSpacing.sm),
                        Expanded(
                          child: _StatusOptionCard(
                            key: const Key('rt_status_selesai'),
                            label: 'Selesai',
                            description: 'Wajib foto bukti',
                            icon: LucideIcons.circleCheck,
                            selected: _status == 'selesai',
                            onTap: () {
                              setState(() {
                                _status = 'selesai';
                              });
                            },
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: AppSpacing.lg),

                    AppTextField(
                      key: const Key('rt_tanggapan_field'),
                      label: 'Catatan / Laporan Hasil Lapangan',
                      controller: _tanggapanController,
                      isRequired: true,
                      maxLines: 4,
                      hintText: isSelesai
                          ? 'Jelaskan tindakan penyelesaian yang telah dilakukan di lokasi...'
                          : 'Jelaskan langkah pemeriksaan atau proses penanganan yang sedang berjalan...',
                      errorText: _fieldError('isi_tanggapan'),
                      validator: (value) {
                        final String text = (value ?? '').trim();
                        if (text.isEmpty) {
                          return 'Catatan tindak lanjut lapangan wajib diisi.';
                        }
                        if (text.length < 5) {
                          return 'Catatan tindak lanjut minimal 5 karakter.';
                        }
                        return null;
                      },
                    ),
                    const SizedBox(height: AppSpacing.lg),

                    RichText(
                      text: TextSpan(
                        text: isSelesai
                            ? 'Foto Bukti Penyelesaian Lapangan'
                            : 'Foto Dokumentasi Lapangan (Opsional)',
                        style: AppTypography.label,
                        children: isSelesai
                            ? const <InlineSpan>[
                                TextSpan(
                                  text: ' * (Wajib)',
                                  style: TextStyle(color: AppColors.dangerText),
                                ),
                              ]
                            : const <InlineSpan>[],
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Unggah foto kondisi setelah penanganan berformat JPG atau PNG (maks. 5 MB).',
                      style: AppTypography.caption,
                    ),
                    const SizedBox(height: AppSpacing.sm),

                    if (_fotoPenyelesaian != null) ...<Widget>[
                      ClipRRect(
                        borderRadius: AppRadii.smRadius,
                        child: Stack(
                          children: <Widget>[
                            Image.file(
                              File(_fotoPenyelesaian!.path),
                              width: double.infinity,
                              height: 190,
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
                                  onPressed: () => setState(
                                    () => _fotoPenyelesaian = null,
                                  ),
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
                        '${_fotoPenyelesaian!.fileName} (${AppFormatters.fileSize(_fotoPenyelesaian!.sizeBytes)})',
                        style: AppTypography.tabular(AppTypography.caption),
                      ),
                      const SizedBox(height: AppSpacing.sm),
                    ],

                    if (_photoError != null &&
                        _photoError!.isNotEmpty) ...<Widget>[
                      Container(
                        key: const Key('rt_photo_error_banner'),
                        padding: const EdgeInsets.all(AppSpacing.md),
                        margin: const EdgeInsets.only(bottom: AppSpacing.sm),
                        decoration: BoxDecoration(
                          color: AppColors.dangerBg,
                          borderRadius: AppRadii.smRadius,
                          border: Border.all(
                            color: AppColors.dangerText.withValues(alpha: 0.3),
                          ),
                        ),
                        child: Row(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: <Widget>[
                            const Padding(
                              padding: EdgeInsets.only(top: 1),
                              child: Icon(
                                LucideIcons.circleAlert,
                                size: 16,
                                color: AppColors.dangerText,
                              ),
                            ),
                            const SizedBox(width: AppSpacing.sm),
                            Expanded(
                              child: Text(
                                _photoError!,
                                style: AppTypography.caption.copyWith(
                                  color: AppColors.dangerText,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],

                    AppButton(
                      label: _fotoPenyelesaian == null
                          ? 'Ambil / Pilih Foto Bukti'
                          : 'Ganti Foto Bukti',
                      icon: LucideIcons.camera,
                      variant: AppButtonVariant.outline,
                      onPressed: _isSubmitting ? null : _pickProofPhoto,
                    ),
                    const SizedBox(height: AppSpacing.xl),

                    AppButton(
                      key: const Key('rt_followup_submit_button'),
                      label: isSelesai
                          ? 'Simpan & Tandai Selesai'
                          : 'Kirim Laporan Progres',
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

class _StatusOptionCard extends StatelessWidget {
  const _StatusOptionCard({
    super.key,
    required this.label,
    required this.description,
    required this.icon,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final String description;
  final IconData icon;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: AppRadii.smRadius,
      child: Container(
        constraints: const BoxConstraints(minHeight: 74),
        padding: const EdgeInsets.all(AppSpacing.md),
        decoration: BoxDecoration(
          color: selected
              ? AppColors.successBg.withValues(alpha: 0.75)
              : AppColors.background,
          borderRadius: AppRadii.smRadius,
          border: Border.all(
            color: selected ? AppColors.primary : AppColors.border,
            width: selected ? 1.5 : 1,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Icon(
              icon,
              size: 18,
              color: selected ? AppColors.primary : AppColors.earthFiber,
            ),
            const SizedBox(height: AppSpacing.xs),
            Text(
              label,
              style: AppTypography.label.copyWith(
                color: selected ? AppColors.primary : AppColors.textPrimary,
              ),
            ),
            Text(
              description,
              style: AppTypography.caption.copyWith(fontSize: 11),
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }
}

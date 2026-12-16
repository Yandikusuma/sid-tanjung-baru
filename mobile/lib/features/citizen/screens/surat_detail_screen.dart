import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/services/file_download_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/file_pick_helper.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/app_button.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/app_status_badge.dart';
import '../../../core/widgets/app_text_field.dart';
import '../../../core/widgets/auth_network_image.dart';
import '../../auth/widgets/server_settings_sheet.dart';
import '../models/village_models.dart';
import '../services/village_api_service.dart';
import 'surat_qr_fast_print_screen.dart';

/// Halaman Detail & Pelacakan Pengajuan Surat Warga (UC-07).
/// Mendukung perbaikan berkas (`perlu_perbaikan`), unduh PDF resmi (`disetujui`),
/// serta tampilan Kartu QR Cetak Cepat Kantor Desa.
class SuratDetailScreen extends StatefulWidget {
  const SuratDetailScreen({
    super.key,
    required this.suratId,
    this.initialSummary,
  });

  final int suratId;
  final PengajuanSuratModel? initialSummary;

  @override
  State<SuratDetailScreen> createState() => _SuratDetailScreenState();
}

class _SuratDetailScreenState extends State<SuratDetailScreen> {
  PengajuanSuratModel? _surat;
  bool _isLoading = true;
  bool _isDownloadingPdf = false;
  bool _isSubmittingRepair = false;
  int? _openingAttachmentId;
  String? _error;
  bool _isConnectionError = false;

  final TextEditingController _repairKeperluanController =
      TextEditingController();
  final List<PickedUploadFile> _repairFiles = <PickedUploadFile>[];

  @override
  void initState() {
    super.initState();
    _surat = widget.initialSummary;
    _load();
  }

  @override
  void dispose() {
    _repairKeperluanController.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _isLoading = _surat == null;
      _error = null;
      _isConnectionError = false;
    });

    try {
      final PengajuanSuratModel detail = await context
          .read<VillageApiService>()
          .fetchMySuratDetail(widget.suratId);
      if (!mounted) return;
      _repairKeperluanController.text = detail.keperluan;
      setState(() {
        _surat = detail;
        _isLoading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _error = e.message;
        _isConnectionError = e.isConnectionError;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _error = 'Gagal memuat detail pengajuan surat.';
      });
    }
  }

  Future<void> _downloadPdf() async {
    final PengajuanSuratModel? s = _surat;
    if (s == null || _isDownloadingPdf) return;

    setState(() => _isDownloadingPdf = true);
    try {
      final FileDownloadService downloader =
          context.read<FileDownloadService>();
      final FileDownloadResult res = await downloader.downloadAndOpenLetterPdf(
        suratId: s.id,
        kodePengajuan: s.kodePengajuan,
      );
      if (!mounted) return;
      if (res.opened) {
        AppToast.showSuccess(context, res.message);
      } else {
        AppToast.showInfo(context, res.message);
      }
    } on ApiException catch (e) {
      if (!mounted) return;
      AppToast.showError(context, e.message);
    } catch (_) {
      if (!mounted) return;
      AppToast.showError(context, 'Gagal mengunduh dokumen PDF surat resmi.');
    } finally {
      if (mounted) setState(() => _isDownloadingPdf = false);
    }
  }

  Future<void> _openAttachment(LampiranSuratModel item) async {
    if (item.isImage) {
      showDialog<void>(
        context: context,
        builder: (ctx) => Dialog(
          child: Padding(
            padding: const EdgeInsets.all(AppSpacing.md),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    Expanded(
                      child: Text(
                        item.namaSyarat,
                        style: AppTypography.cardTitle,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                    IconButton(
                      tooltip: 'Tutup',
                      onPressed: () => Navigator.of(ctx).pop(),
                      icon: const Icon(LucideIcons.x, size: 18),
                    ),
                  ],
                ),
                const SizedBox(height: AppSpacing.sm),
                AuthNetworkImage(
                  url: item.url,
                  requiresAuth: true,
                  height: 300,
                  fit: BoxFit.contain,
                  previewTitle: item.namaSyarat,
                ),
              ],
            ),
          ),
        ),
      );
      return;
    }

    setState(() => _openingAttachmentId = item.id);
    try {
      final FileDownloadResult res = await context
          .read<FileDownloadService>()
          .downloadAndOpenPrivateFile(
            url: item.url,
            fileName: item.namaFileAsli,
            mimeType: item.mimeType,
          );
      if (!mounted) return;
      if (res.opened) {
        AppToast.showSuccess(context, res.message);
      } else {
        AppToast.showInfo(context, res.message);
      }
    } on ApiException catch (e) {
      if (!mounted) return;
      AppToast.showError(context, e.message);
    } catch (_) {
      if (!mounted) return;
      AppToast.showError(context, 'Gagal membuka berkas lampiran.');
    } finally {
      if (mounted) setState(() => _openingAttachmentId = null);
    }
  }

  Future<void> _pickRepairFile() async {
    if (_repairFiles.length >= 6) {
      AppToast.showError(context, 'Maksimal 6 berkas perbaikan.');
      return;
    }
    final PickedUploadFile? picked = await FilePickHelper.showPickerSheet(
      context,
      title: 'Pilih Berkas Perbaikan',
      allowPdf: true,
      requirementLabel: 'Perbaikan Berkas ${_repairFiles.length + 1}',
    );
    if (picked == null || !mounted) return;
    setState(() => _repairFiles.add(picked));
  }

  Future<void> _submitRepair() async {
    final PengajuanSuratModel? s = _surat;
    if (s == null || _isSubmittingRepair) return;

    final String keperluan = _repairKeperluanController.text.trim();
    if (keperluan.isEmpty && _repairFiles.isEmpty) {
      AppToast.showError(
        context,
        'Unggah berkas perbaikan atau perbarui keterangan keperluan terlebih dahulu.',
      );
      return;
    }

    setState(() => _isSubmittingRepair = true);
    try {
      await context.read<VillageApiService>().submitSuratRepair(
            suratId: s.id,
            keperluan: keperluan.isNotEmpty ? keperluan : null,
            attachments: _repairFiles,
          );
      if (!mounted) return;
      _repairFiles.clear();
      AppToast.showSuccess(
        context,
        'Perbaikan berhasil dikirim ulang. Status kembali Menunggu Verifikasi.',
      );
      await _load();
    } on ApiException catch (e) {
      if (!mounted) return;
      AppToast.showError(context, e.message);
    } catch (_) {
      if (!mounted) return;
      AppToast.showError(context, 'Gagal mengirim perbaikan berkas.');
    } finally {
      if (mounted) setState(() => _isSubmittingRepair = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Detail Pengajuan Surat'),
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.of(context).pop(),
          icon: const Icon(LucideIcons.arrowLeft, size: 20),
        ),
      ),
      body: SafeArea(
        top: false,
        bottom: true,
        child: RefreshIndicator(
          color: AppColors.primary,
          onRefresh: _load,
          child: _buildBody(),
        ),
      ),
    );
  }

  Widget _buildBody() {
    if (_isLoading) {
      return ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: const <Widget>[
          AppCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                AppLoadingSkeleton(width: 140, height: 18),
                SizedBox(height: AppSpacing.sm),
                AppLoadingSkeleton(height: 22),
                SizedBox(height: AppSpacing.md),
                AppLoadingSkeleton(height: 44),
              ],
            ),
          ),
          SizedBox(height: AppSpacing.md),
          AppCard(child: AppLoadingSkeleton(height: 120)),
        ],
      );
    }

    if (_error != null && _surat == null) {
      return ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: <Widget>[
          AppErrorState(
            title: 'Detail Surat Tidak Dapat Dimuat',
            message: _error!,
            onRetry: _load,
            onOpenServerSettings: _isConnectionError
                ? () => ServerSettingsSheet.show(context)
                : null,
          ),
        ],
      );
    }

    final PengajuanSuratModel s = _surat!;

    return ListView(
      padding: EdgeInsets.fromLTRB(
        AppSpacing.lg,
        AppSpacing.lg,
        AppSpacing.lg,
        MediaQuery.paddingOf(context).bottom + 24,
      ),
      children: <Widget>[
        // Kartu Ringkasan Status Surat
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              Row(
                children: <Widget>[
                  Expanded(
                    child: Text(
                      s.kodePengajuan,
                      style: AppTypography.tabular(
                        AppTypography.caption.copyWith(
                          color: AppColors.primary,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ),
                  ),
                  AppStatusBadge(status: s.status),
                ],
              ),
              const SizedBox(height: AppSpacing.sm),
              Text(s.jenisSuratNama, style: AppTypography.sectionTitle),
              if (s.nomorSurat != null && s.nomorSurat!.isNotEmpty) ...<Widget>[
                const SizedBox(height: 4),
                Text(
                  'No. Surat: ${s.nomorSurat}',
                  style: AppTypography.tabular(
                    AppTypography.label.copyWith(color: AppColors.secondary),
                  ),
                ),
              ],
              const SizedBox(height: AppSpacing.md),
              const Divider(),
              const SizedBox(height: AppSpacing.md),
              Text('Keperluan', style: AppTypography.caption),
              const SizedBox(height: 2),
              Text(s.keperluan, style: AppTypography.body),
              const SizedBox(height: AppSpacing.md),
              Row(
                children: <Widget>[
                  Expanded(
                    child: Text(
                      'Diajukan: ${AppFormatters.dateTime(s.createdAt)}',
                      style: AppTypography.tabular(AppTypography.caption),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.md),

        // Aksi Utama bila Surat DISETUJUI (PDF Resmi + QR Cetak Kantor Desa)
        if (s.isApproved) ...<Widget>[
          AppCard(
            borderColor: AppColors.successText.withValues(alpha: 0.3),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: <Widget>[
                Row(
                  children: <Widget>[
                    const Icon(
                      LucideIcons.circleCheck,
                      size: 20,
                      color: AppColors.successText,
                    ),
                    const SizedBox(width: AppSpacing.sm),
                    Expanded(
                      child: Text(
                        'Surat Resmi Telah Diterbitkan',
                        style: AppTypography.cardTitle.copyWith(
                          color: AppColors.successText,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: AppSpacing.xs),
                Text(
                  'Anda dapat mengunduh berkas PDF resmi atau menampilkan QR Cetak Cepat di loket kantor desa.',
                  style: AppTypography.caption,
                ),
                const SizedBox(height: AppSpacing.lg),
                AppButton(
                  key: const Key('surat_download_pdf_button'),
                  label: 'Unduh Dokumen PDF Resmi',
                  icon: LucideIcons.download,
                  variant: AppButtonVariant.primary,
                  isLoading: _isDownloadingPdf,
                  onPressed: _downloadPdf,
                ),
                const SizedBox(height: AppSpacing.sm),
                AppButton(
                  key: const Key('surat_show_qr_button'),
                  label: 'Tampilkan QR Cetak Kantor Desa',
                  icon: LucideIcons.qrCode,
                  variant: AppButtonVariant.outline,
                  onPressed: () {
                    Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => SuratQrFastPrintScreen(surat: s),
                      ),
                    );
                  },
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.md),
        ],

        // Panel Perbaikan bila status PERLU_PERBAIKAN
        if (s.needsRepair) ...<Widget>[
          Container(
            padding: const EdgeInsets.all(AppSpacing.lg),
            decoration: BoxDecoration(
              color: AppColors.warningBg,
              borderRadius: AppRadii.mdRadius,
              border: Border.all(
                color: AppColors.warningText.withValues(alpha: 0.35),
              ),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: <Widget>[
                Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    const Padding(
                      padding: EdgeInsets.only(top: 2),
                      child: Icon(
                        LucideIcons.triangleAlert,
                        size: 20,
                        color: AppColors.warningText,
                      ),
                    ),
                    const SizedBox(width: AppSpacing.sm),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            'Perlu Perbaikan dari Staf Desa',
                            style: AppTypography.cardTitle.copyWith(
                              color: AppColors.warningText,
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            (s.catatanStaf != null &&
                                    s.catatanStaf!.trim().isNotEmpty)
                                ? s.catatanStaf!.trim()
                                : 'Mohon periksa kelengkapan berkas dan kirim ulang perbaikan.',
                            style: AppTypography.body.copyWith(
                              fontSize: 13,
                              color: AppColors.warningText,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: AppSpacing.lg),
                AppTextField(
                  label: 'Perbarui Keterangan Keperluan (Opsional)',
                  controller: _repairKeperluanController,
                  maxLines: 3,
                ),
                const SizedBox(height: AppSpacing.md),
                if (_repairFiles.isNotEmpty) ...<Widget>[
                  ..._repairFiles.asMap().entries.map((entry) {
                    final PickedUploadFile file = entry.value;
                    return Container(
                      margin: const EdgeInsets.only(bottom: AppSpacing.xs),
                      padding: const EdgeInsets.symmetric(
                        horizontal: AppSpacing.md,
                        vertical: AppSpacing.sm,
                      ),
                      decoration: BoxDecoration(
                        color: AppColors.surface,
                        borderRadius: AppRadii.smRadius,
                        border: Border.all(color: AppColors.border),
                      ),
                      child: Row(
                        children: <Widget>[
                          const Icon(
                            LucideIcons.paperclip,
                            size: 16,
                            color: AppColors.primary,
                          ),
                          const SizedBox(width: AppSpacing.sm),
                          Expanded(
                            child: Text(
                              '${file.fileName} (${AppFormatters.fileSize(file.sizeBytes)})',
                              style: AppTypography.caption.copyWith(
                                color: AppColors.textPrimary,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          IconButton(
                            tooltip: 'Hapus berkas',
                            onPressed: () =>
                                setState(() => _repairFiles.removeAt(entry.key)),
                            icon: const Icon(
                              LucideIcons.trash2,
                              size: 16,
                              color: AppColors.dangerText,
                            ),
                          ),
                        ],
                      ),
                    );
                  }),
                  const SizedBox(height: AppSpacing.sm),
                ],
                AppButton(
                  label: 'Unggah Ulang Berkas Perbaikan',
                  icon: LucideIcons.upload,
                  variant: AppButtonVariant.outline,
                  onPressed: _isSubmittingRepair ? null : _pickRepairFile,
                ),
                const SizedBox(height: AppSpacing.sm),
                AppButton(
                  label: 'Kirim Perbaikan ke Staf Desa',
                  icon: LucideIcons.send,
                  variant: AppButtonVariant.primary,
                  isLoading: _isSubmittingRepair,
                  onPressed: _submitRepair,
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.md),
        ],

        // Catatan Penolakan bila DITOLAK
        if (s.isRejected) ...<Widget>[
          Container(
            padding: const EdgeInsets.all(AppSpacing.lg),
            decoration: BoxDecoration(
              color: AppColors.dangerBg,
              borderRadius: AppRadii.mdRadius,
              border: Border.all(
                color: AppColors.dangerText.withValues(alpha: 0.3),
              ),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                const Icon(
                  LucideIcons.circleX,
                  size: 20,
                  color: AppColors.dangerText,
                ),
                const SizedBox(width: AppSpacing.sm),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        'Alasan Penolakan',
                        style: AppTypography.cardTitle.copyWith(
                          color: AppColors.dangerText,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        s.catatanKades ??
                            s.catatanStaf ??
                            'Pengajuan tidak dapat disetujui.',
                        style: AppTypography.body.copyWith(
                          fontSize: 13,
                          color: AppColors.dangerText,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.md),
        ],

        // Daftar Lampiran Berkas Privat
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              const Text('Berkas Lampiran', style: AppTypography.cardTitle),
              const SizedBox(height: AppSpacing.sm),
              if (s.lampiran.isEmpty)
                Text(
                  'Tidak ada berkas lampiran terunggah.',
                  style: AppTypography.caption,
                )
              else
                ...s.lampiran.map(
                  (item) => Padding(
                    padding: const EdgeInsets.only(top: AppSpacing.sm),
                    child: Material(
                      color: AppColors.background,
                      shape: const RoundedRectangleBorder(
                        borderRadius: AppRadii.smRadius,
                        side: BorderSide(color: AppColors.border, width: 1),
                      ),
                      clipBehavior: Clip.antiAlias,
                      child: ListTile(
                        dense: true,
                        leading: Icon(
                          item.isImage
                              ? LucideIcons.image
                              : LucideIcons.fileText,
                          size: 18,
                          color: AppColors.primary,
                        ),
                        title: Text(
                          item.namaSyarat,
                          style: AppTypography.label,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        subtitle: Text(
                          '${item.namaFileAsli} • ${AppFormatters.fileSize(item.ukuranByte)}',
                          style: AppTypography.tabular(AppTypography.caption),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        trailing: _openingAttachmentId == item.id
                            ? const SizedBox(
                                width: 18,
                                height: 18,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: AppColors.primary,
                                ),
                              )
                            : const Icon(
                                LucideIcons.externalLink,
                                size: 16,
                                color: AppColors.primary,
                              ),
                        onTap: _openingAttachmentId != null
                            ? null
                            : () => _openAttachment(item),
                      ),
                    ),
                  ),
                ),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.md),

        // Timeline Riwayat Status Surat
        AppCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: <Widget>[
              const Text('Riwayat Proses Surat', style: AppTypography.cardTitle),
              const SizedBox(height: AppSpacing.md),
              if (s.riwayatStatus.isEmpty)
                Text(
                  'Belum ada riwayat perubahan status.',
                  style: AppTypography.caption,
                )
              else
                ...s.riwayatStatus.asMap().entries.map((entry) {
                  final bool isLast = entry.key == s.riwayatStatus.length - 1;
                  final RiwayatStatusSuratModel step = entry.value;
                  return IntrinsicHeight(
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: <Widget>[
                        Column(
                          children: <Widget>[
                            Container(
                              width: 12,
                              height: 12,
                              margin: const EdgeInsets.only(top: 4),
                              decoration: BoxDecoration(
                                color: isLast
                                    ? AppColors.primary
                                    : AppColors.secondary,
                                shape: BoxShape.circle,
                              ),
                            ),
                            if (!isLast)
                              Expanded(
                                child: Container(
                                  width: 1.5,
                                  margin:
                                      const EdgeInsets.symmetric(vertical: 4),
                                  color: AppColors.border,
                                ),
                              ),
                          ],
                        ),
                        const SizedBox(width: AppSpacing.md),
                        Expanded(
                          child: Padding(
                            padding: EdgeInsets.only(
                              bottom: isLast ? 0 : AppSpacing.lg,
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: <Widget>[
                                AppStatusBadge(status: step.statusBaru),
                                const SizedBox(height: 4),
                                if (step.catatan != null &&
                                    step.catatan!.trim().isNotEmpty)
                                  Text(
                                    step.catatan!.trim(),
                                    style: AppTypography.body.copyWith(
                                      fontSize: 13,
                                    ),
                                  ),
                                const SizedBox(height: 2),
                                Text(
                                  [
                                    if (step.aktorNama != null &&
                                        step.aktorNama!.isNotEmpty)
                                      step.aktorNama!,
                                    AppFormatters.dateTime(step.createdAt),
                                  ].join(' • '),
                                  style: AppTypography.tabular(
                                    AppTypography.caption,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      ],
                    ),
                  );
                }),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.xl),
      ],
    );
  }
}

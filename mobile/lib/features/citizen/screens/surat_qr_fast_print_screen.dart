import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_status_badge.dart';
import '../models/village_models.dart';

/// Kartu QR Cetak Cepat Kantor Desa (UC-07).
/// Menampilkan QR kontras tinggi (`SIDTB:{qr_token}`) dan kode cetak 6 karakter
/// untuk pencetakan instan di loket pelayanan Desa Tanjung Baru.
class SuratQrFastPrintScreen extends StatelessWidget {
  const SuratQrFastPrintScreen({super.key, required this.surat});

  final PengajuanSuratModel surat;

  @override
  Widget build(BuildContext context) {
    final String qrPayload = (surat.qrPayload != null &&
            surat.qrPayload!.trim().isNotEmpty)
        ? surat.qrPayload!.trim()
        : (surat.qrToken != null && surat.qrToken!.trim().isNotEmpty
            ? 'SIDTB:${surat.qrToken!.trim()}'
            : (surat.kodeCetak ?? surat.kodePengajuan));

    final String kodeCetak = (surat.kodeCetak ?? '-').trim().toUpperCase();
    final String nomorSurat = surat.nomorSurat ?? '-';

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('QR Cetak Kantor Desa'),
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
              constraints: const BoxConstraints(maxWidth: 440),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: <Widget>[
                  AppCard(
                    padding: const EdgeInsets.all(AppSpacing.xl),
                    borderRadius: AppRadii.lgRadius,
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.center,
                      children: <Widget>[
                        const Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: <Widget>[
                            SidMonogram(size: 32),
                            SizedBox(width: AppSpacing.sm),
                            Flexible(
                              child: Text(
                                'Pemerintah Desa Tanjung Baru',
                                style: AppTypography.label,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: AppSpacing.md),
                        Text(
                          surat.jenisSuratNama,
                          style: AppTypography.sectionTitle,
                          textAlign: TextAlign.center,
                        ),
                        const SizedBox(height: AppSpacing.xs),
                        Text(
                          nomorSurat,
                          key: const Key('qr_fast_print_nomor_surat'),
                          style: AppTypography.tabular(AppTypography.caption),
                          textAlign: TextAlign.center,
                        ),
                        const SizedBox(height: AppSpacing.sm),
                        const AppStatusBadge(status: 'disetujui'),
                        const SizedBox(height: AppSpacing.xl),

                        // Wadah QR Putih Murni Kontras Tinggi agar mudah dipindai
                        Container(
                          padding: const EdgeInsets.all(AppSpacing.lg),
                          decoration: BoxDecoration(
                            color: const Color(0xFFFFFFFF),
                            borderRadius: AppRadii.lgRadius,
                            border: Border.all(
                              color: AppColors.border,
                              width: 1.5,
                            ),
                          ),
                          child: QrImageView(
                            key: const Key('qr_fast_print_image'),
                            data: qrPayload,
                            version: QrVersions.auto,
                            size: 200,
                            backgroundColor: const Color(0xFFFFFFFF),
                            eyeStyle: const QrEyeStyle(
                              eyeShape: QrEyeShape.square,
                              color: AppColors.textPrimary,
                            ),
                            dataModuleStyle: const QrDataModuleStyle(
                              dataModuleShape: QrDataModuleShape.square,
                              color: AppColors.textPrimary,
                            ),
                          ),
                        ),
                        const SizedBox(height: AppSpacing.lg),

                        // Kode Cetak 6 Karakter Besar Berjarak
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.symmetric(
                            horizontal: AppSpacing.lg,
                            vertical: AppSpacing.md,
                          ),
                          decoration: BoxDecoration(
                            color: AppColors.mutedSurface,
                            borderRadius: AppRadii.mdRadius,
                            border: Border.all(color: AppColors.border),
                          ),
                          child: Column(
                            children: <Widget>[
                              Text(
                                'KODE CETAK CEPAT',
                                style: AppTypography.caption.copyWith(
                                  letterSpacing: 1.1,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                              const SizedBox(height: 6),
                              FittedBox(
                                fit: BoxFit.scaleDown,
                                child: Text(
                                  AppFormatters.spacedPrintCode(kodeCetak),
                                  key: const Key('qr_fast_print_code'),
                                  style: AppTypography.tabular(
                                    const TextStyle(
                                      fontFamily: AppTypography.fontFamily,
                                      fontSize: 24,
                                      fontWeight: FontWeight.w700,
                                      letterSpacing: 1.5,
                                      color: AppColors.primary,
                                    ),
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: AppSpacing.lg),

                        // Panduan Singkat Loket Kantor Desa
                        Container(
                          width: double.infinity,
                          padding: const EdgeInsets.all(AppSpacing.md),
                          decoration: BoxDecoration(
                            color: AppColors.infoBg,
                            borderRadius: AppRadii.smRadius,
                            border: Border.all(
                              color: AppColors.infoText.withValues(alpha: 0.2),
                            ),
                          ),
                          child: Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: <Widget>[
                              const Padding(
                                padding: EdgeInsets.only(top: 1),
                                child: Icon(
                                  LucideIcons.printer,
                                  size: 16,
                                  color: AppColors.infoText,
                                ),
                              ),
                              const SizedBox(width: AppSpacing.sm),
                              Expanded(
                                child: Text(
                                  'Tunjukkan QR Code atau sebutkan Kode Cetak di atas kepada Staf Desa di loket pelayanan untuk pencetakan surat resmi secara instan.',
                                  style: AppTypography.caption.copyWith(
                                    color: AppColors.infoText,
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: AppSpacing.md),
                  if (surat.tanggalTerbit != null)
                    Text(
                      'Diterbitkan pada ${AppFormatters.dateTime(surat.tanggalTerbit)}',
                      style: AppTypography.tabular(AppTypography.caption),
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

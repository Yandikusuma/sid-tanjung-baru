import 'package:material_ui/material_ui.dart';
import 'package:intl/intl.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/app_button.dart';
import '../../../core/widgets/app_card.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/app_text_field.dart';
import '../../auth/widgets/server_settings_sheet.dart';

class QrVerificationResult {
  const QrVerificationResult({
    required this.valid,
    required this.message,
    this.nomorSurat,
    this.kodeCetak,
    this.kodeSurat,
    this.namaSurat,
    this.namaPemohonMasked,
    this.nikMasked,
    this.tanggalTerbit,
    this.penandatanganJabatan,
    this.penandatanganNama,
    this.instansi,
  });

  final bool valid;
  final String message;
  final String? nomorSurat;
  final String? kodeCetak;
  final String? kodeSurat;
  final String? namaSurat;
  final String? namaPemohonMasked;
  final String? nikMasked;
  final String? tanggalTerbit;
  final String? penandatanganJabatan;
  final String? penandatanganNama;
  final String? instansi;

  factory QrVerificationResult.fromEnvelope(ApiEnvelope envelope) {
    final Map<String, dynamic> data = envelope.data is Map<String, dynamic>
        ? envelope.data as Map<String, dynamic>
        : const <String, dynamic>{};

    final bool isValid = data['valid'] == true;
    return QrVerificationResult(
      valid: isValid,
      message: envelope.message.isNotEmpty
          ? envelope.message
          : (isValid
              ? 'Dokumen sah dan terdaftar di sistem Desa Tanjung Baru.'
              : 'Dokumen tidak ditemukan atau belum disetujui.'),
      nomorSurat: data['nomor_surat']?.toString(),
      kodeCetak: data['kode_cetak']?.toString(),
      kodeSurat: data['kode_surat']?.toString(),
      namaSurat: data['nama_surat']?.toString(),
      namaPemohonMasked: data['nama_pemohon_masked']?.toString(),
      nikMasked: data['nik_masked']?.toString(),
      tanggalTerbit: data['tanggal_terbit']?.toString(),
      penandatanganJabatan: data['penandatangan_jabatan']?.toString(),
      penandatanganNama: data['penandatangan_nama']?.toString(),
      instansi: data['instansi']?.toString(),
    );
  }
}

/// Halaman Verifikasi Keaslian Dokumen QR Publik (UC-09).
/// Mendukung pemindaian kamera (`mobile_scanner`) dan input kode manual (`TB-XXXXXX` / `SIDTB:{uuid}`).
class QrVerifyScreen extends StatefulWidget {
  const QrVerifyScreen({super.key, this.enableCameraByDefault = true});

  final bool enableCameraByDefault;

  @override
  State<QrVerifyScreen> createState() => _QrVerifyScreenState();
}

class _QrVerifyScreenState extends State<QrVerifyScreen> {
  final TextEditingController _codeController = TextEditingController();
  MobileScannerController? _scannerController;

  bool _scannerActive = false;
  bool _isLoading = false;
  String? _lastScannedCode;
  QrVerificationResult? _result;
  String? _networkError;
  bool _isConnectionError = false;

  @override
  void initState() {
    super.initState();
    if (widget.enableCameraByDefault) {
      _scannerController = MobileScannerController(
        detectionSpeed: DetectionSpeed.noDuplicates,
        formats: const <BarcodeFormat>[BarcodeFormat.qrCode],
      );
      _scannerActive = true;
    }
  }

  @override
  void dispose() {
    _scannerController?.dispose();
    _codeController.dispose();
    super.dispose();
  }

  Future<void> _verifyCode(String rawInput) async {
    final String cleaned = rawInput.trim();
    if (cleaned.isEmpty) {
      AppToast.showError(
        context,
        'Masukkan kode cetak (contoh: TB-XXXXXX) atau pindai QR dokumen.',
      );
      return;
    }

    FocusScope.of(context).unfocus();
    setState(() {
      _isLoading = true;
      _networkError = null;
      _isConnectionError = false;
      _result = null;
    });

    try {
      final ApiClient apiClient = context.read<ApiClient>();
      final String encoded = Uri.encodeComponent(cleaned);
      final ApiEnvelope envelope = await apiClient.get(
        '/verifikasi-dokumen/$encoded',
        requiresAuth: false,
      );

      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _result = QrVerificationResult.fromEnvelope(envelope);
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _networkError = e.message;
        _isConnectionError = e.isConnectionError;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _isLoading = false;
        _networkError = 'Gagal memeriksa dokumen. Silakan coba kembali.';
      });
    }
  }

  void _onBarcodeDetected(BarcodeCapture capture) {
    if (_isLoading) return;
    for (final Barcode barcode in capture.barcodes) {
      final String? raw = barcode.rawValue;
      if (raw == null || raw.trim().isEmpty) continue;
      final String value = raw.trim();
      if (value == _lastScannedCode) continue;

      _lastScannedCode = value;
      _codeController.text = value;
      _verifyCode(value);
      break;
    }
  }

  void _resetScan() {
    setState(() {
      _lastScannedCode = null;
      _result = null;
      _networkError = null;
      _codeController.clear();
    });
  }

  String _formatDate(String? iso) {
    if (iso == null || iso.trim().isEmpty) return '-';
    final DateTime? parsed = DateTime.tryParse(iso);
    if (parsed == null) return iso;
    return DateFormat('dd MMM yyyy, HH:mm').format(parsed.toLocal());
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: const Text('Verifikasi QR Dokumen'),
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.of(context).pop(),
          icon: const Icon(LucideIcons.arrowLeft, size: 20),
        ),
        actions: <Widget>[
          IconButton(
            tooltip: 'Pengaturan Server Lokal',
            onPressed: () => ServerSettingsSheet.show(context),
            icon: const Icon(LucideIcons.server, size: 20),
          ),
        ],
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
            // Panel Pemindai Kamera
            AppCard(
              padding: const EdgeInsets.all(AppSpacing.md),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: <Widget>[
                  Row(
                    children: <Widget>[
                      const Icon(
                        LucideIcons.scanLine,
                        size: 18,
                        color: AppColors.primary,
                      ),
                      const SizedBox(width: AppSpacing.sm),
                      const Expanded(
                        child: Text(
                          'Pindai QR Code Surat Desa',
                          style: AppTypography.cardTitle,
                        ),
                      ),
                      if (_scannerController != null && _scannerActive)
                        ValueListenableBuilder<MobileScannerState>(
                          valueListenable: _scannerController!,
                          builder: (context, state, _) {
                            final bool torchOn =
                                state.torchState == TorchState.on;
                            final bool unavailable =
                                state.torchState == TorchState.unavailable;
                            return IconButton(
                              tooltip: torchOn
                                  ? 'Matikan lampu kilat'
                                  : 'Nyalakan lampu kilat',
                              onPressed: unavailable
                                  ? null
                                  : () => _scannerController?.toggleTorch(),
                              icon: Icon(
                                torchOn
                                    ? LucideIcons.flashlight
                                    : LucideIcons.flashlightOff,
                                size: 20,
                                color: torchOn
                                    ? AppColors.accent
                                    : AppColors.textSecondary,
                              ),
                            );
                          },
                        ),
                    ],
                  ),
                  const SizedBox(height: AppSpacing.sm),
                  ClipRRect(
                    borderRadius: AppRadii.mdRadius,
                    child: SizedBox(
                      height: 230,
                      child: _scannerActive && _scannerController != null
                          ? Stack(
                              fit: StackFit.expand,
                              children: <Widget>[
                                MobileScanner(
                                  controller: _scannerController,
                                  onDetect: _onBarcodeDetected,
                                  errorBuilder: (context, error) {
                                    return Container(
                                      color: AppColors.mutedSurface,
                                      padding:
                                          const EdgeInsets.all(AppSpacing.lg),
                                      alignment: Alignment.center,
                                      child: Column(
                                        mainAxisSize: MainAxisSize.min,
                                        children: <Widget>[
                                          const Icon(
                                            LucideIcons.circleAlert,
                                            size: 28,
                                            color: AppColors.earthFiber,
                                          ),
                                          const SizedBox(height: AppSpacing.sm),
                                          Text(
                                            'Kamera tidak tersedia atau izin kamera belum diberikan. Gunakan input kode manual di bawah.',
                                            textAlign: TextAlign.center,
                                            style: AppTypography.caption,
                                          ),
                                        ],
                                      ),
                                    );
                                  },
                                ),
                                // Bingkai Sudut #83A65D (Fresh) tanpa overlay buram berlebihan
                                IgnorePointer(
                                  child: Center(
                                    child: CustomPaint(
                                      size: const Size(168, 168),
                                      painter: _ScannerFramePainter(
                                        color: AppColors.fresh,
                                      ),
                                    ),
                                  ),
                                ),
                                // Label panduan kontras aman (#83A65D dengan teks #222A23)
                                Positioned(
                                  left: 12,
                                  right: 12,
                                  bottom: 10,
                                  child: Center(
                                    child: Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 10,
                                        vertical: 5,
                                      ),
                                      decoration: const BoxDecoration(
                                        color: AppColors.fresh,
                                        borderRadius: AppRadii.smRadius,
                                      ),
                                      child: Text(
                                        'Arahkan kamera ke QR Code pada surat',
                                        style: AppTypography.caption.copyWith(
                                          color: AppColors.textOnFresh,
                                          fontWeight: FontWeight.w600,
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            )
                          : Container(
                              color: AppColors.mutedSurface,
                              alignment: Alignment.center,
                              padding: const EdgeInsets.all(AppSpacing.lg),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: <Widget>[
                                  const Icon(
                                    LucideIcons.qrCode,
                                    size: 32,
                                    color: AppColors.earthFiber,
                                  ),
                                  const SizedBox(height: AppSpacing.sm),
                                  Text(
                                    'Pemindai kamera sedang nonaktif.',
                                    style: AppTypography.caption,
                                  ),
                                ],
                              ),
                            ),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: AppSpacing.lg),

            // Input Manual Kode Cetak / Token QR
            AppCard(
              padding: const EdgeInsets.all(AppSpacing.lg),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: <Widget>[
                  AppTextField(
                    key: const Key('qr_manual_code_field'),
                    label: 'Atau Masukkan Kode Verifikasi Manual',
                    controller: _codeController,
                    hintText: 'Contoh: TB-A1B2C3 atau SIDTB:...',
                    helperText:
                        'Kode cetak 6 karakter tertera di bawah QR Code pada surat resmi.',
                    prefixIcon: LucideIcons.qrCode,
                    textInputAction: TextInputAction.search,
                    onFieldSubmitted: _verifyCode,
                  ),
                  const SizedBox(height: AppSpacing.md),
                  Row(
                    children: <Widget>[
                      Expanded(
                        child: AppButton(
                          key: const Key('qr_verify_submit_button'),
                          label: 'Periksa Keaslian',
                          icon: LucideIcons.shieldCheck,
                          variant: AppButtonVariant.primary,
                          isLoading: _isLoading,
                          onPressed: () => _verifyCode(_codeController.text),
                        ),
                      ),
                      if (_result != null || _networkError != null) ...<Widget>[
                        const SizedBox(width: AppSpacing.sm),
                        AppButton(
                          label: 'Reset',
                          variant: AppButtonVariant.outline,
                          fullWidth: false,
                          onPressed: _isLoading ? null : _resetScan,
                        ),
                      ],
                    ],
                  ),
                ],
              ),
            ),
            const SizedBox(height: AppSpacing.lg),

            // Loading State
            if (_isLoading)
              AppCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: const <Widget>[
                    AppLoadingSkeleton(width: 180, height: 18),
                    SizedBox(height: AppSpacing.md),
                    AppLoadingSkeleton(height: 14),
                    SizedBox(height: AppSpacing.sm),
                    AppLoadingSkeleton(width: 240, height: 14),
                  ],
                ),
              ),

            // Error State Jaringan
            if (!_isLoading && _networkError != null)
              AppErrorState(
                title: 'Verifikasi Tidak Dapat Diproses',
                message: _networkError!,
                onRetry: () => _verifyCode(_codeController.text),
                onOpenServerSettings: _isConnectionError
                    ? () => ServerSettingsSheet.show(context)
                    : null,
              ),

            // Result Card Valid / Tidak Valid
            if (!_isLoading && _result != null) _buildResultCard(_result!),
          ],
        ),
      ),
    );
  }

  Widget _buildResultCard(QrVerificationResult res) {
    if (!res.valid) {
      return Container(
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
              LucideIcons.shieldAlert,
              size: 24,
              color: AppColors.dangerText,
            ),
            const SizedBox(width: AppSpacing.md),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: <Widget>[
                  Text(
                    'Dokumen Tidak Terdaftar / Tidak Valid',
                    style: AppTypography.cardTitle.copyWith(
                      color: AppColors.dangerText,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    res.message,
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
      );
    }

    return AppCard(
      padding: EdgeInsets.zero,
      borderColor: AppColors.successText.withValues(alpha: 0.35),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: <Widget>[
          Container(
            padding: const EdgeInsets.all(AppSpacing.lg),
            decoration: const BoxDecoration(
              color: AppColors.successBg,
              borderRadius: BorderRadius.vertical(
                top: Radius.circular(AppRadii.md - 1),
              ),
            ),
            child: Row(
              children: <Widget>[
                const Icon(
                  LucideIcons.shieldCheck,
                  size: 24,
                  color: AppColors.successText,
                ),
                const SizedBox(width: AppSpacing.md),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        'Dokumen Sah & Terdaftar',
                        style: AppTypography.cardTitle.copyWith(
                          color: AppColors.successText,
                        ),
                      ),
                      Text(
                        cleanDisplayText(res.instansi ?? 'Pemerintah Desa Tanjung Baru'),
                        style: AppTypography.caption.copyWith(
                          color: AppColors.successText,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(AppSpacing.lg),
            child: Column(
              children: <Widget>[
                _DetailRow(
                  label: 'Jenis Surat',
                  value: res.namaSurat ?? '-',
                ),
                const Divider(height: 20),
                _DetailRow(
                  label: 'Nomor Surat',
                  value: res.nomorSurat ?? '-',
                  tabular: true,
                ),
                const Divider(height: 20),
                _DetailRow(
                  label: 'Kode Cetak',
                  value: res.kodeCetak ?? '-',
                  tabular: true,
                ),
                const Divider(height: 20),
                _DetailRow(
                  label: 'Pemohon (Disamarkan)',
                  value: res.namaPemohonMasked ?? '-',
                ),
                const Divider(height: 20),
                _DetailRow(
                  label: 'NIK (Disamarkan)',
                  value: res.nikMasked ?? '-',
                  tabular: true,
                ),
                const Divider(height: 20),
                _DetailRow(
                  label: 'Tanggal Terbit',
                  value: _formatDate(res.tanggalTerbit),
                  tabular: true,
                ),
                if (res.penandatanganJabatan != null) ...<Widget>[
                  const Divider(height: 20),
                  _DetailRow(
                    label: 'Disahkan Oleh',
                    value: res.penandatanganNama != null
                        ? '${res.penandatanganJabatan} (${cleanDisplayText(res.penandatanganNama)})'
                        : res.penandatanganJabatan!,
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _DetailRow extends StatelessWidget {
  const _DetailRow({
    required this.label,
    required this.value,
    this.tabular = false,
  });

  final String label;
  final String value;
  final bool tabular;

  @override
  Widget build(BuildContext context) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        SizedBox(
          width: 132,
          child: Text(label, style: AppTypography.caption),
        ),
        const SizedBox(width: AppSpacing.sm),
        Expanded(
          child: Text(
            value,
            textAlign: TextAlign.end,
            style: tabular
                ? AppTypography.tabular(AppTypography.label)
                : AppTypography.label,
          ),
        ),
      ],
    );
  }
}

class _ScannerFramePainter extends CustomPainter {
  const _ScannerFramePainter({required this.color});

  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final Paint paint = Paint()
      ..color = color
      ..strokeWidth = 3.5
      ..style = PaintingStyle.stroke
      ..strokeCap = StrokeCap.round;

    const double len = 26;
    final double w = size.width;
    final double h = size.height;

    // Sudut kiri atas
    canvas.drawLine(const Offset(0, len), Offset.zero, paint);
    canvas.drawLine(Offset.zero, const Offset(len, 0), paint);

    // Sudut kanan atas
    canvas.drawLine(Offset(w - len, 0), Offset(w, 0), paint);
    canvas.drawLine(Offset(w, 0), Offset(w, len), paint);

    // Sudut kiri bawah
    canvas.drawLine(Offset(0, h - len), Offset(0, h), paint);
    canvas.drawLine(Offset(0, h), Offset(len, h), paint);

    // Sudut kanan bawah
    canvas.drawLine(Offset(w - len, h), Offset(w, h), paint);
    canvas.drawLine(Offset(w, h), Offset(w, h - len), paint);
  }

  @override
  bool shouldRepaint(covariant _ScannerFramePainter oldDelegate) =>
      oldDelegate.color != color;
}

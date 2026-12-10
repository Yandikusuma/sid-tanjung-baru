import 'dart:io';

import 'package:file_picker/file_picker.dart';
import 'package:image_picker/image_picker.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:material_ui/material_ui.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';
import '../widgets/app_states.dart';

class PickedUploadFile {
  const PickedUploadFile({
    required this.path,
    required this.fileName,
    required this.sizeBytes,
    this.label,
  });

  final String path;
  final String fileName;
  final int sizeBytes;
  final String? label;

  bool get isImage {
    final String lower = fileName.toLowerCase();
    return lower.endsWith('.jpg') ||
        lower.endsWith('.jpeg') ||
        lower.endsWith('.png');
  }

  PickedUploadFile copyWith({String? label}) => PickedUploadFile(
        path: path,
        fileName: fileName,
        sizeBytes: sizeBytes,
        label: label ?? this.label,
      );
}

/// Helper pemilihan foto (Kamera/Galeri) & dokumen PDF dengan validasi lokal
/// batas ukuran maks 5 MB dan ekstensi JPG/PNG/(PDF) sebelum diunggah ke backend.
abstract final class FilePickHelper {
  static const int maxBytes = 5 * 1024 * 1024; // 5 MB

  static final ImagePicker _imagePicker = ImagePicker();

  static String? validatePickedFile({
    required String fileName,
    required int sizeBytes,
    required bool allowPdf,
  }) {
    final String ext = _extensionOf(fileName);
    final List<String> allowed = allowPdf
        ? const <String>['jpg', 'jpeg', 'png', 'pdf']
        : const <String>['jpg', 'jpeg', 'png'];

    if (!allowed.contains(ext)) {
      return allowPdf
          ? 'Format berkas harus JPG, PNG, atau PDF.'
          : 'Foto bukti harus berformat JPG atau PNG.';
    }

    if (sizeBytes > maxBytes) {
      return 'Ukuran berkas melebihi batas maksimal 5 MB.';
    }

    return null;
  }

  static String _extensionOf(String name) {
    final int dot = name.lastIndexOf('.');
    if (dot < 0 || dot == name.length - 1) return '';
    return name.substring(dot + 1).toLowerCase();
  }

  static Future<PickedUploadFile?> showPickerSheet(
    BuildContext context, {
    required String title,
    bool allowPdf = false,
    String? requirementLabel,
  }) async {
    final String? choice = await showModalBottomSheet<String>(
      context: context,
      useSafeArea: true,
      builder: (ctx) => Padding(
        padding: const EdgeInsets.fromLTRB(
          AppSpacing.lg,
          AppSpacing.md,
          AppSpacing.lg,
          AppSpacing.xl,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: <Widget>[
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: AppColors.border,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
            ),
            const SizedBox(height: AppSpacing.lg),
            Text(title, style: AppTypography.sectionTitle),
            const SizedBox(height: AppSpacing.xs),
            Text(
              allowPdf
                  ? 'Format yang didukung: JPG, PNG, atau PDF (maks. 5 MB).'
                  : 'Format yang didukung: JPG atau PNG (maks. 5 MB).',
              style: AppTypography.caption,
            ),
            const SizedBox(height: AppSpacing.md),
            ListTile(
              contentPadding: EdgeInsets.zero,
              leading: _iconBox(LucideIcons.camera),
              title: const Text('Ambil Foto dari Kamera', style: AppTypography.label),
              subtitle: Text('Potret dokumen atau kondisi lapangan secara langsung', style: AppTypography.caption),
              onTap: () => Navigator.of(ctx).pop('camera'),
            ),
            const Divider(),
            ListTile(
              contentPadding: EdgeInsets.zero,
              leading: _iconBox(LucideIcons.image),
              title: const Text('Pilih Foto dari Galeri', style: AppTypography.label),
              subtitle: Text('Ambil gambar JPG/PNG yang tersimpan di perangkat', style: AppTypography.caption),
              onTap: () => Navigator.of(ctx).pop('gallery'),
            ),
            if (allowPdf) ...<Widget>[
              const Divider(),
              ListTile(
                contentPadding: EdgeInsets.zero,
                leading: _iconBox(LucideIcons.fileText),
                title: const Text('Pilih Dokumen PDF / Berkas', style: AppTypography.label),
                subtitle: Text('Unggah berkas PDF, JPG, atau PNG dari penyimpanan', style: AppTypography.caption),
                onTap: () => Navigator.of(ctx).pop('file'),
              ),
            ],
          ],
        ),
      ),
    );

    if (choice == null || !context.mounted) return null;

    try {
      PickedUploadFile? picked;
      if (choice == 'camera' || choice == 'gallery') {
        final XFile? xFile = await _imagePicker.pickImage(
          source: choice == 'camera' ? ImageSource.camera : ImageSource.gallery,
          imageQuality: 85,
          maxWidth: 1920,
        );
        if (xFile == null) return null;
        final File ioFile = File(xFile.path);
        final int bytes = await ioFile.length();
        picked = PickedUploadFile(
          path: xFile.path,
          fileName: xFile.name,
          sizeBytes: bytes,
          label: requirementLabel,
        );
      } else if (choice == 'file') {
        final PlatformFile? pFile = await FilePicker.pickFile(
          dialogTitle: title,
          type: FileType.custom,
          allowedExtensions: allowPdf
              ? const <String>['jpg', 'jpeg', 'png', 'pdf']
              : const <String>['jpg', 'jpeg', 'png'],
        );
        if (pFile == null || pFile.path == null || pFile.path!.isEmpty) {
          return null;
        }
        final int bytes = await File(pFile.path!).length();
        picked = PickedUploadFile(
          path: pFile.path!,
          fileName: pFile.name,
          sizeBytes: bytes,
          label: requirementLabel,
        );
      }

      if (picked == null) return null;
      final String? err = validatePickedFile(
        fileName: picked.fileName,
        sizeBytes: picked.sizeBytes,
        allowPdf: allowPdf,
      );
      if (err != null) {
        if (context.mounted) {
          AppToast.showError(context, err);
        }
        return null;
      }

      return picked;
    } catch (_) {
      if (context.mounted) {
        AppToast.showError(
          context,
          'Tidak dapat mengakses kamera atau berkas. Pastikan izin perangkat diaktifkan.',
        );
      }
      return null;
    }
  }

  static Widget _iconBox(IconData icon) {
    return Container(
      width: 40,
      height: 40,
      decoration: const BoxDecoration(
        color: AppColors.mutedSurface,
        borderRadius: AppRadii.smRadius,
      ),
      child: Icon(icon, size: 20, color: AppColors.primary),
    );
  }
}

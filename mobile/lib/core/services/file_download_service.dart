import 'dart:io';
import 'dart:typed_data';

import 'package:open_filex/open_filex.dart';
import 'package:path_provider/path_provider.dart';

import '../network/api_client.dart';

class FileDownloadResult {
  const FileDownloadResult({
    required this.opened,
    required this.filePath,
    required this.message,
  });

  final bool opened;
  final String filePath;
  final String message;
}

/// Mengunduh dokumen PDF surat resmi dan lampiran privat via Sanctum Bearer Token
/// ke penyimpanan lokal aplikasi lalu membukanya dengan `open_filex`.
class FileDownloadService {
  FileDownloadService({required this.apiClient});

  final ApiClient apiClient;

  Future<FileDownloadResult> downloadAndOpenLetterPdf({
    required int suratId,
    required String kodePengajuan,
  }) async {
    final Uint8List bytes = await apiClient.getBytes('/surat/$suratId/pdf');
    final String safeCode = kodePengajuan
        .trim()
        .replaceAll(RegExp(r'[^A-Za-z0-9_-]'), '_');
    final String fileName =
        'surat_${safeCode.isEmpty ? suratId.toString() : safeCode}.pdf';

    return _saveAndOpen(
      bytes: bytes,
      fileName: fileName,
      mimeType: 'application/pdf',
      successLabel: 'Dokumen PDF surat resmi',
    );
  }

  Future<FileDownloadResult> downloadAndOpenPrivateFile({
    required String url,
    required String fileName,
    String? mimeType,
  }) async {
    final Uint8List bytes = await apiClient.getBytes(url, requiresAuth: true);
    final String safeName =
        fileName.trim().replaceAll(RegExp(r'[^A-Za-z0-9._-]'), '_');

    return _saveAndOpen(
      bytes: bytes,
      fileName: safeName.isEmpty ? 'lampiran_desa' : safeName,
      mimeType: mimeType,
      successLabel: 'Berkas lampiran',
    );
  }

  Future<FileDownloadResult> _saveAndOpen({
    required Uint8List bytes,
    required String fileName,
    required String successLabel,
    String? mimeType,
  }) async {
    final Directory dir = await getTemporaryDirectory();
    final File file = File('${dir.path}${Platform.pathSeparator}$fileName');
    await file.writeAsBytes(bytes, flush: true);

    final OpenResult result = await OpenFilex.open(file.path, type: mimeType);

    if (result.type == ResultType.done) {
      return FileDownloadResult(
        opened: true,
        filePath: file.path,
        message: '$successLabel berhasil diunduh dan dibuka.',
      );
    }

    if (result.type == ResultType.noAppToOpen) {
      return FileDownloadResult(
        opened: false,
        filePath: file.path,
        message:
            '$successLabel berhasil disimpan di ${file.path}, namun perangkat belum memiliki aplikasi pembuka berkas terkait.',
      );
    }

    return FileDownloadResult(
      opened: false,
      filePath: file.path,
      message:
          '$successLabel tersimpan di ${file.path}, namun gagal dibuka otomatis (${result.message}).',
    );
  }
}

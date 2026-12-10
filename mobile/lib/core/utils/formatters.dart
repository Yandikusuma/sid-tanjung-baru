/// Pemformat angka Rupiah, tanggal Bahasa Indonesia, dan ukuran berkas
/// yang deterministik (tidak bergantung inisialisasi locale eksternal).
abstract final class AppFormatters {
  static const List<String> _monthsShort = <String>[
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
  ];

  static const List<String> _monthsFull = <String>[
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
  ];

  /// Memformat nominal ke Rupiah Indonesia, mis. `Rp 1.250.000`.
  static String rupiah(num value) {
    final bool negative = value < 0;
    final int rounded = value.abs().round();
    final String digits = rounded.toString();
    final StringBuffer buffer = StringBuffer();

    for (int i = 0; i < digits.length; i++) {
      final int remaining = digits.length - i;
      buffer.write(digits[i]);
      if (remaining > 1 && (remaining - 1) % 3 == 0) {
        buffer.write('.');
      }
    }

    return '${negative ? '-Rp ' : 'Rp '}${buffer.toString()}';
  }

  /// Memformat persentase dengan 1 desimal rapi, mis. `68,5%`.
  static String percent(num value) {
    final String fixed = value.toDouble().toStringAsFixed(1).replaceAll('.', ',');
    return '$fixed%';
  }

  /// Memformat ISO date/datetime menjadi `10 Des 2026`.
  static String shortDate(String? raw) {
    if (raw == null || raw.trim().isEmpty) return '-';
    final DateTime? parsed = DateTime.tryParse(raw.trim());
    if (parsed == null) return raw;
    final DateTime local = parsed.toLocal();
    final String day = local.day.toString().padLeft(2, '0');
    return '$day ${_monthsShort[local.month - 1]} ${local.year}';
  }

  /// Memformat ISO date/datetime menjadi `10 Desember 2026`.
  static String longDate(String? raw) {
    if (raw == null || raw.trim().isEmpty) return '-';
    final DateTime? parsed = DateTime.tryParse(raw.trim());
    if (parsed == null) return raw;
    final DateTime local = parsed.toLocal();
    return '${local.day} ${_monthsFull[local.month - 1]} ${local.year}';
  }

  /// Memformat ISO datetime menjadi `10 Des 2026, 14:35`.
  static String dateTime(String? raw) {
    if (raw == null || raw.trim().isEmpty) return '-';
    final DateTime? parsed = DateTime.tryParse(raw.trim());
    if (parsed == null) return raw;
    final DateTime local = parsed.toLocal();
    final String day = local.day.toString().padLeft(2, '0');
    final String hh = local.hour.toString().padLeft(2, '0');
    final String mm = local.minute.toString().padLeft(2, '0');
    return '$day ${_monthsShort[local.month - 1]} ${local.year}, $hh:$mm';
  }

  /// Memformat ukuran berkas byte menjadi KB / MB.
  static String fileSize(int bytes) {
    if (bytes <= 0) return '0 B';
    if (bytes < 1024) return '$bytes B';
    final double kb = bytes / 1024;
    if (kb < 1024) return '${kb.toStringAsFixed(kb >= 100 ? 0 : 1)} KB';
    final double mb = kb / 1024;
    return '${mb.toStringAsFixed(2)} MB';
  }

  /// Memformat kode cetak agar mudah dibaca, mis. `TB-84K92P` -> `TB - 84K 92P`
  /// atau tetap menampilkan kode asli yang jelas & berjarak.
  static String spacedPrintCode(String raw) {
    final String upper = raw.trim().toUpperCase();
    if (upper.isEmpty) return '-';
    return upper.split('').join(' ');
  }
}

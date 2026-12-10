import 'package:material_ui/material_ui.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';

enum AppBadgeTone {
  success,
  warning,
  danger,
  info,
  neutral,
}

class StatusBadgeSpec {
  const StatusBadgeSpec({
    required this.label,
    required this.tone,
    required this.icon,
  });

  final String label;
  final AppBadgeTone tone;
  final IconData icon;
}

/// Badge status semantik SID Tanjung Baru yang memetakan kode status backend
/// secara otomatis ke warna, ikon Lucide, dan label resmi Bahasa Indonesia.
class AppStatusBadge extends StatelessWidget {
  const AppStatusBadge({
    super.key,
    required this.status,
    this.customLabel,
    this.customTone,
    this.customIcon,
  });

  final String status;
  final String? customLabel;
  final AppBadgeTone? customTone;
  final IconData? customIcon;

  static StatusBadgeSpec resolve(String rawStatus) {
    final String key = rawStatus.trim().toLowerCase();

    return switch (key) {
      // Status Akun
      'aktif' => const StatusBadgeSpec(
          label: 'Aktif',
          tone: AppBadgeTone.success,
          icon: LucideIcons.circleCheck,
        ),
      'menunggu' => const StatusBadgeSpec(
          label: 'Menunggu Verifikasi',
          tone: AppBadgeTone.warning,
          icon: LucideIcons.clock,
        ),
      'nonaktif' => const StatusBadgeSpec(
          label: 'Nonaktif',
          tone: AppBadgeTone.danger,
          icon: LucideIcons.circleX,
        ),

      // Status Surat
      'menunggu_verifikasi' => const StatusBadgeSpec(
          label: 'Menunggu Verifikasi',
          tone: AppBadgeTone.warning,
          icon: LucideIcons.clock,
        ),
      'perlu_perbaikan' => const StatusBadgeSpec(
          label: 'Perlu Perbaikan',
          tone: AppBadgeTone.warning,
          icon: LucideIcons.triangleAlert,
        ),
      'menunggu_persetujuan' => const StatusBadgeSpec(
          label: 'Menunggu Persetujuan',
          tone: AppBadgeTone.info,
          icon: LucideIcons.fileCheck,
        ),
      'disetujui' => const StatusBadgeSpec(
          label: 'Disetujui',
          tone: AppBadgeTone.success,
          icon: LucideIcons.circleCheck,
        ),
      'ditolak' => const StatusBadgeSpec(
          label: 'Ditolak',
          tone: AppBadgeTone.danger,
          icon: LucideIcons.circleX,
        ),

      // Status Pengaduan
      'baru' => const StatusBadgeSpec(
          label: 'Baru',
          tone: AppBadgeTone.warning,
          icon: LucideIcons.circleAlert,
        ),
      'didisposisikan' => const StatusBadgeSpec(
          label: 'Didisposisikan',
          tone: AppBadgeTone.info,
          icon: LucideIcons.send,
        ),
      'diproses' => const StatusBadgeSpec(
          label: 'Diproses',
          tone: AppBadgeTone.info,
          icon: LucideIcons.refreshCw,
        ),
      'selesai' => const StatusBadgeSpec(
          label: 'Selesai',
          tone: AppBadgeTone.success,
          icon: LucideIcons.circleCheck,
        ),

      // Status Publikasi
      'terbit' || 'dipublikasikan' => const StatusBadgeSpec(
          label: 'Dipublikasikan',
          tone: AppBadgeTone.success,
          icon: LucideIcons.circleCheck,
        ),
      'draft' => const StatusBadgeSpec(
          label: 'Draft',
          tone: AppBadgeTone.neutral,
          icon: LucideIcons.fileText,
        ),
      'arsip' => const StatusBadgeSpec(
          label: 'Arsip',
          tone: AppBadgeTone.neutral,
          icon: LucideIcons.folderOpen,
        ),

      // Role Labels
      'masyarakat' => const StatusBadgeSpec(
          label: 'Warga Desa',
          tone: AppBadgeTone.success,
          icon: LucideIcons.user,
        ),
      'rt_kadus' => const StatusBadgeSpec(
          label: 'RT / Kepala Dusun',
          tone: AppBadgeTone.info,
          icon: LucideIcons.shieldCheck,
        ),
      'staf_desa' => const StatusBadgeSpec(
          label: 'Staf Desa',
          tone: AppBadgeTone.neutral,
          icon: LucideIcons.building2,
        ),
      'kepala_desa' => const StatusBadgeSpec(
          label: 'Kepala Desa',
          tone: AppBadgeTone.neutral,
          icon: LucideIcons.badgeCheck,
        ),

      // Fallback
      _ => StatusBadgeSpec(
          label: rawStatus.replaceAll('_', ' '),
          tone: AppBadgeTone.neutral,
          icon: LucideIcons.info,
        ),
    };
  }

  @override
  Widget build(BuildContext context) {
    final StatusBadgeSpec spec = resolve(status);
    final AppBadgeTone tone = customTone ?? spec.tone;
    final String label = customLabel ?? spec.label;
    final IconData icon = customIcon ?? spec.icon;

    final (Color bg, Color fg) = switch (tone) {
      AppBadgeTone.success => (AppColors.successBg, AppColors.successText),
      AppBadgeTone.warning => (AppColors.warningBg, AppColors.warningText),
      AppBadgeTone.danger => (AppColors.dangerBg, AppColors.dangerText),
      AppBadgeTone.info => (AppColors.infoBg, AppColors.infoText),
      AppBadgeTone.neutral => (AppColors.neutralBg, AppColors.neutralText),
    };

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: AppRadii.smRadius,
        border: Border.all(color: fg.withValues(alpha: 0.16), width: 1),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: <Widget>[
          Icon(icon, size: 14, color: fg),
          const SizedBox(width: 6),
          Flexible(
            child: Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: AppTypography.caption.copyWith(
                color: fg,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

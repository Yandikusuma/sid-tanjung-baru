import 'package:material_ui/material_ui.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:provider/provider.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/server_config_service.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/app_button.dart';
import '../../../core/widgets/app_states.dart';
import '../../../core/widgets/app_text_field.dart';

/// Bottom sheet untuk mengganti alamat server lokal Laravel dan menguji koneksi
/// langsung ke endpoint publik `GET /api/v1/health`.
class ServerSettingsSheet extends StatefulWidget {
  const ServerSettingsSheet({super.key});

  static Future<void> show(BuildContext context) {
    return showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      builder: (_) => const ServerSettingsSheet(),
    );
  }

  @override
  State<ServerSettingsSheet> createState() => _ServerSettingsSheetState();
}

class _ServerSettingsSheetState extends State<ServerSettingsSheet> {
  late final TextEditingController _urlController;
  String? _urlError;
  bool _isTesting = false;
  bool _isSaving = false;
  ServerHealthResult? _healthResult;

  @override
  void initState() {
    super.initState();
    final ServerConfigService config = context.read<ServerConfigService>();
    _urlController = TextEditingController(text: config.baseUrl);
  }

  @override
  void dispose() {
    _urlController.dispose();
    super.dispose();
  }

  void _selectPreset(ServerPreset preset) {
    setState(() {
      _urlController.text = preset.url;
      _urlError = null;
      _healthResult = null;
    });
  }

  Future<void> _testConnection() async {
    setState(() {
      _urlError = null;
      _isTesting = true;
      _healthResult = null;
    });

    try {
      final String normalized =
          ServerConfigService.normalizeUrl(_urlController.text);
      _urlController.text = normalized;
      final ApiClient apiClient = context.read<ApiClient>();
      final ServerHealthResult result =
          await apiClient.testHealth(overrideBaseUrl: normalized);

      if (!mounted) return;
      setState(() {
        _isTesting = false;
        _healthResult = result;
      });
    } on FormatException catch (e) {
      if (!mounted) return;
      setState(() {
        _isTesting = false;
        _urlError = e.message;
      });
    }
  }

  Future<void> _saveUrl() async {
    setState(() {
      _urlError = null;
      _isSaving = true;
    });

    try {
      final ServerConfigService config = context.read<ServerConfigService>();
      final String saved = await config.setBaseUrl(_urlController.text);
      if (!mounted) return;
      Navigator.of(context).pop();
      AppToast.showSuccess(
        context,
        'Alamat server lokal disimpan: $saved',
      );
    } on FormatException catch (e) {
      if (!mounted) return;
      setState(() {
        _isSaving = false;
        _urlError = e.message;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final EdgeInsets viewInsets = MediaQuery.viewInsetsOf(context);
    final String currentText = _urlController.text.trim();

    return Padding(
      padding: EdgeInsets.only(
        left: AppSpacing.lg,
        right: AppSpacing.lg,
        top: AppSpacing.md,
        bottom: viewInsets.bottom + AppSpacing.xl,
      ),
      child: SingleChildScrollView(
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
            Row(
              children: <Widget>[
                Container(
                  width: 40,
                  height: 40,
                  decoration: const BoxDecoration(
                    color: AppColors.mutedSurface,
                    borderRadius: AppRadii.smRadius,
                  ),
                  child: const Icon(
                    LucideIcons.server,
                    size: 20,
                    color: AppColors.primary,
                  ),
                ),
                const SizedBox(width: AppSpacing.md),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      const Text(
                        'Pengaturan Server Lokal',
                        style: AppTypography.sectionTitle,
                      ),
                      Text(
                        'Pilih preset lokal atau masukkan IP LAN komputer server',
                        style: AppTypography.caption,
                      ),
                    ],
                  ),
                ),
                IconButton(
                  tooltip: 'Tutup',
                  onPressed: () => Navigator.of(context).pop(),
                  icon: const Icon(
                    LucideIcons.x,
                    size: 20,
                    color: AppColors.textSecondary,
                  ),
                ),
              ],
            ),
            const SizedBox(height: AppSpacing.lg),
            const Text('Preset Cepat', style: AppTypography.label),
            const SizedBox(height: AppSpacing.sm),
            ...ServerConfigService.presets.map((preset) {
              final bool isSelected = currentText == preset.url;
              return Padding(
                padding: const EdgeInsets.only(bottom: AppSpacing.sm),
                child: InkWell(
                  onTap: () => _selectPreset(preset),
                  borderRadius: AppRadii.smRadius,
                  child: Container(
                    padding: const EdgeInsets.all(AppSpacing.md),
                    decoration: BoxDecoration(
                      color: isSelected
                          ? AppColors.successBg.withValues(alpha: 0.65)
                          : AppColors.background,
                      borderRadius: AppRadii.smRadius,
                      border: Border.all(
                        color: isSelected
                            ? AppColors.secondary
                            : AppColors.border,
                        width: isSelected ? 1.4 : 1,
                      ),
                    ),
                    child: Row(
                      children: <Widget>[
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: <Widget>[
                              Text(
                                preset.label,
                                style: AppTypography.label,
                              ),
                              const SizedBox(height: 2),
                              Text(
                                preset.url,
                                style: AppTypography.tabular(
                                  AppTypography.caption.copyWith(
                                    color: AppColors.primary,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ),
                              const SizedBox(height: 2),
                              Text(
                                preset.description,
                                style: AppTypography.caption,
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(width: AppSpacing.sm),
                        Icon(
                          isSelected
                              ? LucideIcons.circleCheck
                              : LucideIcons.chevronRight,
                          size: 18,
                          color: isSelected
                              ? AppColors.successText
                              : AppColors.textSecondary,
                        ),
                      ],
                    ),
                  ),
                ),
              );
            }),
            const SizedBox(height: AppSpacing.md),
            AppTextField(
              label: 'Alamat Server (Base URL)',
              controller: _urlController,
              isRequired: true,
              hintText: 'http://192.168.1.10:8000',
              helperText:
                  'Tanpa akhiran /api/v1. Contoh: http://10.0.2.2:8000 atau http://192.168.x.x:8000',
              errorText: _urlError,
              keyboardType: TextInputType.url,
              textInputAction: TextInputAction.done,
              prefixIcon: LucideIcons.wifi,
              onChanged: (_) {
                if (_urlError != null || _healthResult != null) {
                  setState(() {
                    _urlError = null;
                    _healthResult = null;
                  });
                } else {
                  setState(() {});
                }
              },
            ),
            if (_healthResult != null) ...<Widget>[
              const SizedBox(height: AppSpacing.md),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(AppSpacing.md),
                decoration: BoxDecoration(
                  color: _healthResult!.ok
                      ? AppColors.successBg
                      : AppColors.dangerBg,
                  borderRadius: AppRadii.smRadius,
                  border: Border.all(
                    color: (_healthResult!.ok
                            ? AppColors.successText
                            : AppColors.dangerText)
                        .withValues(alpha: 0.28),
                  ),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Padding(
                      padding: const EdgeInsets.only(top: 1),
                      child: Icon(
                        _healthResult!.ok
                            ? LucideIcons.circleCheck
                            : LucideIcons.wifiOff,
                        size: 18,
                        color: _healthResult!.ok
                            ? AppColors.successText
                            : AppColors.dangerText,
                      ),
                    ),
                    const SizedBox(width: AppSpacing.sm),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: <Widget>[
                          Text(
                            _healthResult!.ok
                                ? 'Server Terhubung'
                                : 'Koneksi Gagal',
                            style: AppTypography.label.copyWith(
                              color: _healthResult!.ok
                                  ? AppColors.successText
                                  : AppColors.dangerText,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            _healthResult!.message,
                            style: AppTypography.caption.copyWith(
                              color: _healthResult!.ok
                                  ? AppColors.successText
                                  : AppColors.dangerText,
                            ),
                          ),
                          if (_healthResult!.ok &&
                              (_healthResult!.appName != null ||
                                  _healthResult!.latencyMs != null)) ...<Widget>[
                            const SizedBox(height: 4),
                            Text(
                              [
                                if (_healthResult!.appName != null)
                                  _healthResult!.appName!,
                                if (_healthResult!.timezone != null)
                                  _healthResult!.timezone!,
                                if (_healthResult!.latencyMs != null)
                                  '${_healthResult!.latencyMs} ms',
                              ].join(' • '),
                              style: AppTypography.tabular(
                                AppTypography.caption.copyWith(
                                  color: AppColors.successText,
                                  fontWeight: FontWeight.w600,
                                ),
                              ),
                            ),
                          ],
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
            const SizedBox(height: AppSpacing.lg),
            AppButton(
              label: 'Tes Koneksi Server',
              icon: LucideIcons.wifi,
              variant: AppButtonVariant.outline,
              isLoading: _isTesting,
              onPressed: _isSaving ? null : _testConnection,
            ),
            const SizedBox(height: AppSpacing.sm),
            AppButton(
              label: 'Simpan Alamat Server',
              icon: LucideIcons.check,
              variant: AppButtonVariant.primary,
              isLoading: _isSaving,
              onPressed: _isTesting ? null : _saveUrl,
            ),
          ],
        ),
      ),
    );
  }
}

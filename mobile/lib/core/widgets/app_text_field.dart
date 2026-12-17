import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';

/// Input teks standar dengan label selalu berada di atas field, tanda wajib (`*`),
/// teks bantu, tombol tampil/sembunyi kata sandi, dan pesan galat inline `#9A2E2A`.
class AppTextField extends StatefulWidget {
  const AppTextField({
    super.key,
    required this.label,
    this.controller,
    this.hintText,
    this.helperText,
    this.errorText,
    this.isRequired = false,
    this.isPassword = false,
    this.enabled = true,
    this.readOnly = false,
    this.keyboardType,
    this.textInputAction,
    this.inputFormatters,
    this.prefixIcon,
    this.maxLength,
    this.maxLines = 1,
    this.validator,
    this.onChanged,
    this.onFieldSubmitted,
    this.autofillHints,
    this.fillColor,
    this.autocorrect,
    this.enableSuggestions,
    this.textCapitalization = TextCapitalization.none,
  });

  final String label;
  final TextEditingController? controller;
  final String? hintText;
  final String? helperText;
  final String? errorText;
  final bool isRequired;
  final bool isPassword;
  final bool enabled;
  final bool readOnly;
  final TextInputType? keyboardType;
  final TextInputAction? textInputAction;
  final List<TextInputFormatter>? inputFormatters;
  final IconData? prefixIcon;
  final int? maxLength;
  final int maxLines;
  final FormFieldValidator<String>? validator;
  final ValueChanged<String>? onChanged;
  final ValueChanged<String>? onFieldSubmitted;
  final Iterable<String>? autofillHints;
  final Color? fillColor;
  final bool? autocorrect;
  final bool? enableSuggestions;
  final TextCapitalization textCapitalization;

  @override
  State<AppTextField> createState() => _AppTextFieldState();
}

class _AppTextFieldState extends State<AppTextField> {
  late bool _obscureText;

  @override
  void initState() {
    super.initState();
    _obscureText = widget.isPassword;
  }

  @override
  Widget build(BuildContext context) {
    final bool hasServerError =
        widget.errorText != null && widget.errorText!.trim().isNotEmpty;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: <Widget>[
        RichText(
          text: TextSpan(
            text: widget.label,
            style: AppTypography.label,
            children: widget.isRequired
                ? const <InlineSpan>[
                    TextSpan(
                      text: ' *',
                      style: TextStyle(color: AppColors.dangerText),
                    ),
                  ]
                : const <InlineSpan>[],
          ),
        ),
        const SizedBox(height: 6),
        TextFormField(
          controller: widget.controller,
          enabled: widget.enabled,
          readOnly: widget.readOnly,
          obscureText: widget.isPassword ? _obscureText : false,
          autocorrect: widget.autocorrect ??
              !(widget.isPassword ||
                  widget.keyboardType == TextInputType.emailAddress ||
                  widget.keyboardType == TextInputType.url),
          enableSuggestions: widget.enableSuggestions ??
              !(widget.isPassword ||
                  widget.keyboardType == TextInputType.emailAddress ||
                  widget.keyboardType == TextInputType.url),
          textCapitalization: widget.isPassword ||
                  widget.keyboardType == TextInputType.emailAddress ||
                  widget.keyboardType == TextInputType.url
              ? TextCapitalization.none
              : widget.textCapitalization,
          keyboardType: widget.keyboardType ??
              (widget.isPassword ? TextInputType.visiblePassword : null),
          textInputAction: widget.textInputAction,
          inputFormatters: widget.inputFormatters,
          maxLength: widget.maxLength,
          maxLines: widget.isPassword ? 1 : widget.maxLines,
          validator: widget.validator,
          onChanged: widget.onChanged,
          onFieldSubmitted: widget.onFieldSubmitted,
          autofillHints: widget.autofillHints,
          style: AppTypography.body.copyWith(
            color:
                widget.enabled ? AppColors.textPrimary : AppColors.textSecondary,
          ),
          decoration: InputDecoration(
            hintText: widget.hintText,
            helperText: hasServerError ? null : widget.helperText,
            counterText: '',
            fillColor: widget.enabled
                ? (widget.fillColor ?? AppColors.surface)
                : AppColors.mutedSurface,
            prefixIcon: widget.prefixIcon != null
                ? Icon(
                    widget.prefixIcon,
                    size: 18,
                    color: AppColors.textSecondary,
                  )
                : null,
            suffixIcon: widget.isPassword
                ? IconButton(
                    tooltip: _obscureText
                        ? 'Tampilkan kata sandi'
                        : 'Sembunyikan kata sandi',
                    onPressed: () {
                      setState(() {
                        _obscureText = !_obscureText;
                      });
                    },
                    icon: Icon(
                      _obscureText ? LucideIcons.eye : LucideIcons.eyeOff,
                      size: 18,
                      color: AppColors.textSecondary,
                    ),
                  )
                : null,
            errorText: hasServerError ? widget.errorText : null,
            errorMaxLines: 3,
          ),
        ),
      ],
    );
  }
}

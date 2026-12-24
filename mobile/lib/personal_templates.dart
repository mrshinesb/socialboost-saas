import 'package:flutter/material.dart';

import 'api.dart';
import 'ui.dart';

class PersonalTemplateStyle {
  const PersonalTemplateStyle({
    required this.background,
    required this.foreground,
    required this.accent,
    required this.border,
    this.serif = false,
    this.gradientEnd,
  });

  final Color background;
  final Color foreground;
  final Color accent;
  final Color border;
  final bool serif;
  final Color? gradientEnd;

  static const styles = {
    'studio': PersonalTemplateStyle(
      background: Color(0xffece6ff),
      foreground: Color(0xff181632),
      accent: Color(0xff4934c5),
      border: Color(0xffe4def4),
      gradientEnd: Color(0xffddf5e9),
    ),
    'midnight': PersonalTemplateStyle(
      background: Color(0xff101827),
      foreground: Color(0xfff2f7ff),
      accent: Color(0xffa6f3cc),
      border: Color(0xff344358),
      gradientEnd: Color(0xff10291f),
    ),
    'paper': PersonalTemplateStyle(
      background: Color(0xfff6ead8),
      foreground: Color(0xff312316),
      accent: Color(0xff744219),
      border: Color(0xffe7d8c6),
      serif: true,
    ),
    'notebook': PersonalTemplateStyle(
      background: Color(0xffeeebff),
      foreground: Color(0xff211d37),
      accent: Color(0xff5136ab),
      border: Color(0xffe1dbf3),
    ),
    'library': PersonalTemplateStyle(
      background: Color(0xffe5f1fb),
      foreground: Color(0xff132a3c),
      accent: Color(0xff235b87),
      border: Color(0xffcfe1ef),
    ),
    'focus': PersonalTemplateStyle(
      background: Color(0xfff3ede1),
      foreground: Color(0xff33291e),
      accent: Color(0xff695338),
      border: Color(0xffe2d9c8),
      serif: true,
    ),
  };

  static PersonalTemplateStyle forId(String id) =>
      styles[id] ?? styles['studio']!;

  String? get headingFamily => serif ? 'serif' : null;
}

class PersonalTemplateButton extends StatefulWidget {
  const PersonalTemplateButton({
    super.key,
    required this.api,
    required this.kind,
    required this.onSelected,
  });

  final Api api;
  final String kind;
  final ValueChanged<String> onSelected;

  @override
  State<PersonalTemplateButton> createState() => _PersonalTemplateButtonState();
}

class _PersonalTemplateButtonState extends State<PersonalTemplateButton> {
  bool _busy = false;

  Future<void> _choose() async {
    setState(() => _busy = true);
    try {
      final result = await widget.api.object('/page/personal-templates');
      if (!mounted) return;
      final catalog = result['data'][widget.kind] as Json;
      final options = catalog['options'] as Json;
      final selected = await showDialog<String>(
        context: context,
        builder: (context) => SimpleDialog(
          title: const Text('Choose a template'),
          children: [
            for (final option in options.entries)
              ListTile(
                leading: CircleAvatar(
                  backgroundColor: PersonalTemplateStyle.forId(option.key)
                      .background,
                  foregroundColor: PersonalTemplateStyle.forId(option.key)
                      .accent,
                  child: const Icon(Icons.palette_outlined),
                ),
                title: Text(textValue(option.value['name'])),
                subtitle: Text(textValue(option.value['description'])),
                trailing: catalog['selected'] == option.key
                    ? const Icon(Icons.check, semanticLabel: 'Selected')
                    : null,
                onTap: () => Navigator.pop(context, option.key),
              ),
          ],
        ),
      );
      if (!mounted || selected == null) return;
      if (selected == catalog['selected']) {
        widget.onSelected(selected);
        return;
      }
      final saved = await widget.api.object(
        '/page/personal-templates/${widget.kind}',
        method: 'PUT',
        body: {'template': selected},
      );
      if (mounted) widget.onSelected(saved['template'] as String);
    } catch (error) {
      if (mounted) notice(context, error);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => OutlinedButton.icon(
    onPressed: _busy ? null : _choose,
    icon: const Icon(Icons.palette_outlined),
    label: Text(_busy ? 'Please wait…' : 'Change template'),
  );
}

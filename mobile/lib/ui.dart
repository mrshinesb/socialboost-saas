import 'package:flutter/material.dart';

import 'api.dart';

const ink = Color(0xff171832);
const violet = Color(0xff5843d8);
const mint = Color(0xffc9f5d6);
const canvas = Color(0xfff7f6fb);
const mist = Color(0xffefebfb);
const edge = Color(0xffe4e0ef);

ThemeData cloudFolioTheme() {
  final scheme = ColorScheme.fromSeed(seedColor: violet);
  final field = OutlineInputBorder(
    borderRadius: BorderRadius.circular(14),
    borderSide: const BorderSide(color: edge),
  );
  final button = RoundedRectangleBorder(
    borderRadius: BorderRadius.circular(14),
  );

  return ThemeData(
    colorScheme: scheme,
    scaffoldBackgroundColor: canvas,
    appBarTheme: const AppBarTheme(
      backgroundColor: Color(0xfffcfbff),
      foregroundColor: ink,
      surfaceTintColor: Colors.transparent,
      titleTextStyle: TextStyle(
        color: ink,
        fontSize: 20,
        fontWeight: FontWeight.w700,
      ),
      shape: Border(bottom: BorderSide(color: edge)),
    ),
    cardTheme: CardThemeData(
      margin: const EdgeInsets.only(bottom: 10),
      color: Colors.white,
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: const BorderSide(color: edge),
      ),
    ),
    navigationBarTheme: const NavigationBarThemeData(
      backgroundColor: Colors.white,
      indicatorColor: mist,
      surfaceTintColor: Colors.transparent,
    ),
    navigationRailTheme: const NavigationRailThemeData(
      backgroundColor: Colors.white,
      indicatorColor: mist,
      selectedIconTheme: IconThemeData(color: violet),
      selectedLabelTextStyle: TextStyle(
        color: ink,
        fontWeight: FontWeight.w700,
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      border: field,
      enabledBorder: field,
      focusedBorder: field.copyWith(
        borderSide: const BorderSide(color: violet, width: 2),
      ),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: violet,
        minimumSize: const Size(0, 48),
        shape: button,
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: ink,
        minimumSize: const Size(0, 44),
        side: const BorderSide(color: edge),
        shape: button,
      ),
    ),
    snackBarTheme: SnackBarThemeData(
      backgroundColor: ink,
      behavior: SnackBarBehavior.floating,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
    ),
  );
}

String textValue(Object? value) => value?.toString() ?? '';
String money(Object? minor, Object? currency) =>
    '${textValue(currency)} ${((minor as num? ?? 0) / 100).toStringAsFixed(2)}';

void notice(BuildContext context, Object message) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(message.toString())));
}

Future<bool> confirm(BuildContext context, String question) async =>
    await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(question),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Confirm'),
          ),
        ],
      ),
    ) ??
    false;

class ScreenList extends StatelessWidget {
  const ScreenList({
    super.key,
    required this.children,
    this.refresh,
    this.maxWidth = 700,
  });

  final List<Widget> children;
  final Future<void> Function()? refresh;
  final double maxWidth;

  @override
  Widget build(BuildContext context) {
    final list = ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(20, 12, 20, 28),
      children: [
        Center(
          child: ConstrainedBox(
            constraints: BoxConstraints(maxWidth: maxWidth),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: children,
            ),
          ),
        ),
      ],
    );
    return refresh == null
        ? list
        : RefreshIndicator(onRefresh: refresh!, child: list);
  }
}

class Heading extends StatelessWidget {
  const Heading(this.title, {super.key, this.subtitle});

  final String title;
  final String? subtitle;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 16),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Semantics(
          header: true,
          child: Text(
            title,
            style: Theme.of(context).textTheme.headlineSmall?.copyWith(
              color: ink,
              fontWeight: FontWeight.w800,
              letterSpacing: -0.5,
            ),
          ),
        ),
        if (subtitle != null)
          Text(subtitle!, style: Theme.of(context).textTheme.bodyMedium),
      ],
    ),
  );
}

class ActionCard extends StatelessWidget {
  const ActionCard({
    super.key,
    required this.icon,
    required this.title,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Card(
    clipBehavior: Clip.antiAlias,
    child: ListTile(
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 3),
      leading: Container(
        width: 38,
        height: 38,
        decoration: BoxDecoration(
          color: mist,
          borderRadius: BorderRadius.circular(11),
        ),
        child: Icon(icon, size: 20, color: violet),
      ),
      title: Text(title, style: const TextStyle(fontWeight: FontWeight.w600)),
      trailing: const Icon(Icons.chevron_right, size: 20),
      onTap: onTap,
    ),
  );
}

class PublicationStatus extends StatelessWidget {
  const PublicationStatus({super.key, required this.published});

  final bool published;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
    decoration: BoxDecoration(
      color: published ? const Color(0xffe4f6ec) : mist,
      borderRadius: BorderRadius.circular(999),
    ),
    child: Text(
      published ? 'Published' : 'Private',
      style: TextStyle(
        fontSize: 12,
        fontWeight: FontWeight.w700,
        color: published ? const Color(0xff1d6848) : ink,
      ),
    ),
  );
}

class LoadView<T> extends StatelessWidget {
  const LoadView({
    super.key,
    required this.future,
    required this.retry,
    required this.builder,
  });

  final Future<T> future;
  final VoidCallback retry;
  final Widget Function(T data) builder;

  @override
  Widget build(BuildContext context) => FutureBuilder<T>(
    future: future,
    builder: (context, snapshot) {
      if (snapshot.connectionState == ConnectionState.waiting &&
          !snapshot.hasData) {
        return const Center(child: CircularProgressIndicator());
      }
      if (snapshot.hasError) {
        return Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(snapshot.error.toString(), textAlign: TextAlign.center),
                const SizedBox(height: 12),
                OutlinedButton(
                  onPressed: retry,
                  child: const Text('Try again'),
                ),
              ],
            ),
          ),
        );
      }
      return builder(snapshot.requireData);
    },
  );
}

class Editor extends StatefulWidget {
  const Editor({
    super.key,
    required this.title,
    required this.content,
    required this.save,
    this.label = 'Save',
  });
  final String title;
  final Widget content;
  final Future<void> Function() save;
  final String label;

  @override
  State<Editor> createState() => _EditorState();
}

class _EditorState extends State<Editor> {
  final _form = GlobalKey<FormState>();
  bool _busy = false;
  String? _error;

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    _form.currentState!.save();
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.save();
      if (mounted) Navigator.pop(context, true);
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error.toString();
        _busy = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) => PopScope(
    canPop: !_busy,
    child: Scaffold(
      appBar: AppBar(title: Text(widget.title)),
      body: ScreenList(
        children: [
          Form(key: _form, child: widget.content),
          if (_error != null) ...[
            const SizedBox(height: 12),
            Text(
              _error!,
              style: TextStyle(color: Theme.of(context).colorScheme.error),
            ),
          ],
          const SizedBox(height: 20),
          FilledButton(
            onPressed: _busy ? null : _submit,
            child: Text(_busy ? 'Please wait…' : widget.label),
          ),
        ],
      ),
    ),
  );
}

Widget field(
  String label,
  void Function(String) save, {
  Object? value,
  bool required = false,
  bool secret = false,
  int lines = 1,
  TextInputType? keyboard,
}) => Padding(
  padding: const EdgeInsets.only(bottom: 12),
  child: TextFormField(
    initialValue: textValue(value),
    decoration: InputDecoration(labelText: label),
    obscureText: secret,
    maxLines: lines,
    keyboardType: keyboard,
    validator: required
        ? (input) => (input?.trim().isEmpty ?? true)
              ? 'Enter ${label.toLowerCase()}.'
              : null
        : null,
    onSaved: (input) => save(secret ? input ?? '' : input?.trim() ?? ''),
  ),
);

Future<bool> edit(BuildContext context, Editor editor) async =>
    await Navigator.of(context)
        .push<bool>(MaterialPageRoute(builder: (_) => editor)) ??
    false;

class PrivateImage extends StatefulWidget {
  const PrivateImage({
    super.key,
    required this.api,
    required this.path,
    this.fit = BoxFit.contain,
  });

  final Api api;
  final String path;
  final BoxFit fit;

  @override
  State<PrivateImage> createState() => _PrivateImageState();
}

class _PrivateImageState extends State<PrivateImage> {
  late var _image = widget.api.media(widget.path);

  @override
  void didUpdateWidget(PrivateImage oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.path != widget.path || oldWidget.api != widget.api) {
      _image = widget.api.media(widget.path);
    }
  }

  @override
  Widget build(BuildContext context) => FutureBuilder(
    future: _image,
    builder: (context, snapshot) {
      if (snapshot.hasError) {
        return const Center(child: Icon(Icons.broken_image_outlined));
      }
      if (!snapshot.hasData) {
        return const Center(child: CircularProgressIndicator(strokeWidth: 2));
      }
      return LayoutBuilder(
        builder: (context, constraints) {
          final width = constraints.hasBoundedWidth
              ? (constraints.maxWidth * MediaQuery.devicePixelRatioOf(context))
                    .round()
                    .clamp(1, 1200)
                    .toInt()
              : null;
          return Image.memory(
            snapshot.requireData,
            fit: widget.fit,
            width: double.infinity,
            cacheWidth: width,
          );
        },
      );
    },
  );
}

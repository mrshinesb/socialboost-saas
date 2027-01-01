import 'package:flutter/material.dart';

import 'api.dart';

const ink = Color(0xff171832);
const violet = Color(0xff5843d8);
const mint = Color(0xffc9f5d6);
const canvas = Color(0xfff4f2f8);
const mist = Color(0xffefebfb);
const edge = Color(0xffe4e0ef);
const _headerInk = Color(0xff1d1535);
const headerText = Color(0xffe6ddfa);
const headerGradient = LinearGradient(
  begin: Alignment.topLeft,
  end: Alignment.bottomRight,
  colors: [_headerInk, Color(0xff46317a)],
);

final mintButtonStyle = FilledButton.styleFrom(
  backgroundColor: mint,
  foregroundColor: const Color(0xff192a23),
);

final headerButtonStyle = OutlinedButton.styleFrom(
  foregroundColor: Colors.white,
  side: const BorderSide(color: Color(0xffb6a2df)),
);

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
        borderRadius: BorderRadius.circular(20),
        side: const BorderSide(color: edge),
      ),
    ),
    navigationBarTheme: const NavigationBarThemeData(
      backgroundColor: Colors.white,
      indicatorColor: mint,
      surfaceTintColor: Colors.transparent,
    ),
    navigationRailTheme: const NavigationRailThemeData(
      backgroundColor: Colors.white,
      indicatorColor: mint,
      selectedIconTheme: IconThemeData(color: violet),
      selectedLabelTextStyle: TextStyle(
        color: ink,
        fontWeight: FontWeight.w700,
      ),
    ),
    listTileTheme: const ListTileThemeData(
      iconColor: violet,
      textColor: ink,
      contentPadding: EdgeInsets.symmetric(horizontal: 16, vertical: 4),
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
    progressIndicatorTheme: const ProgressIndicatorThemeData(color: violet),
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
    final wide = MediaQuery.sizeOf(context).width >= 760;
    final list = ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: wide
          ? const EdgeInsets.fromLTRB(28, 22, 28, 36)
          : const EdgeInsets.fromLTRB(16, 16, 16, 28),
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
    return SafeArea(
      top: false,
      bottom: false,
      child: refresh == null
          ? list
          : RefreshIndicator(onRefresh: refresh!, child: list),
    );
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

class PageReveal extends StatelessWidget {
  const PageReveal({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    if (MediaQuery.disableAnimationsOf(context)) return child;
    return TweenAnimationBuilder<double>(
      tween: Tween(begin: 0, end: 1),
      duration: const Duration(milliseconds: 260),
      curve: Curves.easeOutCubic,
      child: child,
      builder: (context, progress, child) => Opacity(
        opacity: .7 + progress * .3,
        child: Transform.translate(
          offset: Offset(0, 8 * (1 - progress)),
          child: child,
        ),
      ),
    );
  }
}

class PageHeader extends StatelessWidget {
  const PageHeader({
    super.key,
    required this.title,
    required this.icon,
    this.subtitle,
    this.status,
    this.actions = const [],
  });

  final String title;
  final IconData icon;
  final String? subtitle;
  final Widget? status;
  final List<Widget> actions;

  @override
  Widget build(BuildContext context) => PageReveal(
    child: Container(
      padding: const EdgeInsets.all(22),
      decoration: BoxDecoration(
        gradient: headerGradient,
        borderRadius: BorderRadius.circular(26),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 12,
            runSpacing: 8,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              ActionIcon(
                icon,
                background: const Color(0xff514073),
                color: mint,
              ),
              ?status,
            ],
          ),
          const SizedBox(height: 12),
          Semantics(
            header: true,
            child: Text(
              title,
              style: const TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w800,
                fontSize: 32,
                letterSpacing: -.8,
                height: 1.12,
              ),
            ),
          ),
          if (subtitle case final text? when text.isNotEmpty) ...[
            const SizedBox(height: 6),
            Text(text, style: const TextStyle(color: headerText)),
          ],
          if (actions.isNotEmpty) ...[
            const SizedBox(height: 18),
            Wrap(spacing: 8, runSpacing: 8, children: actions),
          ],
        ],
      ),
    ),
  );
}

class ActionIcon extends StatelessWidget {
  const ActionIcon(
    this.icon, {
    super.key,
    this.background = mist,
    this.color = violet,
  });

  final IconData icon;
  final Color background;
  final Color color;

  @override
  Widget build(BuildContext context) => Container(
    width: 40,
    height: 40,
    decoration: BoxDecoration(
      color: background,
      borderRadius: BorderRadius.circular(12),
    ),
    child: Icon(icon, size: 21, color: color),
  );
}

class ActionTile extends StatelessWidget {
  const ActionTile({
    super.key,
    required this.icon,
    required this.title,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => ListTile(
    contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
    leading: ActionIcon(icon),
    title: Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
    trailing: const Icon(Icons.arrow_forward_rounded, size: 19),
    onTap: onTap,
  );
}

class ActionGroup extends StatelessWidget {
  const ActionGroup({super.key, required this.actions});

  final List<ActionTile> actions;

  @override
  Widget build(BuildContext context) => Card(
    margin: EdgeInsets.zero,
    clipBehavior: Clip.antiAlias,
    child: Column(
      children: [
        for (var index = 0; index < actions.length; index++) ...[
          if (index > 0)
            const Padding(
              padding: EdgeInsets.symmetric(horizontal: 16),
              child: Divider(height: 1, color: edge),
            ),
          actions[index],
        ],
      ],
    ),
  );
}

class MetricTiles extends StatelessWidget {
  const MetricTiles({super.key, required this.metrics});

  final List<(String, Object?, IconData)> metrics;

  static const _colors = [
    (Color(0xffece6ff), Color(0xff4d359c)),
    (Color(0xffdef2e9), Color(0xff1d6448)),
    (Color(0xffffeadc), Color(0xff90481f)),
  ];

  @override
  Widget build(BuildContext context) => LayoutBuilder(
    builder: (context, constraints) {
      final minimum =
          100 *
          metrics.length *
          MediaQuery.textScalerOf(context).scale(13) /
          13;
      final compact = constraints.maxWidth < minimum;
      final tiles = metrics.indexed.map((entry) {
        final (index, (label, value, icon)) = entry;
        final (background, foreground) = _colors[index % _colors.length];
        return _MetricTile(
          icon: icon,
          value: textValue(value ?? '—'),
          label: label,
          background: background,
          foreground: foreground,
          compact: compact,
        );
      }).toList();
      if (compact) return Column(spacing: 8, children: tiles);
      return IntrinsicHeight(
        child: Row(
          spacing: 8,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [for (final tile in tiles) Expanded(child: tile)],
        ),
      );
    },
  );
}

class _MetricTile extends StatelessWidget {
  const _MetricTile({
    required this.icon,
    required this.value,
    required this.label,
    required this.background,
    required this.foreground,
    required this.compact,
  });

  final IconData icon;
  final String value;
  final String label;
  final Color background;
  final Color foreground;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final symbol = Icon(icon, size: 21, color: foreground);
    final number = Text(
      value,
      style: TextStyle(
        color: foreground,
        fontSize: 28,
        height: 1.1,
        fontWeight: FontWeight.w800,
      ),
    );
    final caption = Text(
      label,
      style: TextStyle(
        color: foreground,
        fontSize: 13,
        fontWeight: FontWeight.w600,
      ),
    );
    return DecoratedBox(
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(18),
      ),
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: compact
            ? Row(
                spacing: 10,
                children: [
                  symbol,
                  Expanded(child: caption),
                  Flexible(child: number),
                ],
              )
            : Column(
                spacing: 8,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [symbol, number, caption],
              ),
      ),
    );
  }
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
        return const Center(
          child: CircularProgressIndicator(semanticsLabel: 'Loading'),
        );
      }
      if (snapshot.hasError) {
        return ScreenList(
          maxWidth: 480,
          children: [
            Card(
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  spacing: 12,
                  children: [
                    const ActionIcon(Icons.cloud_off_outlined),
                    Semantics(
                      liveRegion: true,
                      child: Text(snapshot.error.toString()),
                    ),
                    OutlinedButton.icon(
                      onPressed: retry,
                      icon: const Icon(Icons.refresh),
                      label: const Text('Try again'),
                    ),
                  ],
                ),
              ),
            ),
          ],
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
        maxWidth: 620,
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Form(key: _form, child: widget.content),
                  if (_error != null) ...[
                    const SizedBox(height: 12),
                    Text(
                      _error!,
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.error,
                      ),
                    ),
                  ],
                  const SizedBox(height: 12),
                  FilledButton(
                    onPressed: _busy ? null : _submit,
                    child: Text(_busy ? 'Please wait…' : widget.label),
                  ),
                ],
              ),
            ),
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

import 'package:flutter/material.dart';

import 'api.dart';

const ink = Color(0xff171832);
const violet = Color(0xff5843d8);
const mint = Color(0xffc9f5d6);
const canvas = Color(0xfff6f6fb);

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
  const ScreenList({super.key, required this.children, this.refresh});

  final List<Widget> children;
  final Future<void> Function()? refresh;

  @override
  Widget build(BuildContext context) {
    final list = ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(20, 12, 20, 28),
      children: [
        Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 700),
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
        Text(
          title,
          style: Theme.of(context).textTheme.headlineSmall
              ?.copyWith(fontWeight: FontWeight.w800),
        ),
        if (subtitle != null)
          Text(subtitle!, style: Theme.of(context).textTheme.bodyMedium),
      ],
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
      return Image.memory(
        snapshot.requireData,
        fit: widget.fit,
        width: double.infinity,
      );
    },
  );
}

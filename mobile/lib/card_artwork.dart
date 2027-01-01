import 'dart:convert';
import 'dart:math' as math;

import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:image/image.dart' as img;
import 'package:image_picker/image_picker.dart';

import 'api.dart';
import 'ui.dart';

enum CardImageSlot {
  logo('User logo', 256),
  front('Front logo', 128),
  back('Back photo', 320);

  const CardImageSlot(this.label, this.pixels);
  final String label;
  final int pixels;
}

class CardArtwork {
  const CardArtwork([this.images = const {}]);

  final Map<CardImageSlot, MemoryImage> images;

  MemoryImage? forSide({required bool back}) =>
      images[back ? CardImageSlot.back : CardImageSlot.front] ??
      images[CardImageSlot.logo];

  static const _storage = FlutterSecureStorage(
    aOptions: AndroidOptions(encryptedSharedPreferences: true),
  );

  static String? _key(Api api, Json page) {
    final id = page['id'] ?? page['public_url'];
    return id == null ? null : 'visiting-card-artwork:${api.base}:$id';
  }

  static Future<CardArtwork> load(Api api, Json page) async {
    final key = _key(api, page);
    final value = key == null ? null : await _storage.read(key: key);
    if (value == null) return const CardArtwork();
    final stored = jsonDecode(value) as Map<String, dynamic>;
    return CardArtwork({
      for (final slot in CardImageSlot.values)
        if (stored[slot.name] case final String encoded)
          slot: MemoryImage(base64Decode(encoded)),
    });
  }

  Future<void> save(Api api, Json page) async {
    final key = _key(api, page);
    if (key == null)
      throw StateError('This visiting card has no saved profile.');
    await _storage.write(
      key: key,
      value: jsonEncode({
        for (final entry in images.entries)
          entry.key.name: base64Encode(entry.value.bytes),
      }),
    );
  }
}

Uint8List _cropImage(({Uint8List bytes, int size}) input) {
  final source = img.decodeImage(input.bytes);
  if (source == null) throw const FormatException('Choose a supported photo.');
  final upright = img.bakeOrientation(source);
  final cropped = img.copyResizeCropSquare(
    upright,
    size: math.min(input.size, math.min(upright.width, upright.height)),
    interpolation: img.Interpolation.average,
  );
  // Use JPEG for photos and keep transparency for artwork that needs it.
  return cropped.hasAlpha
      ? img.encodePng(cropped, level: 9)
      : img.encodeJpg(cropped, quality: 72);
}

class CardArtworkFields extends StatefulWidget {
  const CardArtworkFields({
    super.key,
    required this.initial,
    required this.onChanged,
  });

  final CardArtwork initial;
  final ValueChanged<CardArtwork> onChanged;

  @override
  State<CardArtworkFields> createState() => _CardArtworkFieldsState();
}

class _CardArtworkFieldsState extends State<CardArtworkFields> {
  late final _images = {...widget.initial.images};
  bool _picking = false;

  void _update(CardImageSlot slot, MemoryImage? image) {
    setState(() {
      if (image == null) {
        _images.remove(slot);
      } else {
        _images[slot] = image;
      }
    });
    widget.onChanged(CardArtwork(Map.unmodifiable(_images)));
  }

  Future<void> _pick(CardImageSlot slot) async {
    setState(() => _picking = true);
    try {
      final photo = await ImagePicker().pickImage(
        source: ImageSource.gallery,
        maxWidth: 1200,
        maxHeight: 1200,
      );
      if (photo == null) return;
      final bytes = await compute(_cropImage, (
        bytes: await photo.readAsBytes(),
        size: slot.pixels,
      ));
      if (mounted) _update(slot, MemoryImage(bytes));
    } catch (error) {
      if (mounted) notice(context, error);
    } finally {
      if (mounted) setState(() => _picking = false);
    }
  }

  @override
  Widget build(BuildContext context) => FormField<void>(
    validator: (_) =>
        _picking ? 'Wait for the photo to finish processing.' : null,
    builder: (field) => Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        for (final slot in CardImageSlot.values)
          ListTile(
            contentPadding: EdgeInsets.zero,
            leading: CircleAvatar(
              foregroundImage: _images[slot] ?? _images[CardImageSlot.logo],
              child: const Icon(Icons.image_outlined),
            ),
            title: Text(slot.label),
            subtitle: Text(
              _images.containsKey(slot)
                  ? 'Custom image'
                  : slot == CardImageSlot.logo
                  ? 'Default: your initials'
                  : 'Default: user logo',
            ),
            onTap: _picking ? null : () => _pick(slot),
            trailing: _images.containsKey(slot)
                ? IconButton(
                    tooltip: 'Reset ${slot.label.toLowerCase()}',
                    onPressed: _picking ? null : () => _update(slot, null),
                    icon: const Icon(Icons.restart_alt),
                  )
                : const Icon(Icons.add_photo_alternate_outlined),
          ),
        if (field.hasError) Text(field.errorText!),
        const SizedBox(height: 12),
      ],
    ),
  );
}

import 'package:flutter/material.dart';

import 'api.dart';
import 'card_artwork.dart';
import 'ui.dart';

Future<bool> editProfile(
  BuildContext context,
  Api api,
  Json page,
  Json languages, {
  bool visitingCard = false,
  String? title,
}) async {
  final initialArtwork = visitingCard
      ? await CardArtwork.load(api, page)
      : const CardArtwork();
  if (!context.mounted) return false;
  var artwork = initialArtwork;
  final data = <String, dynamic>{
    'published': page['published'],
    'public_language': page['public_language'],
  };
  return edit(
    context,
    Editor(
      title: title ?? (visitingCard ? 'Edit card details' : 'Edit public page'),
      content: Column(
        children: [
          if (visitingCard)
            CardArtworkFields(
              initial: initialArtwork,
              onChanged: (value) => artwork = value,
            ),
          field(
            'Display name',
            (v) => data['display_name'] = v,
            value: page['display_name'],
            required: true,
          ),
          field(
            'Headline',
            (v) => data['headline'] = v,
            value: page['headline'],
            required: true,
          ),
          field(
            'Bio',
            (v) => data['bio'] = v,
            value: page['bio'],
            lines: 4,
            required: true,
          ),
          field(
            'Location',
            (v) => data['location'] = v,
            value: page['location'],
            required: true,
          ),
          field(
            'Address',
            (v) => data['address'] = v,
            value: page['address'],
            required: true,
          ),
          field(
            'Mobile number',
            (v) => data['phone'] = v,
            value: page['phone'],
            required: true,
            keyboard: TextInputType.phone,
          ),
          field(
            'Brand line',
            (v) => data['brand_line'] = v,
            value: page['brand_line'],
          ),
          field(
            'Card tagline',
            (v) => data['tagline'] = v,
            value: page['tagline'],
          ),
          field(
            'Website',
            (v) => data['website'] = v,
            value: page['website'],
            keyboard: TextInputType.url,
          ),
          DropdownButtonFormField<String>(
            isExpanded: true,
            initialValue: page['public_language'] as String? ?? '',
            decoration: const InputDecoration(labelText: 'Public language'),
            items: [
              const DropdownMenuItem(
                value: '',
                child: Text('Use account language'),
              ),
              for (final entry in languages.entries)
                DropdownMenuItem(
                  value: entry.key,
                  child: Text(textValue(entry.value)),
                ),
            ],
            onChanged: (value) =>
                data['public_language'] = value == '' ? null : value,
          ),
          const SizedBox(height: 12),
          StatefulBuilder(
            builder: (context, update) => SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: const Text('Published'),
              value: data['published'] == true,
              onChanged: (value) => update(() => data['published'] = value),
            ),
          ),
        ],
      ),
      save: () async {
        if (visitingCard) {
          data['visiting_card_artwork'] = artwork.toPayload();
        }
        await api.request('/page', method: 'PUT', body: data);
      },
    ),
  );
}

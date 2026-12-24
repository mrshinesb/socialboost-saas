import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';

import 'api.dart';
import 'profile_views.dart';
import 'ui.dart';
import 'web_page.dart';
import 'workspace.dart';

class PublicPage extends StatefulWidget {
  const PublicPage({super.key, required this.api});
  final Api api;

  @override
  State<PublicPage> createState() => _PublicPageState();
}

class _PublicPageState extends State<PublicPage> {
  late var _page = _load();
  bool _mediaBusy = false;

  Future<({Json page, Json preferences})> _load() async {
    final results = await Future.wait([
      widget.api.object('/page'),
      widget.api.object('/preferences'),
    ]);
    return (page: results.first['data'] as Json, preferences: results.last);
  }

  Future<void> _refresh() async {
    setState(() {
      _page = _load();
    });
    try {
      await _page;
    } catch (_) {
      // LoadView displays the request error.
    }
  }

  Future<void> _profile(Json page, Json languages) async {
    final data = <String, dynamic>{
      'published': page['published'],
      'public_language': page['public_language'],
    };
    final saved = await edit(
      context,
      Editor(
        title: 'Edit public page',
        content: Column(
          children: [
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
            ),
            field('Bio', (v) => data['bio'] = v, value: page['bio'], lines: 4),
            field(
              'Location',
              (v) => data['location'] = v,
              value: page['location'],
            ),
            field(
              'Website',
              (v) => data['website'] = v,
              value: page['website'],
              keyboard: TextInputType.url,
            ),
            DropdownButtonFormField<String>(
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
        save: () async =>
            widget.api.request('/page', method: 'PUT', body: data),
      ),
    );
    if (mounted && saved) await _refresh();
  }

  Future<void> _switchCategory(bool cafe) async {
    if (!await confirm(
          context,
          cafe ? 'Switch to a portfolio?' : 'Switch to a café menu?',
        ) ||
        !mounted) {
      return;
    }
    try {
      await widget.api.request(
        '/page/category',
        method: 'PUT',
        body: {'category': cafe ? 'personal' : 'cafe'},
      );
      if (mounted) await _refresh();
    } catch (error) {
      if (mounted) notice(context, error);
    }
  }

  Future<void> _video({bool remove = false}) async {
    if (_mediaBusy) return;
    setState(() => _mediaBusy = true);
    try {
      if (remove) {
        if (!await confirm(context, 'Remove your profile video?') || !mounted) {
          return;
        }
        await widget.api.request('/page/video', method: 'DELETE');
      } else {
        final file = await ImagePicker().pickVideo(source: ImageSource.gallery);
        if (file == null || !mounted) return;
        await widget.api.upload('/page/video', 'video', file);
      }
      if (mounted) await _refresh();
    } catch (error) {
      if (mounted) notice(context, error);
    } finally {
      if (mounted) setState(() => _mediaBusy = false);
    }
  }

  Future<void> _share(BuildContext context, Json page) async {
    final url = textValue(page['public_url']);
    await showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Page QR code'),
        content: SizedBox(
          width: 280,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              AspectRatio(
                aspectRatio: 1,
                child: PrivateImage(api: widget.api, path: '/page/qr.png'),
              ),
              const SizedBox(height: 10),
              Text(
                page['published'] == true
                    ? url
                    : 'Publish your page to make this link public.',
                textAlign: TextAlign.center,
              ),
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: () async {
              await Clipboard.setData(ClipboardData(text: url));
              if (context.mounted) {
                Navigator.pop(context);
                if (mounted) notice(this.context, 'Page link copied.');
              }
            },
            child: const Text('Copy link'),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(context),
            child: const Text('Done'),
          ),
        ],
      ),
    );
  }

  Future<void> _openPage() async {
    try {
      final response = await widget.api.object('/page');
      final page = response['data'] as Json;
      if (!mounted) return;
      final preview = page['owner_preview_url'] as String?;
      if (preview == null) {
        notice(context, 'Publish your page to open it here.');
        return;
      }
      await openWebPage(
        context,
        widget.api,
        Uri.tryParse(preview),
        'Public page',
      );
    } catch (error) {
      if (mounted) notice(context, error);
    }
  }

  @override
  Widget build(BuildContext context) => LoadView(
    future: _page,
    retry: _refresh,
    builder: (data) {
      final page = data.page;
      final cafe = page['category'] == 'cafe';
      final hasVideo = page['video_url'] != null;
      return ScreenList(
        refresh: _refresh,
        children: [
          Heading(cafe ? 'Café menu' : 'Portfolio'),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Chip(
                    label: Text(
                      page['published'] == true ? 'Published' : 'Private',
                    ),
                    backgroundColor: page['published'] == true ? mint : null,
                  ),
                  const SizedBox(height: 8),
                  Text(
                    textValue(page['display_name']),
                    style: Theme.of(context).textTheme.headlineSmall
                        ?.copyWith(fontWeight: FontWeight.w800),
                  ),
                  if (textValue(page['headline']).isNotEmpty)
                    Text(textValue(page['headline'])),
                  const SizedBox(height: 14),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      FilledButton(
                        onPressed: () => _profile(
                          page,
                          data.preferences['languages'] as Json,
                        ),
                        child: const Text('Edit page'),
                      ),
                      OutlinedButton.icon(
                        onPressed: () => _share(context, page),
                        icon: const Icon(Icons.qr_code_2),
                        label: const Text('Share QR'),
                      ),
                      if (page['published'] == true)
                        TextButton.icon(
                          onPressed: _openPage,
                          icon: const Icon(Icons.language),
                          label: const Text('Open page'),
                        ),
                    ],
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: 12),
          Card(
            child: ListTile(
              leading: const Icon(Icons.visibility_outlined),
              title: const Text('Profile views'),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => ProfileViews(api: widget.api),
                ),
              ),
            ),
          ),
          Card(
            child: ListTile(
              leading: Icon(
                cafe ? Icons.restaurant_menu : Icons.collections_outlined,
              ),
              title: Text(cafe ? 'Manage menu items' : 'Manage projects'),
              trailing: const Icon(Icons.chevron_right),
              onTap: () => Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => PageItems(
                    api: widget.api,
                    cafe: cafe,
                    currencies: data.preferences['currencies'] as Json,
                  ),
                ),
              ),
            ),
          ),
          Card(
            child: ListTile(
              leading: const Icon(Icons.video_library_outlined),
              title: Text(
                hasVideo ? 'Replace profile video' : 'Upload profile video',
              ),
              subtitle: const Text('Up to 5 seconds and 5 MB'),
              onTap: _mediaBusy ? null : () => _video(),
              trailing: _mediaBusy
                  ? const SizedBox.square(
                      dimension: 18,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : hasVideo
                  ? IconButton(
                      tooltip: 'Remove video',
                      onPressed: () => _video(remove: true),
                      icon: const Icon(Icons.delete_outline),
                    )
                  : null,
            ),
          ),
          Card(
            child: ListTile(
              leading: const Icon(Icons.swap_horiz),
              title: Text(cafe ? 'Switch to portfolio' : 'Switch to café menu'),
              onTap: () => _switchCategory(cafe),
            ),
          ),
        ],
      );
    },
  );
}

class PageItems extends StatelessWidget {
  const PageItems({
    super.key,
    required this.api,
    required this.cafe,
    required this.currencies,
  });
  final Api api;
  final bool cafe;
  final Json currencies;

  Future<bool> _edit(BuildContext context, [Json? item]) {
    final id = item?['id'];
    final data = <String, dynamic>{};
    final currency = item?['currency'] as String? ?? '';
    if (currency.isNotEmpty) data['currency'] = currency;
    XFile? photo;
    final path = id == null ? '/page/items' : '/page/items/$id';
    return edit(
      context,
      Editor(
        title: id == null
            ? (cafe ? 'New menu item' : 'New project')
            : 'Edit item',
        content: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            field(
              'Title',
              (v) => data['title'] = v,
              value: item?['title'],
              required: true,
            ),
            field(
              'Description',
              (v) => data['description'] = v,
              value: item?['description'],
              lines: 4,
            ),
            if (cafe) ...[
              field(
                'Price',
                (v) => data['price'] = v.replaceAll(',', '.'),
                value: item?['price_minor'] == null
                    ? ''
                    : ((item!['price_minor'] as num) / 100).toStringAsFixed(2),
                required: true,
                keyboard: const TextInputType.numberWithOptions(decimal: true),
              ),
              DropdownButtonFormField<String>(
                initialValue: currency,
                decoration: const InputDecoration(labelText: 'Currency'),
                items: [
                  const DropdownMenuItem(
                    value: '',
                    child: Text('Use saved or default currency'),
                  ),
                  for (final code in currencies.keys)
                    DropdownMenuItem(value: code, child: Text(code)),
                ],
                onChanged: (value) {
                  if (value == '') {
                    data.remove('currency');
                  } else {
                    data['currency'] = value;
                  }
                },
              ),
            ] else
              field(
                'Project link',
                (v) => data['url'] = v,
                value: item?['url'],
                keyboard: TextInputType.url,
              ),
            const SizedBox(height: 12),
            StatefulBuilder(
              builder: (context, update) => OutlinedButton.icon(
                icon: const Icon(Icons.image_outlined),
                label: Text(photo?.name ?? 'Choose photo'),
                onPressed: () async {
                  try {
                    final chosen = await ImagePicker().pickImage(
                      source: ImageSource.gallery,
                      maxWidth: 1600,
                      imageQuality: 85,
                    );
                    if (context.mounted && chosen != null) {
                      update(() => photo = chosen);
                    }
                  } catch (error) {
                    if (context.mounted) notice(context, error);
                  }
                },
              ),
            ),
          ],
        ),
        save: () async {
          if (photo case final selected?) {
            await api.upload(
              path,
              'photo',
              selected,
              fields: {
                if (id != null) '_method': 'PUT',
                for (final entry in data.entries)
                  entry.key: textValue(entry.value),
              },
            );
          } else {
            await api.request(
              path,
              method: id == null ? 'POST' : 'PUT',
              body: data,
            );
          }
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(cafe ? 'Menu' : 'Portfolio')),
    body: Records(
      api: api,
      path: '/page/items',
      title: cafe ? 'Menu items' : 'Projects',
      empty: cafe ? 'Your menu is empty.' : 'Your portfolio is empty.',
      addLabel: cafe ? 'Add menu item' : 'Add project',
      create: () => _edit(context),
      tile: (item, refresh) => ListTile(
        leading: item['photo_url'] == null
            ? const Icon(Icons.image_outlined)
            : SizedBox.square(
                dimension: 42,
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(8),
                  child: PrivateImage(
                    key: ObjectKey(item),
                    api: api,
                    path: '/page/items/${item['id']}/photo',
                    fit: BoxFit.cover,
                  ),
                ),
              ),
        title: Text(textValue(item['title'])),
        subtitle: Text(
          cafe
              ? money(item['price_minor'], item['currency'])
              : textValue(item['description']),
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
        ),
        onTap: () async {
          if (await _edit(context, item)) await refresh();
        },
        trailing: IconButton(
          tooltip: 'Delete item',
          icon: const Icon(Icons.delete_outline),
          onPressed: () async {
            if (!await confirm(context, 'Delete this item?') ||
                !context.mounted) {
              return;
            }
            try {
              await api.request('/page/items/${item['id']}', method: 'DELETE');
              if (context.mounted) await refresh();
            } catch (error) {
              if (context.mounted) notice(context, error);
            }
          },
        ),
      ),
    ),
  );
}

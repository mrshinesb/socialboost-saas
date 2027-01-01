import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';

import 'api.dart';
import 'personal_pages.dart';
import 'profile_views.dart';
import 'profile_editor.dart';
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

  Future<({Json page, Json preferences})> _load({bool refresh = false}) async {
    final results = await Future.wait([
      widget.api.snapshot('/page', refresh: refresh),
      widget.api.snapshot('/preferences', refresh: refresh),
    ]);
    return (page: results.first['data'] as Json, preferences: results.last);
  }

  Future<void> _refresh() async {
    setState(() {
      _page = _load(refresh: true);
    });
    try {
      await _page;
    } catch (_) {
      // LoadView displays the request error.
    }
  }

  Future<void> _profile(
    Json page,
    Json languages, {
    bool visitingCard = false,
  }) async {
    try {
      final saved = await editProfile(
        context,
        widget.api,
        page,
        languages,
        visitingCard: visitingCard,
      );
      if (mounted && saved) await _refresh();
    } catch (error) {
      if (mounted) notice(context, error);
    }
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

  @override
  Widget build(BuildContext context) => LoadView(
    future: _page,
    retry: _refresh,
    builder: (data) {
      final page = data.page;
      final cafe = page['category'] == 'cafe';
      return ScreenList(
        refresh: _refresh,
        children: [
          if (cafe) const Heading('Café menu'),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(20),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  PublicationStatus(published: page['published'] == true),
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
                      if (cafe && page['published'] == true)
                        TextButton.icon(
                          onPressed: () =>
                              openPortfolioPreview(context, widget.api),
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
          if (page['category'] == 'personal') ...[
            Card(
              child: ListTile(
                leading: const Icon(Icons.collections_outlined),
                title: const Text('Portfolio'),
                trailing: const Icon(Icons.chevron_right),
                onTap: () => openPortfolioPreview(
                  context,
                  widget.api,
                  title: 'Portfolio',
                ),
              ),
            ),
            Card(
              child: ListTile(
                leading: const Icon(Icons.badge_outlined),
                title: const Text('Visiting Card'),
                trailing: const Icon(Icons.chevron_right),
                onTap: () async {
                  final editProfile = await Navigator.push<bool>(
                    context,
                    MaterialPageRoute(
                      builder: (_) => VisitingCard(
                        api: widget.api,
                        page: page,
                        onTemplateChanged: (template) =>
                            page['visiting_card_template'] = template,
                      ),
                    ),
                  );
                  if (mounted && editProfile == true) {
                    await _profile(
                      page,
                      data.preferences['languages'] as Json,
                      visitingCard: true,
                    );
                  }
                },
              ),
            ),
          ],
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

class EditPortfolio extends StatefulWidget {
  const EditPortfolio({super.key, required this.api});

  final Api api;

  @override
  State<EditPortfolio> createState() => _EditPortfolioState();
}

class _EditPortfolioState extends State<EditPortfolio> {
  late var _data = _load();
  bool _applying = false;
  int _previewRevision = 0;

  Future<({Json page, Json preferences, Json templates})> _load({
    bool refresh = false,
  }) async {
    final api = widget.api;
    final results = await Future.wait([
      api.snapshot('/page', refresh: refresh),
      api.snapshot('/preferences', refresh: refresh),
      api.snapshot('/templates', refresh: refresh).onError<ApiFailure>(
        (_, _) => <String, dynamic>{},
      ),
    ]);
    return (
      page: results[0]['data'] as Json,
      preferences: results[1],
      templates: results[2],
    );
  }

  void _reload() => setState(() {
    _previewRevision++;
    _data = _load(refresh: true);
  });

  Future<void> _apply(Json template) async {
    if (_applying) return;
    setState(() => _applying = true);
    try {
      await widget.api.request(
        '/templates/${template['id']}',
        method: 'POST',
        body: {'action': 'apply', 'price_minor': template['price_minor']},
      );
      if (mounted) _reload();
    } catch (error) {
      if (mounted) notice(context, error);
    } finally {
      if (mounted) setState(() => _applying = false);
    }
  }

  Future<void> _editDetails(Json page, Json languages) async {
    final saved = await editProfile(
      context,
      widget.api,
      page,
      languages,
      title: 'Edit portfolio details',
    );
    if (mounted && saved) _reload();
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Edit portfolio page')),
    body: LoadView(
      future: _data,
      retry: _reload,
      builder: (data) {
        final page = data.page;
        final activeId = page['template_id'] ?? data.templates['active_template_id'];
        final catalog = rows(data.templates['data'] ?? []);
        final alternatives = catalog
            .where((template) => template['can_apply'] == true && template['id'] != activeId)
            .toList();
        final active = catalog.where((template) => template['id'] == activeId).firstOrNull;
        final preview = Uri.tryParse(textValue(page['owner_preview_url']));
        final canPreview = preview != null && isSitePage(preview, widget.api.base);
        return _PageItemRecords(
          api: widget.api,
          cafe: false,
          currencies: data.preferences['currencies'] as Json,
          header: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (alternatives.isNotEmpty) ...[
                InputDecorator(
                  decoration: const InputDecoration(labelText: 'Portfolio template'),
                  child: DropdownButtonHideUnderline(
                    child: DropdownButton<Object>(
                      isExpanded: true,
                      value: active?['id'] as Object? ?? 0,
                      items: [
                        DropdownMenuItem<Object>(
                          value: active?['id'] as Object? ?? 0,
                          child: Text(
                            active == null ? 'Current template' : textValue(active['name']),
                            overflow: TextOverflow.ellipsis,
                          ),
                        ),
                        for (final template in alternatives)
                          DropdownMenuItem<Object>(
                            value: template['id'] as Object,
                            child: Text(textValue(template['name']), overflow: TextOverflow.ellipsis),
                          ),
                      ],
                      onChanged: _applying ? null : (id) {
                        final template = alternatives.where((entry) => entry['id'] == id).firstOrNull;
                        if (template != null) _apply(template);
                      },
                    ),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              Card(
                clipBehavior: Clip.antiAlias,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    if (canPreview)
                      SizedBox(
                        height: 360,
                        child: SitePreview(
                          key: ValueKey((preview, _previewRevision)),
                          uri: preview,
                        ),
                      )
                    else
                      Padding(
                        padding: const EdgeInsets.all(20),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            PublicationStatus(published: page['published'] == true),
                            const SizedBox(height: 12),
                            Text(
                              textValue(page['display_name']),
                              style: Theme.of(context).textTheme.headlineSmall,
                            ),
                            if (textValue(page['headline']).isNotEmpty)
                              Text(textValue(page['headline'])),
                            if (textValue(page['bio']).isNotEmpty) ...[
                              const SizedBox(height: 12),
                              Text(textValue(page['bio'])),
                            ],
                          ],
                        ),
                      ),
                    Padding(
                      padding: const EdgeInsets.fromLTRB(12, 4, 12, 12),
                      child: Wrap(
                        spacing: 8,
                        runSpacing: 8,
                        children: [
                          FilledButton.tonalIcon(
                            onPressed: () => _editDetails(page, data.preferences['languages'] as Json),
                            icon: const Icon(Icons.edit_outlined),
                            label: const Text('Edit portfolio details'),
                          ),
                          if (canPreview)
                            TextButton(
                              onPressed: () => openPortfolioPreview(context, widget.api, title: 'Portfolio'),
                              child: const Text('Open full preview'),
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 16),
              const Heading('Projects'),
            ],
          ),
        );
      },
    ),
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

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(cafe ? 'Menu' : 'Portfolio')),
    body: _PageItemRecords(api: api, cafe: cafe, currencies: currencies),
  );
}

class _PageItemRecords extends StatelessWidget {
  const _PageItemRecords({
    required this.api,
    required this.cafe,
    required this.currencies,
    this.header,
  });

  final Api api;
  final bool cafe;
  final Json currencies;
  final Widget? header;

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
            : cafe ? 'Edit item' : 'Edit project',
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
                isExpanded: true,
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
  Widget build(BuildContext context) => Records(
      api: api,
      path: '/page/items',
      title: cafe ? 'Menu items' : 'Projects',
      header: header,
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
        trailing: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (header != null)
              IconButton(
                tooltip: 'Edit project',
                icon: const Icon(Icons.edit_outlined),
                onPressed: () async {
                  if (await _edit(context, item)) await refresh();
                },
              ),
            IconButton(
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
          ],
        ),
      ),
  );
}

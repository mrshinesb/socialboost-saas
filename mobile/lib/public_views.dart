import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'api.dart';
import 'personal_pages.dart';
import 'profile_editor.dart';
import 'ui.dart';
import 'web_page.dart';

class PublicViews extends StatefulWidget {
  const PublicViews({super.key, required this.api});

  final Api api;

  @override
  State<PublicViews> createState() => _PublicViewsState();
}

class _PublicViewsState extends State<PublicViews> {
  late Future<Json> _data = _load();

  Future<Json> _load({bool refresh = false}) =>
      widget.api.snapshot('/page', refresh: refresh);

  Future<void> _refresh() async {
    setState(() {
      _data = _load(refresh: true);
    });
    try {
      await _data;
    } catch (_) {
      // LoadView displays the request error.
    }
  }

  Future<void> _editProfile(Json page, {bool visitingCard = false}) async {
    try {
      final preferences = await widget.api.snapshot('/preferences');
      if (!mounted) return;
      final saved = await editProfile(
        context,
        widget.api,
        page,
        preferences['languages'] as Json,
        visitingCard: visitingCard,
      );
      if (mounted && saved) await _refresh();
    } catch (error) {
      if (mounted) notice(context, error);
    }
  }

  Future<void> _editCard(Json page) async {
    final editDetails = await Navigator.push<bool>(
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
    if (mounted && editDetails == true) {
      await _editProfile(page, visitingCard: true);
    }
  }

  Future<void> _editWiki(Json page) => Navigator.push<void>(
    context,
    MaterialPageRoute(
      builder: (_) => MyWiki(api: widget.api, page: page),
    ),
  );

  Future<void> _copyLink(String url) async {
    await Clipboard.setData(ClipboardData(text: url));
    if (mounted) notice(context, 'Link copied.');
  }

  Widget _pageCard({
    required String title,
    required IconData icon,
    required String? url,
    required VoidCallback edit,
    VoidCallback? view,
    String? actionName,
  }) => Card(
    child: Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, color: violet),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  title,
                  style: Theme.of(context).textTheme.titleLarge,
                ),
              ),
              PublicationStatus(published: url != null),
            ],
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 4,
            children: [
              if (url != null) ...[
                FilledButton(
                  onPressed:
                      view ??
                      () => openWebPage(
                        context,
                        widget.api,
                        Uri.tryParse(url),
                        title,
                      ),
                  child: Text('View ${actionName ?? title.toLowerCase()}'),
                ),
                OutlinedButton(
                  onPressed: () => _copyLink(url),
                  child: const Text('Copy link'),
                ),
              ],
              TextButton(
                onPressed: edit,
                child: Text('Edit ${actionName ?? title.toLowerCase()}'),
              ),
            ],
          ),
        ],
      ),
    ),
  );

  @override
  Widget build(BuildContext context) => LoadView<Json>(
    future: _data,
    retry: _refresh,
    builder: (result) {
      final page = result['data'] as Json;
      final personal = page['category'] == 'personal';
      final cards = [
        _pageCard(
          title: personal ? 'Portfolio' : 'Café menu',
          icon: personal ? Icons.collections_outlined : Icons.restaurant_menu,
          url: page['published'] == true ? page['public_url'] as String? : null,
          view: () => openPortfolioPreview(
            context,
            widget.api,
            title: personal ? 'Portfolio' : 'Café menu',
          ),
          edit: () => _editProfile(page),
        ),
        if (personal) ...[
          _pageCard(
            title: 'Visiting Card',
            icon: Icons.badge_outlined,
            url: page['visiting_card_url'] as String?,
            edit: () => _editCard(page),
          ),
          _pageCard(
            title: wikiTitle(page),
            actionName: 'wiki',
            icon: Icons.menu_book_outlined,
            url: page['wiki_published'] == true
                ? page['wiki_url'] as String?
                : null,
            edit: () => _editWiki(page),
          ),
        ],
      ];

      return ScreenList(
        refresh: _refresh,
        children: [
          const Heading('Public pages'),
          LayoutBuilder(
            builder: (context, constraints) {
              if (!personal || constraints.maxWidth < 640) {
                return Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: cards,
                );
              }
              const gap = 12.0;
              return Wrap(
                spacing: gap,
                children: [
                  for (final card in cards)
                    SizedBox(
                      width: (constraints.maxWidth - gap) / 2,
                      child: card,
                    ),
                ],
              );
            },
          ),
        ],
      );
    },
  );
}

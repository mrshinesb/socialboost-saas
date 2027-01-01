import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'api.dart';
import 'personal_pages.dart';
import 'profile_editor.dart';
import 'public_page.dart';
import 'ui.dart';
import 'web_page.dart';

class PublicViews extends StatefulWidget {
  const PublicViews({
    super.key,
    required this.api,
    this.openPage = openWebPage,
  });

  final Api api;
  final Future<void> Function(BuildContext, Api, Uri?, String) openPage;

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

  Future<void> _editPortfolio() async {
    await Navigator.push<void>(
      context,
      MaterialPageRoute(builder: (_) => EditPortfolio(api: widget.api)),
    );
    if (mounted) await _refresh();
  }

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
  }) => Card(
    child: Padding(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 10,
            runSpacing: 8,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              ActionIcon(icon),
              PublicationStatus(published: url != null),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            title,
            style: Theme.of(context).textTheme.titleLarge
                ?.copyWith(fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 4,
            children: [
              if (url != null) ...[
                FilledButton(
                  onPressed:
                      view ??
                      () => widget.openPage(
                        context,
                        widget.api,
                        Uri.tryParse(url),
                        title,
                      ),
                  child: Text('View ${title.toLowerCase()}'),
                ),
                OutlinedButton(
                  onPressed: () => _copyLink(url),
                  child: const Text('Copy link'),
                ),
              ],
              TextButton(
                onPressed: edit,
                child: Text('Edit ${title.toLowerCase()}'),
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
          edit: personal ? _editPortfolio : () => _editProfile(page),
        ),
        _pageCard(
          title: 'Visiting Card',
          icon: Icons.badge_outlined,
          url: page['visiting_card_url'] as String?,
          edit: () => _editCard(page),
          view: () => Navigator.push<void>(
            context,
            MaterialPageRoute(
              builder: (_) => VisitingCardPreview(
                api: widget.api,
                page: page,
                viewOnly: true,
              ),
            ),
          ),
        ),
      ];

      return ScreenList(
        refresh: _refresh,
        children: [
          const PageHeader(
            title: 'Public pages',
            icon: Icons.visibility_outlined,
          ),
          const SizedBox(height: 16),
          LayoutBuilder(
            builder: (context, constraints) {
              if (constraints.maxWidth < 640) {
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

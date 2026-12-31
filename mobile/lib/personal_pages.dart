import 'dart:math' as math;

// The standard card renderer remains available for future template variants.
// ignore_for_file: unused_element

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'api.dart';
import 'personal_templates.dart';
import 'ui.dart';
import 'web_page.dart';
import 'workspace.dart';

String wikiTitle(Json page) => page['wiki_title'] as String? ?? 'Wiki';

class VisitingCard extends StatefulWidget {
  const VisitingCard({
    super.key,
    required this.api,
    required this.page,
    required this.onTemplateChanged,
  });

  final Api api;
  final Json page;
  final ValueChanged<String> onTemplateChanged;

  @override
  State<VisitingCard> createState() => _VisitingCardState();
}

class _VisitingCardState extends State<VisitingCard> {
  bool _showBack = false;

  @override
  Widget build(BuildContext context) {
    final api = widget.api;
    final page = widget.page;
    final url = page['visiting_card_url'] as String?;
    return Scaffold(
      appBar: AppBar(
        title: const Text('Visiting Card'),
        actions: [
          IconButton(
            tooltip: 'Print or save as PDF',
            onPressed: url == null
                ? null
                : () => openWebPage(
                    context,
                    api,
                    Uri.tryParse(url),
                    'Print visiting card',
                  ),
            icon: const Icon(Icons.print_outlined),
          ),
        ],
      ),
      body: ScreenList(
        children: [
          AspectRatio(
            aspectRatio: 16 / 9,
            child: FittedBox(
              alignment: Alignment.topLeft,
              fit: BoxFit.contain,
              child: _RamBlackGoldCard(page: page, back: _showBack),
            ),
          ),
          const SizedBox(height: 12),
          SegmentedButton<bool>(
            segments: const [
              ButtonSegment(value: false, label: Text('Front')),
              ButtonSegment(value: true, label: Text('Back')),
            ],
            selected: {_showBack},
            onSelectionChanged: (selection) {
              setState(() => _showBack = selection.first);
            },
          ),
          const SizedBox(height: 12),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              PersonalTemplateButton(
                api: api,
                kind: 'visiting-card',
                onSelected: widget.onTemplateChanged,
              ),
              TextButton(
                onPressed: () => Navigator.pop(context, true),
                child: const Text('Edit card details'),
              ),
            ],
          ),
          Text(
            'Edit card details updates the same public card shown here. Front and back use the same required profile fields.',
            style: Theme.of(context).textTheme.bodySmall,
          ),
          const SizedBox(height: 12),
          if (url == null)
            const Text('Publish your portfolio to share your visiting card.')
          else ...[
            const Heading('Share your card'),
            Center(
              child: SizedBox.square(
                dimension: 220,
                child: PrivateImage(
                  api: api,
                  path: '/page/visiting-card/qr.png',
                ),
              ),
            ),
            const SizedBox(height: 12),
            Wrap(
              spacing: 8,
              runSpacing: 8,
              children: [
                FilledButton.icon(
                  onPressed: () async {
                    await Clipboard.setData(ClipboardData(text: url));
                    if (context.mounted) {
                      notice(context, 'Visiting card link copied.');
                    }
                  },
                  icon: const Icon(Icons.copy),
                  label: const Text('Copy card link'),
                ),
                OutlinedButton(
                  onPressed: () => openWebPage(
                    context,
                    api,
                    Uri.tryParse(url),
                    'Visiting Card',
                  ),
                  child: const Text('Open card'),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

class MyWiki extends StatefulWidget {
  const MyWiki({super.key, required this.api, required this.page});

  final Api api;
  final Json page;

  @override
  State<MyWiki> createState() => _MyWikiState();
}

class _MyWikiState extends State<MyWiki> {
  bool _publishing = false;

  Future<void> _setPublished(bool published) async {
    setState(() => _publishing = true);
    try {
      final result = await widget.api.object(
        '/page/wiki/visibility',
        method: 'PUT',
        body: {'published': published},
      );
      if (!mounted) return;
      setState(() {
        widget.page['wiki_published'] = result['wiki_published'];
        widget.page['wiki_url'] = result['wiki_url'];
      });
    } catch (error) {
      if (mounted) notice(context, error);
    } finally {
      if (mounted) setState(() => _publishing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = widget.api;
    final style = PersonalTemplateStyle.forId(
      widget.page['wiki_template'] as String? ?? 'notebook',
    );
    final url = widget.page['wiki_url'] as String?;
    final published = widget.page['wiki_published'] == true;
    return Scaffold(
      appBar: AppBar(title: Text(wikiTitle(widget.page))),
      body: Records(
        api: api,
        path: '/page/wiki',
        title: 'Private entries',
        header: Container(
          padding: const EdgeInsets.all(18),
          margin: const EdgeInsets.only(bottom: 12),
          decoration: BoxDecoration(
            color: style.background,
            borderRadius: BorderRadius.circular(20),
            border: Border.all(color: style.border),
          ),
          child: Wrap(
            alignment: WrapAlignment.spaceBetween,
            crossAxisAlignment: WrapCrossAlignment.center,
            spacing: 12,
            runSpacing: 8,
            children: [
              Text(
                published ? 'Published wiki' : 'Private entries',
                style: TextStyle(
                  color: style.foreground,
                  fontWeight: FontWeight.w800,
                  fontSize: 22,
                  fontFamily: style.headingFamily,
                ),
              ),
              PersonalTemplateButton(
                api: api,
                kind: 'wiki',
                onSelected: (template) {
                  setState(() => widget.page['wiki_template'] = template);
                },
              ),
              if (url != null) ...[
                const Text(
                  'Publishing makes all current and future wiki entries visible at your link.',
                ),
                FilledButton(
                  onPressed: _publishing
                      ? null
                      : () => _setPublished(!published),
                  child: Text(published ? 'Make wiki private' : 'Publish wiki'),
                ),
                if (published) ...[
                  OutlinedButton.icon(
                    onPressed: () async {
                      await Clipboard.setData(ClipboardData(text: url));
                      if (context.mounted) notice(context, 'Wiki link copied.');
                    },
                    icon: const Icon(Icons.copy),
                    label: const Text('Copy wiki link'),
                  ),
                  TextButton(
                    onPressed: () => openWebPage(
                      context,
                      api,
                      Uri.tryParse(url),
                      wikiTitle(widget.page),
                    ),
                    child: const Text('View wiki'),
                  ),
                ],
              ],
            ],
          ),
        ),
        empty:
            'Add an entry for notes, guides, or things you want to remember.',
        addLabel: 'New entry',
        create: () => _editEntry(context, api),
        tile: (entry, refresh) => ListTile(
          leading: Icon(Icons.article_outlined, color: style.accent),
          title: Text(
            textValue(entry['title']),
            style: TextStyle(fontFamily: style.headingFamily),
          ),
          subtitle: Text(
            textValue(entry['excerpt']),
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
          ),
          trailing: const Icon(Icons.chevron_right),
          onTap: () async {
            await Navigator.push<void>(
              context,
              MaterialPageRoute(
                builder: (_) => _WikiArticle(
                  api: api,
                  id: entry['id'] as int,
                  style: style,
                ),
              ),
            );
            if (context.mounted) await refresh();
          },
        ),
      ),
    );
  }
}

Future<bool> _editEntry(BuildContext context, Api api, [Json? entry]) {
  final values = <String, dynamic>{};
  final id = entry?['id'];
  return edit(
    context,
    Editor(
      title: id == null ? 'New wiki entry' : 'Edit wiki entry',
      content: Column(
        children: [
          field(
            'Title',
            (value) => values['title'] = value,
            value: entry?['title'],
            required: true,
          ),
          field(
            'Content',
            (value) => values['content'] = value,
            value: entry?['content'],
            required: true,
            lines: 10,
            keyboard: TextInputType.multiline,
          ),
        ],
      ),
      save: () async {
        await api.request(
          id == null ? '/page/wiki' : '/page/wiki/$id',
          method: id == null ? 'POST' : 'PUT',
          body: values,
        );
      },
    ),
  );
}

class _StandardVisitingCard extends StatelessWidget {
  const _StandardVisitingCard({required this.page, required this.style});
  final Json page;
  final PersonalTemplateStyle style;

  @override
  Widget build(BuildContext context) => Container(
    decoration: BoxDecoration(
      color: style.background,
      borderRadius: BorderRadius.circular(24),
      border: Border.all(color: style.border),
    ),
    padding: const EdgeInsets.all(24),
    child: DefaultTextStyle.merge(
      style: TextStyle(color: style.foreground, height: 1.4),
      child: _CardDetails(page: page, style: style),
    ),
  );
}

class _RamBlackGoldCard extends StatelessWidget {
  const _RamBlackGoldCard({required this.page, this.back = false});
  final Json page;
  final bool back;

  @override
  Widget build(BuildContext context) {
    const gold = Color(0xffd9b43a);
    const white = Color(0xfff7f7f7);
    final name = textValue(page['display_name']).toUpperCase();
    final headline = textValue(page['headline']);
    final location = textValue(page['location']);
    final address = textValue(page['address']);
    final phone = textValue(page['phone']);
    final bio = textValue(page['bio']);
    final website = textValue(page['website']);
    final brands = textValue(page['brand_line']).isEmpty
        ? 'SB GLOBAL  •  Quantix ERP  •  CloudFolio'
        : textValue(page['brand_line']);
    final tagline = textValue(page['tagline']).isEmpty
        ? 'Learn together. Grow together.'
        : textValue(page['tagline']);

    if (back) {
      return _RamBlackGoldCardBack(
        address: address,
        brands: brands,
        location: location,
        phone: phone,
        tagline: tagline,
        website: website,
      );
    }

    return ClipRRect(
      borderRadius: BorderRadius.circular(4),
      child: CustomPaint(
        painter: _GoldArcPainter(gold),
        child: SizedBox(
          width: 800,
          height: 450,
          child: Container(
            decoration: const BoxDecoration(
              color: Color(0xff090909),
              border: Border(left: BorderSide(color: gold, width: 4)),
            ),
            padding: const EdgeInsets.fromLTRB(55, 34, 55, 28),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 58,
                  height: 58,
                  decoration: BoxDecoration(
                    color: gold,
                    borderRadius: BorderRadius.circular(13),
                  ),
                  child: Stack(
                    alignment: Alignment.center,
                    children: [
                      const Text(
                        'R',
                        style: TextStyle(
                          color: Colors.black,
                          fontSize: 40,
                          fontWeight: FontWeight.w900,
                          height: .9,
                        ),
                      ),
                      Positioned(
                        right: 10,
                        bottom: 10,
                        child: Text(
                          's',
                          style: TextStyle(
                            color: white,
                            fontSize: 22,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 20),
                Text(
                  name,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    color: white,
                    fontSize: 48,
                    fontWeight: FontWeight.w900,
                    letterSpacing: 1.3,
                  ),
                ),
                if (headline.isNotEmpty) ...[
                  const SizedBox(height: 4),
                  Text(
                    headline,
                    style: const TextStyle(
                      color: gold,
                      fontSize: 22,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ],
                if (bio.isNotEmpty) ...[
                  const SizedBox(height: 12),
                  Text(
                    bio,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      color: white,
                      fontSize: 18,
                      height: 1.35,
                    ),
                  ),
                ],
                const SizedBox(height: 18),
                Container(height: 2, width: 350, color: gold),
                const SizedBox(height: 13),
                Text(
                  brands,
                  style: const TextStyle(
                    color: white,
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                if (address.isNotEmpty || location.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  Text(
                    [
                      address,
                      location,
                    ].where((value) => value.isNotEmpty).join('  •  '),
                    style: const TextStyle(color: white, fontSize: 18),
                  ),
                ],
                if (phone.isNotEmpty) ...[
                  const SizedBox(height: 5),
                  Text(
                    phone,
                    style: const TextStyle(color: white, fontSize: 17),
                  ),
                ],
                if (website.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  SelectableText(
                    website,
                    maxLines: 1,
                    style: const TextStyle(color: white, fontSize: 17),
                  ),
                ],
                const SizedBox(height: 10),
                Text(
                  tagline,
                  style: const TextStyle(color: gold, fontSize: 18),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _RamBlackGoldCardBack extends StatelessWidget {
  const _RamBlackGoldCardBack({
    required this.address,
    required this.brands,
    required this.location,
    required this.phone,
    required this.tagline,
    required this.website,
  });

  final String address;
  final String brands;
  final String location;
  final String phone;
  final String tagline;
  final String website;

  @override
  Widget build(BuildContext context) => ClipRRect(
    borderRadius: BorderRadius.circular(4),
    child: CustomPaint(
      painter: const _GoldArcPainter(Color(0xffd9b43a)),
      child: Container(
        width: 800,
        height: 450,
        color: const Color(0xff090909),
        padding: const EdgeInsets.fromLTRB(58, 52, 58, 42),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            const Text(
              'CONTACT',
              style: TextStyle(
                color: Color(0xffd9b43a),
                fontSize: 22,
                fontWeight: FontWeight.w800,
                letterSpacing: 4,
              ),
            ),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  brands,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    color: Color(0xfff7f7f7),
                    fontSize: 22,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 16),
                for (final value in [phone, address, location, website])
                  if (value.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: Text(
                        value,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: Color(0xfff7f7f7),
                          fontSize: 20,
                        ),
                      ),
                    ),
              ],
            ),
            Text(
              tagline,
              style: const TextStyle(
                color: Color(0xffd9b43a),
                fontSize: 20,
                fontWeight: FontWeight.w700,
              ),
            ),
          ],
        ),
      ),
    ),
  );
}

class _CardDetails extends StatelessWidget {
  const _CardDetails({required this.page, required this.style});
  final Json page;
  final PersonalTemplateStyle style;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.start,
    children: [
      Container(
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(12),
        ),
        child: Image.asset(
          'assets/cloudfolio-mark.webp',
          width: 44,
          height: 44,
        ),
      ),
      const SizedBox(height: 14),
      Text(
        textValue(page['display_name']),
        style: TextStyle(
          fontSize: 28,
          fontWeight: FontWeight.w800,
          fontFamily: style.headingFamily,
        ),
      ),
      if (textValue(page['headline']).isNotEmpty)
        Text(textValue(page['headline'])),
      if (textValue(page['location']).isNotEmpty)
        Text(textValue(page['location'])),
      if (textValue(page['bio']).isNotEmpty) ...[
        const SizedBox(height: 12),
        Text(textValue(page['bio'])),
      ],
      if (textValue(page['website']).isNotEmpty) ...[
        const SizedBox(height: 12),
        SelectableText(textValue(page['website'])),
      ],
    ],
  );
}

class _GoldArcPainter extends CustomPainter {
  const _GoldArcPainter(this.color);
  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2;
    canvas.drawArc(
      Rect.fromCircle(center: Offset(size.width + 12, -8), radius: 150),
      math.pi * .45,
      math.pi * .75,
      false,
      paint,
    );
  }

  @override
  bool shouldRepaint(covariant _GoldArcPainter oldDelegate) =>
      oldDelegate.color != color;
}

class _WikiArticle extends StatefulWidget {
  const _WikiArticle({
    required this.api,
    required this.id,
    required this.style,
  });

  final Api api;
  final int id;
  final PersonalTemplateStyle style;

  @override
  State<_WikiArticle> createState() => _WikiArticleState();
}

class _WikiArticleState extends State<_WikiArticle> {
  late Future<Json> _data = _load();
  bool _deleting = false;

  String get _path => '/page/wiki/${widget.id}';

  Future<Json> _load() => widget.api.object(_path);

  void _reload() => setState(() {
    _data = _load();
  });

  Future<void> _delete() async {
    if (_deleting ||
        !await confirm(context, 'Delete this wiki entry?') ||
        !mounted) {
      return;
    }
    setState(() => _deleting = true);
    try {
      await widget.api.request(_path, method: 'DELETE');
      if (mounted) Navigator.pop(context);
    } catch (error) {
      if (!mounted) return;
      notice(context, error);
      setState(() => _deleting = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Wiki entry')),
    body: LoadView<Json>(
      future: _data,
      retry: _reload,
      builder: (response) {
        final entry = response['data'] as Json;
        return ScreenList(
          children: [
            Text(
              textValue(entry['title']),
              style: TextStyle(
                fontSize: 26,
                fontWeight: FontWeight.w800,
                color: widget.style.foreground,
                fontFamily: widget.style.headingFamily,
              ),
            ),
            const SizedBox(height: 12),
            SelectableText(textValue(entry['content'])),
            const SizedBox(height: 20),
            Wrap(
              spacing: 8,
              children: [
                FilledButton(
                  onPressed: _deleting
                      ? null
                      : () async {
                          final saved = await _editEntry(
                            context,
                            widget.api,
                            entry,
                          );
                          if (mounted && saved) _reload();
                        },
                  child: const Text('Edit entry'),
                ),
                TextButton(
                  onPressed: _deleting ? null : _delete,
                  child: const Text('Delete entry'),
                ),
              ],
            ),
          ],
        );
      },
    ),
  );
}

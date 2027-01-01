import 'dart:math' as math;
import 'dart:ui' as ui;

// The standard card renderer remains available for future template variants.
// ignore_for_file: unused_element

import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:pdf/pdf.dart' as pdf;
import 'package:pdf/widgets.dart' as pw;
import 'package:printing/printing.dart';

import 'api.dart';
import 'card_artwork.dart';
import 'personal_templates.dart';
import 'ui.dart';
import 'web_page.dart';
import 'workspace.dart';

String wikiTitle(Json page) => page['wiki_title'] as String? ?? 'Wiki';

AppBar _visitingCardAppBar(
  BuildContext context, {
  List<Widget> actions = const [],
}) => AppBar(
  title: const Text('Visiting Card'),
  surfaceTintColor: Colors.transparent,
  leading: Navigator.of(context).canPop()
      ? IconButton(
          tooltip: MaterialLocalizations.of(context).backButtonTooltip,
          onPressed: () => Navigator.maybePop(context),
          icon: const Icon(Icons.arrow_back_ios_new, size: 20),
        )
      : null,
  actions: actions,
);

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
  late Future<CardArtwork> _artwork = CardArtwork.load(widget.api, widget.page);

  @override
  Widget build(BuildContext context) => FutureBuilder<CardArtwork>(
    future: _artwork,
    builder: (context, snapshot) {
      if (snapshot.hasData) return _card(context, snapshot.requireData);
      return Scaffold(
        appBar: _visitingCardAppBar(context),
        body: Center(
          child: snapshot.hasError
              ? OutlinedButton(
                  onPressed: () => setState(() {
                    _artwork = CardArtwork.load(widget.api, widget.page);
                  }),
                  child: const Text('Could not load card images. Retry'),
                )
              : const CircularProgressIndicator(),
        ),
      );
    },
  );

  Widget _card(BuildContext context, CardArtwork artwork) {
    final api = widget.api;
    final page = widget.page;
    final url = page['visiting_card_url'] as String?;
    return Scaffold(
      appBar: _visitingCardAppBar(
        context,
        actions: [
          IconButton(
            tooltip: 'Save as PDF or print',
            onPressed: url == null
                ? null
                : () => Navigator.push<void>(
                    context,
                    MaterialPageRoute(
                      builder: (_) => VisitingCardPreview(
                        api: api,
                        page: page,
                        artwork: artwork,
                      ),
                    ),
                  ),
            icon: const Icon(Icons.save_alt_outlined),
          ),
          IconButton(
            tooltip: 'Print or save as PDF',
            onPressed: url == null
                ? null
                : () => Navigator.push<void>(
                    context,
                    MaterialPageRoute(
                      builder: (_) => VisitingCardPreview(
                        api: api,
                        page: page,
                        artwork: artwork,
                      ),
                    ),
                  ),
            icon: const Icon(Icons.print_outlined),
          ),
        ],
      ),
      body: ScreenList(
        children: [
          const PageHeader(title: 'Card studio', icon: Icons.badge_outlined),
          const SizedBox(height: 16),
          AspectRatio(
            aspectRatio: 16 / 9,
            child: FittedBox(
              alignment: Alignment.topLeft,
              fit: BoxFit.contain,
              child: _RamBlackGoldCard(
                page: page,
                back: _showBack,
                artwork: artwork,
              ),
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
            Text(
              page['category'] == 'cafe'
                  ? 'Publish your café menu to share your visiting card.'
                  : 'Publish your portfolio to share your visiting card.',
            )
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
                OutlinedButton.icon(
                  onPressed: () async {
                    await Clipboard.setData(ClipboardData(text: url));
                    if (context.mounted) {
                      notice(context, 'Visiting card link copied.');
                    }
                  },
                  icon: const Icon(Icons.copy),
                  label: const Text('Copy card link'),
                ),
                FilledButton.icon(
                  onPressed: () => Navigator.push<void>(
                    context,
                    MaterialPageRoute(
                      builder: (_) => VisitingCardPreview(
                        api: api,
                        page: page,
                        artwork: artwork,
                        share: true,
                      ),
                    ),
                  ),
                  icon: const Icon(Icons.share_outlined),
                  label: const Text('Share PDF'),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

class VisitingCardPreview extends StatefulWidget {
  const VisitingCardPreview({
    super.key,
    required this.api,
    required this.page,
    this.artwork,
    this.share = false,
    this.viewOnly = false,
  });

  final Api api;
  final Json page;
  final CardArtwork? artwork;
  final bool share;
  final bool viewOnly;

  @override
  State<VisitingCardPreview> createState() => _VisitingCardPreviewState();
}

class _VisitingCardPreviewState extends State<VisitingCardPreview> {
  final _previewKey = GlobalKey();
  late Future<CardArtwork> _artwork = _loadArtwork();
  late final Future<MemoryImage> _qrImage = _loadQr();
  bool _submitting = false;

  Future<CardArtwork> _loadArtwork() async =>
      widget.artwork ?? await CardArtwork.load(widget.api, widget.page);

  Future<MemoryImage> _loadQr() async =>
      (await _artwork).qr ??
      MemoryImage(await widget.api.media('/page/visiting-card/qr.png'));

  Future<Uint8List> _capturePreview(CardArtwork artwork) async {
    final qrImage = await _qrImage;
    if (!mounted) throw StateError('The card preview was closed.');
    var imageFailed = false;
    await Future.wait([
      for (final image in {
        qrImage,
        ?artwork.forSide(back: false),
        ?artwork.forSide(back: true),
      })
        precacheImage(image, context, onError: (_, _) => imageFailed = true),
    ]);
    if (imageFailed) {
      throw StateError('A visiting card image could not be loaded.');
    }
    await WidgetsBinding.instance.endOfFrame;
    final boundary =
        _previewKey.currentContext?.findRenderObject()
            as RenderRepaintBoundary?;
    if (boundary == null) throw StateError('Card preview is not ready.');
    final image = await boundary.toImage(pixelRatio: 3);
    try {
      final data = await image.toByteData(format: ui.ImageByteFormat.png);
      if (data == null) throw StateError('Could not render card preview.');
      return data.buffer.asUint8List(data.offsetInBytes, data.lengthInBytes);
    } finally {
      image.dispose();
    }
  }

  Future<void> _submit(CardArtwork artwork) async {
    if (_submitting) return;
    setState(() => _submitting = true);
    try {
      final preview = pw.MemoryImage(await _capturePreview(artwork));
      final document = pw.Document();
      const pageFormat = pdf.PdfPageFormat.a4;
      document.addPage(
        pw.Page(
          pageFormat: pageFormat,
          margin: const pw.EdgeInsets.all(24),
          build: (_) =>
              pw.Center(child: pw.Image(preview, fit: pw.BoxFit.contain)),
        ),
      );
      final bytes = await document.save();
      if (!mounted || ModalRoute.of(context)?.isCurrent != true) return;
      if (widget.share) {
        final box = context.findRenderObject() as RenderBox;
        await Printing.sharePdf(
          bytes: bytes,
          filename: 'visiting-card.pdf',
          bounds: box.localToGlobal(Offset.zero) & box.size,
        );
      } else {
        await Printing.layoutPdf(
          name: 'visiting-card.pdf',
          format: pageFormat,
          onLayout: (_) => bytes,
        );
      }
      if (mounted && ModalRoute.of(context)?.isCurrent == true) {
        Navigator.of(context).pop();
      }
    } catch (error) {
      if (mounted) notice(context, error);
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) => FutureBuilder<CardArtwork>(
    future: _artwork,
    builder: (context, snapshot) {
      if (snapshot.hasData) return _preview(snapshot.requireData);
      return Scaffold(
        appBar: _appBar(),
        body: Center(
          child: snapshot.hasError
              ? OutlinedButton(
                  onPressed: () => setState(() {
                    _artwork = _loadArtwork();
                  }),
                  child: const Text('Could not load card images. Retry'),
                )
              : const CircularProgressIndicator(),
        ),
      );
    },
  );

  AppBar _appBar() => _visitingCardAppBar(
    context,
    actions: [
      if (widget.viewOnly)
        Padding(
          padding: const EdgeInsets.only(right: 8),
          child: TextButton(
            style: TextButton.styleFrom(foregroundColor: violet),
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('OK'),
          ),
        ),
    ],
  );

  Widget _preview(CardArtwork artwork) => Scaffold(
    appBar: _appBar(),
    bottomNavigationBar: widget.viewOnly
        ? null
        : SafeArea(
            minimum: const EdgeInsets.fromLTRB(14, 8, 14, 12),
            child: FilledButton(
              onPressed: _submitting ? null : () => _submit(artwork),
              child: Text(
                _submitting
                    ? 'Preparing…'
                    : widget.share
                    ? 'Share PDF'
                    : 'OK',
              ),
            ),
          ),
    body: SafeArea(
      bottom: widget.viewOnly,
      child: SingleChildScrollView(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 546),
            child: RepaintBoundary(
              key: _previewKey,
              child: ColoredBox(
                color: Colors.white,
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(14, 12, 14, 20),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      const Text(
                        'FRONT',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w800,
                          letterSpacing: 2,
                          color: Color(0xff191a21),
                        ),
                      ),
                      const SizedBox(height: 10),
                      _PrintCardThumbnail(
                        child: _RamBlackGoldCard(
                          page: widget.page,
                          artwork: artwork,
                        ),
                      ),
                      const SizedBox(height: 22),
                      const Text(
                        'BACK',
                        style: TextStyle(
                          fontSize: 18,
                          fontWeight: FontWeight.w800,
                          letterSpacing: 2,
                          color: Color(0xff191a21),
                        ),
                      ),
                      const SizedBox(height: 10),
                      _PrintCardThumbnail(
                        child: _RamBlackGoldCard(
                          page: widget.page,
                          back: true,
                          artwork: artwork,
                        ),
                      ),
                      const SizedBox(height: 22),
                      Center(
                        child: Container(
                          width: 108,
                          height: 108,
                          padding: const EdgeInsets.all(9),
                          color: const Color(0xffa8dc83),
                          child: FutureBuilder<MemoryImage>(
                            future: _qrImage,
                            builder: (context, snapshot) {
                              if (snapshot.hasError) {
                                return const Icon(Icons.broken_image_outlined);
                              }
                              final qrImage = snapshot.data;
                              if (qrImage == null) {
                                return const Center(
                                  child: CircularProgressIndicator(),
                                );
                              }
                              return Image(
                                image: qrImage,
                                fit: BoxFit.contain,
                                filterQuality: FilterQuality.none,
                                errorBuilder: (_, _, _) =>
                                    const Icon(Icons.broken_image_outlined),
                              );
                            },
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    ),
  );
}

class _PrintCardThumbnail extends StatelessWidget {
  const _PrintCardThumbnail({required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) => ClipRRect(
    borderRadius: BorderRadius.circular(8),
    child: AspectRatio(
      aspectRatio: 16 / 9,
      child: FittedBox(fit: BoxFit.cover, child: child),
    ),
  );
}

class _VisitingCardSaveScreen extends StatelessWidget {
  const _VisitingCardSaveScreen({
    required this.api,
    required this.page,
    required this.url,
  });

  final Api api;
  final Json page;
  final String url;

  Future<void> _save(BuildContext context) =>
      openWebPage(context, api, Uri.tryParse(url), 'Save visiting card page');

  @override
  Widget build(BuildContext context) => Scaffold(
    body: DecoratedBox(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [Color(0xffeaf8ff), Color(0xffffe6f2)],
        ),
      ),
      child: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: Container(
              width: 520,
              padding: const EdgeInsets.fromLTRB(28, 26, 28, 30),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(24),
                boxShadow: const [
                  BoxShadow(
                    color: Color(0x22000000),
                    blurRadius: 28,
                    offset: Offset(0, 12),
                  ),
                ],
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      IconButton(
                        onPressed: () => Navigator.pop(context),
                        icon: const Icon(Icons.arrow_back),
                      ),
                      const Expanded(
                        child: Text(
                          'Saving Visiting Card',
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontSize: 24,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ),
                      const SizedBox(width: 48),
                    ],
                  ),
                  const SizedBox(height: 12),
                  const Text(
                    'FRONT',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 1.4,
                    ),
                  ),
                  const SizedBox(height: 6),
                  _PrintCardThumbnail(child: _RamBlackGoldCard(page: page)),
                  const SizedBox(height: 14),
                  const Text(
                    'BACK',
                    style: TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      letterSpacing: 1.4,
                    ),
                  ),
                  const SizedBox(height: 6),
                  _PrintCardThumbnail(
                    child: _RamBlackGoldCard(page: page, back: true),
                  ),
                  const SizedBox(height: 14),
                  Center(
                    child: Container(
                      width: 64,
                      height: 64,
                      padding: const EdgeInsets.all(5),
                      color: const Color(0xffa8dc83),
                      child: PrivateImage(
                        api: api,
                        path: '/page/visiting-card/qr.png',
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),
                  FilledButton(
                    onPressed: () => _save(context),
                    style: FilledButton.styleFrom(
                      minimumSize: const Size.fromHeight(52),
                    ),
                    child: const Text('Save'),
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    ),
  );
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
  const _RamBlackGoldCard({
    required this.page,
    this.back = false,
    this.artwork = const CardArtwork(),
  });
  final Json page;
  final bool back;
  final CardArtwork artwork;

  @override
  Widget build(BuildContext context) {
    const gold = Color(0xffd9b43a);
    const white = Color(0xfff7f7f7);
    final name = textValue(page['display_name']).toUpperCase();
    final initials = name.trim().isEmpty
        ? 'CF'
        : name
              .trim()
              .split(RegExp(r'\s+'))
              .take(2)
              .map((word) => word.characters.first)
              .join();
    final portrait = _CardPortrait(
      image: artwork.forSide(back: back),
      qr: artwork.qr,
      initials: initials,
      circular: !back,
      size: back ? 180 : 58,
    );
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
        portrait: portrait,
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
            child: LayoutBuilder(
              builder: (context, constraints) => FittedBox(
                fit: BoxFit.scaleDown,
                alignment: Alignment.topLeft,
                child: SizedBox(
                  width: constraints.maxWidth,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      portrait,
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
    required this.portrait,
  });

  final String address;
  final String brands;
  final String location;
  final String phone;
  final String tagline;
  final String website;
  final Widget portrait;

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
        child: Row(
          children: [
            Expanded(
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
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      color: Color(0xffd9b43a),
                      fontSize: 20,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 30),
            portrait,
          ],
        ),
      ),
    ),
  );
}

class _CardPortrait extends StatelessWidget {
  const _CardPortrait({
    required this.image,
    required this.qr,
    required this.initials,
    required this.circular,
    required this.size,
  });

  final MemoryImage? image;
  final MemoryImage? qr;
  final String initials;
  final bool circular;
  final double size;

  @override
  Widget build(BuildContext context) {
    final fallback = Center(
      child: Text(
        initials,
        textScaler: TextScaler.noScaling,
        style: TextStyle(
          color: const Color(0xffd9b43a),
          fontSize: size * .42,
          fontWeight: FontWeight.w900,
        ),
      ),
    );
    final photo = image ?? qr;
    final usingQr = image == null && qr != null;
    return ClipRRect(
      borderRadius: BorderRadius.circular(circular ? size / 2 : 0),
      child: SizedBox.square(
        dimension: size,
        child: ColoredBox(
          color: usingQr ? Colors.white : Colors.transparent,
          child: photo == null
              ? fallback
              : Padding(
                  padding: EdgeInsets.all(
                    usingQr ? size * (circular ? .16 : .07) : 0,
                  ),
                  child: Image(
                    image: photo,
                    fit: BoxFit.cover,
                    filterQuality: usingQr
                        ? FilterQuality.none
                        : FilterQuality.low,
                    errorBuilder: (_, _, _) => fallback,
                  ),
                ),
        ),
      ),
    );
  }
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
            Card(
              color: widget.style.background,
              child: Padding(
                padding: const EdgeInsets.all(20),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const ActionIcon(Icons.menu_book_outlined),
                    const SizedBox(height: 12),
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
                  ],
                ),
              ),
            ),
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

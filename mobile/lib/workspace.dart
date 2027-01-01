import 'package:flutter/material.dart';

import 'ads.dart';
import 'api.dart';
import 'social_accounts.dart';
import 'ui.dart';

class Overview extends StatefulWidget {
  const Overview({
    super.key,
    required this.api,
    required this.email,
    required this.workspace,
    required this.openPage,
    required this.openPublicView,
    this.ads,
  });
  final Api api;
  final String email;
  final Json? workspace;
  final VoidCallback openPage;
  final VoidCallback openPublicView;
  final AdMobSession? ads;

  @override
  State<Overview> createState() => _OverviewState();
}

class _OverviewState extends State<Overview> {
  late var _summary = _load();
  AppLifecycleListener? _lifecycle;

  @override
  void initState() {
    super.initState();
    if (widget.ads != null) {
      _lifecycle = AppLifecycleListener(onResume: _refresh);
    }
  }

  @override
  void dispose() {
    _lifecycle?.dispose();
    super.dispose();
  }

  Future<Json> _load({bool refresh = false}) => widget.workspace == null
      ? Future.value({})
      : widget.api.snapshot(
          '/dashboard?workspace_id=${widget.workspace!['id']}',
          refresh: refresh || widget.ads != null,
        );

  Future<void> _refresh() async {
    setState(() {
      _summary = _load(refresh: true);
    });
    try {
      await _summary;
    } catch (_) {
      // LoadView displays the request error.
    }
  }

  void _openSocialAccounts(Json workspace) {
    Navigator.of(context).push<void>(
      MaterialPageRoute(
        builder: (_) => SocialAccounts(api: widget.api, workspace: workspace),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final ads = widget.ads;
    final content = LoadView<Json>(
      future: _summary,
      retry: _refresh,
      builder: (summary) {
        final workspace = widget.workspace;
        return ScreenList(
          refresh: _refresh,
          maxWidth: 1120,
          children: [
            PageReveal(
              child: _WorkspaceHeader(
                name: textValue(workspace?['name']),
                email: widget.email,
                openPage: widget.openPage,
              ),
            ),
            const SizedBox(height: 26),
            _OverviewDetails(
              activity: workspace == null
                  ? null
                  : _WorkspaceActivity(summary: summary),
              openPublicView: widget.openPublicView,
              openSocialAccounts: workspace == null
                  ? null
                  : () => _openSocialAccounts(workspace),
            ),
          ],
        );
      },
    );
    if (ads == null) return content;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Expanded(child: content),
        FutureBuilder<Json>(
          future: _summary,
          builder: (context, snapshot) =>
              snapshot.connectionState == ConnectionState.done &&
                  snapshot.data?['ads_eligible'] == true
              ? OverviewAd(session: ads)
              : const SizedBox.shrink(),
        ),
      ],
    );
  }
}

class _WorkspaceHeader extends StatelessWidget {
  const _WorkspaceHeader({
    required this.name,
    required this.email,
    required this.openPage,
  });

  final String name;
  final String email;
  final VoidCallback openPage;

  @override
  Widget build(BuildContext context) => DecoratedBox(
    decoration: BoxDecoration(
      borderRadius: BorderRadius.circular(26),
      gradient: headerGradient,
    ),
    child: ClipRRect(
      borderRadius: BorderRadius.circular(26),
      child: LayoutBuilder(
        builder: (context, constraints) {
          final wide = constraints.maxWidth >= 600;
          return Stack(
            children: [
              if (wide)
                const Positioned.fill(
                  child: IgnorePointer(
                    child: CustomPaint(painter: _WorkspaceArtwork()),
                  ),
                ),
              Padding(
                padding: EdgeInsets.all(wide ? 36 : 22),
                child: FractionallySizedBox(
                  alignment: Alignment.centerLeft,
                  widthFactor: wide ? .62 : 1,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (name.isNotEmpty)
                        const Text(
                          'Workspace',
                          style: TextStyle(
                            color: Color(0xffd9cbff),
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      const SizedBox(height: 8),
                      Semantics(
                        header: true,
                        child: Text(
                          name.isEmpty ? 'Your overview' : name,
                          style: TextStyle(
                            color: Colors.white,
                            fontSize: wide ? 44 : 32,
                            fontWeight: FontWeight.w800,
                            letterSpacing: -1.2,
                            height: 1.08,
                          ),
                        ),
                      ),
                      if (email.isNotEmpty) ...[
                        const SizedBox(height: 10),
                        Text(email, style: const TextStyle(color: headerText)),
                      ],
                      const SizedBox(height: 24),
                      FilledButton.icon(
                        onPressed: openPage,
                        icon: const Icon(Icons.edit_outlined, size: 19),
                        label: const Text('Manage public page'),
                        style: mintButtonStyle,
                      ),
                    ],
                  ),
                ),
              ),
            ],
          );
        },
      ),
    ),
  );
}

class _WorkspaceArtwork extends CustomPainter {
  const _WorkspaceArtwork();

  @override
  void paint(Canvas canvas, Size size) {
    final center = Offset(size.width * .83, size.height * .54);
    final radius = size.width * .115;
    canvas.drawCircle(center, radius, Paint()..color = const Color(0x224fe9aa));
    final line = Paint()
      ..color = const Color(0x52d3baff)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1;
    for (final scale in [.63, 1.0, 1.38]) {
      canvas.drawCircle(center, radius * scale, line);
    }
    canvas.drawOval(
      Rect.fromCenter(center: center, width: radius * .9, height: radius * 2),
      line,
    );
    canvas.drawLine(
      center.translate(-radius, 0),
      center.translate(radius, 0),
      line,
    );
    final accent = Paint()..color = mint;
    canvas.drawCircle(center.translate(radius * .8, -radius * .6), 5, accent);
    canvas.drawCircle(center.translate(-radius, 0), 3, accent);
    canvas.drawCircle(center.translate(0, radius * 1.38), 3, accent);
  }

  @override
  bool shouldRepaint(_WorkspaceArtwork oldDelegate) => false;
}

class _OverviewDetails extends StatelessWidget {
  const _OverviewDetails({
    required this.activity,
    required this.openPublicView,
    required this.openSocialAccounts,
  });

  final Widget? activity;
  final VoidCallback openPublicView;
  final VoidCallback? openSocialAccounts;

  @override
  Widget build(BuildContext context) {
    final activity = this.activity;
    final socialAccounts = openSocialAccounts;
    final links = Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        const Heading('Quick actions'),
        ActionGroup(
          actions: [
            ActionTile(
              icon: Icons.visibility_outlined,
              title: 'Preview public pages',
              onTap: openPublicView,
            ),
            if (socialAccounts != null)
              ActionTile(
                icon: Icons.hub_outlined,
                title: 'Social accounts',
                onTap: socialAccounts,
              ),
          ],
        ),
      ],
    );
    return LayoutBuilder(
      builder: (context, constraints) {
        if (activity != null && constraints.maxWidth >= 760) {
          return Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(flex: 3, child: activity),
              const SizedBox(width: 24),
              Expanded(flex: 2, child: links),
            ],
          );
        }
        return Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            activity ??
                const Text('There are no active workspaces for this account.'),
            const SizedBox(height: 24),
            links,
          ],
        );
      },
    );
  }
}

class _WorkspaceActivity extends StatelessWidget {
  const _WorkspaceActivity({required this.summary});

  final Json summary;

  @override
  Widget build(BuildContext context) => Column(
    crossAxisAlignment: CrossAxisAlignment.stretch,
    children: [
      const Heading('Workspace activity'),
      MetricTiles(
        metrics: [
          (
            'Connected accounts',
            summary['connected_accounts'],
            Icons.group_outlined,
          ),
          ('Total posts', summary['total_posts'], Icons.article_outlined),
          ('Scheduled', summary['scheduled_posts'], Icons.schedule_rounded),
        ],
      ),
    ],
  );
}

class Records extends StatefulWidget {
  const Records({
    super.key,
    required this.api,
    required this.path,
    required this.title,
    required this.empty,
    required this.tile,
    this.create,
    this.header,
    this.addLabel = 'Add',
  });
  final Api api;
  final String path;
  final String title;
  final String empty;
  final Widget Function(Json record, Future<void> Function() refresh) tile;
  final Future<bool> Function()? create;
  final Widget? header;
  final String addLabel;

  @override
  State<Records> createState() => _RecordsState();
}

class _RecordsState extends State<Records> {
  int _page = 1;
  late var _records = _load();

  Future<Json> _load() => widget.api.object('${widget.path}?page=$_page');

  Future<void> _refresh() async {
    setState(() {
      _records = _load();
    });
    try {
      final result = await _records;
      if (!mounted) return;
      final pagination = result['meta'] as Json? ?? result;
      final last = pagination['last_page'] as int;
      if (_page > last) {
        setState(() {
          _page = last;
          _records = _load();
        });
        await _records;
      }
    } catch (_) {
      // LoadView displays the request error.
    }
  }

  @override
  Widget build(BuildContext context) => LoadView<Json>(
    future: _records,
    retry: _refresh,
    builder: (result) {
      final records = rows(result['data']);
      final pagination = result['meta'] as Json? ?? result;
      final page = pagination['current_page'] as int;
      final last = pagination['last_page'] as int;
      return ScreenList(
        refresh: _refresh,
        children: [
          widget.header ??
              PageHeader(title: widget.title, icon: Icons.folder_open_outlined),
          const SizedBox(height: 12),
          if (widget.create != null) ...[
            FilledButton.icon(
              onPressed: () async {
                final saved = await widget.create!();
                if (mounted && saved) {
                  _page = 1;
                  await _refresh();
                }
              },
              icon: const Icon(Icons.add),
              label: Text(widget.addLabel),
            ),
            const SizedBox(height: 12),
          ],
          if (records.isEmpty)
            Card(
              child: ListTile(
                leading: const ActionIcon(Icons.inbox_outlined),
                title: Text(widget.empty),
              ),
            ),
          for (final record in records)
            Card(child: widget.tile(record, _refresh)),
          if (last > 1)
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                IconButton(
                  tooltip: 'Previous page',
                  onPressed: page <= 1
                      ? null
                      : () {
                          _page = page - 1;
                          _refresh();
                        },
                  icon: const Icon(Icons.chevron_left),
                ),
                Text('Page $page of $last'),
                IconButton(
                  tooltip: 'Next page',
                  onPressed: page >= last
                      ? null
                      : () {
                          _page = page + 1;
                          _refresh();
                        },
                  icon: const Icon(Icons.chevron_right),
                ),
              ],
            ),
        ],
      );
    },
  );
}

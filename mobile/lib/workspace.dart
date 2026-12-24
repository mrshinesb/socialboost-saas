import 'package:flutter/material.dart';

import 'account.dart';
import 'api.dart';
import 'ui.dart';

class Overview extends StatefulWidget {
  const Overview({
    super.key,
    required this.api,
    required this.email,
    required this.workspace,
    required this.openPage,
    required this.openDrafts,
  });
  final Api api;
  final String email;
  final Json? workspace;
  final VoidCallback openPage;
  final VoidCallback openDrafts;

  @override
  State<Overview> createState() => _OverviewState();
}

class _OverviewState extends State<Overview> {
  late var _summary = _load();

  Future<Json> _load() => widget.workspace == null
      ? Future.value({})
      : widget.api.object('/dashboard?workspace_id=${widget.workspace!['id']}');

  Future<void> _refresh() async {
    setState(() {
      _summary = _load();
    });
    try {
      await _summary;
    } catch (_) {
      // LoadView displays the request error.
    }
  }

  @override
  Widget build(BuildContext context) => LoadView<Json>(
    future: _summary,
    retry: _refresh,
    builder: (summary) {
      final workspace = widget.workspace;
      return ScreenList(
        refresh: _refresh,
        children: [
          AccountBanner(
            title: workspace == null
                ? 'Your overview'
                : textValue(workspace['name']),
            subtitle: widget.email,
          ),
          const SizedBox(height: 22),
          if (workspace != null) ...[
            const Heading('Workspace activity'),
            Wrap(
              spacing: 10,
              runSpacing: 10,
              children: [
                _Metric(
                  Icons.groups_outlined,
                  textValue(summary['connected_accounts']),
                  'Connected accounts',
                ),
                _Metric(
                  Icons.article_outlined,
                  textValue(summary['total_posts']),
                  'Total posts',
                ),
                _Metric(
                  Icons.schedule_rounded,
                  textValue(summary['scheduled_posts']),
                  'Scheduled',
                ),
              ],
            ),
            const SizedBox(height: 24),
          ] else
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 12),
              child: Text('There are no active workspaces for this account.'),
            ),
          const Heading('Quick actions'),
          Card(
            child: ListTile(
              leading: const Icon(Icons.language_rounded),
              title: const Text('Manage public page'),
              trailing: const Icon(Icons.chevron_right),
              onTap: widget.openPage,
            ),
          ),
          if (workspace != null) ...[
            Card(
              child: ListTile(
                leading: const Icon(Icons.edit_note),
                title: const Text('Open drafts'),
                trailing: const Icon(Icons.chevron_right),
                onTap: widget.openDrafts,
              ),
            ),
            Card(
              child: ListTile(
                leading: const Icon(Icons.hub_outlined),
                title: const Text('Social accounts'),
                trailing: const Icon(Icons.chevron_right),
                onTap: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(
                      builder: (_) => Scaffold(
                        appBar: AppBar(title: const Text('Social accounts')),
                        body: Records(
                          api: widget.api,
                          path:
                              '/workspaces/${workspace['id']}/social-accounts',
                          title: 'Social accounts',
                          empty: 'No social accounts in this workspace.',
                          tile: (record, _) => ListTile(
                            leading: const Icon(Icons.link),
                            title: Text(textValue(record['account_name'])),
                            subtitle: Text(
                              [
                                record['platform']?['name'],
                                record['account_handle'],
                                record['status'],
                              ].whereType<String>().join(' · '),
                            ),
                          ),
                        ),
                      ),
                    ),
                  );
                },
              ),
            ),
          ],
        ],
      );
    },
  );
}

class _Metric extends StatelessWidget {
  const _Metric(this.icon, this.value, this.label);
  final IconData icon;
  final String value;
  final String label;

  @override
  Widget build(BuildContext context) => Container(
    constraints: const BoxConstraints(minWidth: 105),
    padding: const EdgeInsets.all(14),
    decoration: BoxDecoration(
      color: Colors.white,
      borderRadius: BorderRadius.circular(16),
      border: Border.all(color: const Color(0xffe6e5f1)),
    ),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 20, color: violet),
        const SizedBox(height: 6),
        Text(
          value,
          style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w800),
        ),
        Text(label, style: const TextStyle(fontSize: 12)),
      ],
    ),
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
    this.addLabel = 'Add',
  });
  final Api api;
  final String path;
  final String title;
  final String empty;
  final Widget Function(Json record, Future<void> Function() refresh) tile;
  final Future<bool> Function()? create;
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
          Heading(widget.title),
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
          if (records.isEmpty) Text(widget.empty),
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

class Drafts extends StatelessWidget {
  const Drafts({super.key, required this.api, required this.workspace});
  final Api api;
  final Json? workspace;

  Future<bool> _edit(BuildContext context, String path, [Json? draft]) {
    final data = <String, dynamic>{};
    return edit(
      context,
      Editor(
        title: draft == null ? 'New draft' : 'Edit draft',
        content: Column(
          children: [
            field('Title', (v) => data['title'] = v, value: draft?['title']),
            field(
              'Caption',
              (v) => data['caption'] = v,
              value: draft?['caption'],
              required: true,
              lines: 6,
            ),
          ],
        ),
        save: () async {
          await api.request(
            draft == null ? path : "$path/${draft['id']}",
            method: draft == null ? 'POST' : 'PUT',
            body: data,
          );
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final selected = workspace;
    if (selected == null) {
      return const Center(child: Text('There are no active workspaces.'));
    }
    final path = '/workspaces/${selected['id']}/drafts';
    final role = selected['pivot']?['role'];
    final canWrite = role == 'owner' || role == 'admin';
    return Records(
      api: api,
      path: path,
      title: 'Drafts',
      empty: 'No drafts in this workspace.',
      addLabel: 'New draft',
      create: canWrite ? () => _edit(context, path) : null,
      tile: (draft, refresh) => ListTile(
        leading: const Icon(Icons.notes_rounded),
        title: Text(
          textValue(draft['title']).isEmpty
              ? 'Untitled draft'
              : textValue(draft['title']),
        ),
        subtitle: Text(
          textValue(draft['caption']),
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
        ),
        onTap: () async {
          if (canWrite) {
            if (await _edit(context, path, draft)) await refresh();
          } else {
            await showDialog<void>(
              context: context,
              builder: (context) => AlertDialog(
                title: Text(draft['title'] as String? ?? 'Draft'),
                content: SingleChildScrollView(
                  child: SelectableText(textValue(draft['caption'])),
                ),
                actions: [
                  TextButton(
                    onPressed: () => Navigator.pop(context),
                    child: const Text('Close'),
                  ),
                ],
              ),
            );
          }
        },
        trailing: canWrite
            ? IconButton(
                tooltip: 'Delete draft',
                icon: const Icon(Icons.delete_outline),
                onPressed: () async {
                  if (!await confirm(context, 'Delete this draft?') ||
                      !context.mounted) {
                    return;
                  }
                  try {
                    await api.request("$path/${draft['id']}", method: 'DELETE');
                    if (context.mounted) await refresh();
                  } catch (error) {
                    if (context.mounted) notice(context, error);
                  }
                },
              )
            : null,
      ),
    );
  }
}

import 'package:flutter/material.dart';

import 'api.dart';
import 'ui.dart';

class ProfileViews extends StatefulWidget {
  const ProfileViews({super.key, required this.api});

  final Api api;

  @override
  State<ProfileViews> createState() => _ProfileViewsState();
}

class _ProfileViewsState extends State<ProfileViews> {
  int _page = 1;
  bool _updatingPrivacy = false;
  late Future<Json> _data = _load();

  Future<Json> _load() => widget.api.object('/page/views?page=$_page');

  Future<void> _refresh({int? page}) async {
    setState(() {
      _page = page ?? _page;
      _data = _load();
    });
    try {
      await _data;
    } catch (_) {
      // LoadView displays the request error.
    }
  }

  Future<void> _shareVisits(bool share) async {
    setState(() => _updatingPrivacy = true);
    try {
      await widget.api.request(
        '/page/views/privacy',
        method: 'PUT',
        body: {'share_visits': share},
      );
      if (mounted) await _refresh();
    } catch (error) {
      if (mounted) notice(context, error);
    } finally {
      if (mounted) setState(() => _updatingPrivacy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Profile views')),
    body: LoadView<Json>(
      future: _data,
      retry: _refresh,
      builder: (data) {
        final summary = data['summary'] as Json;
        final visitors = rows(data['data']);
        final localizations = MaterialLocalizations.of(context);

        return ScreenList(
          refresh: () => _refresh(page: 1),
          children: [
            Heading('Last ${summary['days']} days'),
            Card(
              child: Column(
                children: [
                  _count(
                    'Total views',
                    summary['total'],
                    Icons.visibility_outlined,
                  ),
                  _count(
                    'Named views',
                    summary['identified'],
                    Icons.person_outline,
                  ),
                  _count(
                    'Anonymous views',
                    summary['anonymous'],
                    Icons.people_outline,
                  ),
                ],
              ),
            ),
            const SizedBox(height: 12),
            Card(
              child: SwitchListTile(
                title: const Text('Share my profile visits'),
                subtitle: const Text(
                  'Show my name and username when I view another profile. Turning this off makes my past views anonymous.',
                ),
                value: data['share_visits'] == true,
                onChanged: _updatingPrivacy ? null : _shareVisits,
              ),
            ),
            const SizedBox(height: 16),
            const Heading('Recent viewers'),
            if (visitors.isEmpty)
              const Text('No visitors have shared their name yet.'),
            for (final visitor in visitors)
              if (visitor['name'] != null)
                Card(
                  child: ListTile(
                    leading: const Icon(Icons.person_outline),
                    title: Text(textValue(visitor['name'])),
                    subtitle: Text(
                      [
                        if (textValue(visitor['username']).isNotEmpty)
                          '@${visitor['username']}',
                        localizations.formatShortDate(
                          DateTime.parse(visitor['viewed_at'] as String)
                              .toLocal(),
                        ),
                        localizations.formatTimeOfDay(
                          TimeOfDay.fromDateTime(
                            DateTime.parse(visitor['viewed_at'] as String)
                                .toLocal(),
                          ),
                        ),
                      ].join(' · '),
                    ),
                  ),
                ),
            if (_page > 1 || data['has_more'] == true)
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  TextButton(
                    onPressed: _page <= 1
                        ? null
                        : () => _refresh(page: _page - 1),
                    child: const Text('Previous'),
                  ),
                  Text('Page $_page'),
                  TextButton(
                    onPressed: data['has_more'] == true
                        ? () => _refresh(page: _page + 1)
                        : null,
                    child: const Text('Next'),
                  ),
                ],
              ),
          ],
        );
      },
    ),
  );

  Widget _count(String label, Object? count, IconData icon) => ListTile(
    leading: Icon(icon),
    title: Text(label),
    trailing: Text(textValue(count)),
  );
}

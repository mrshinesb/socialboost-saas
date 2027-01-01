import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'api.dart';
import 'ui.dart';
import 'workspace.dart';

const _platforms = {
  'facebook': 'Facebook',
  'x': 'X (Twitter)',
  'youtube': 'YouTube',
  'tiktok': 'TikTok',
};

class SocialAccounts extends StatelessWidget {
  const SocialAccounts({super.key, required this.api, required this.workspace});

  final Api api;
  final Json workspace;

  String get _path => '/workspaces/${workspace['id']}/social-accounts';

  Future<bool> _editAccount(BuildContext context, [Json? account]) async {
    String? platform;
    final title = account == null ? 'Add account' : 'Edit account';
    final values = <String, dynamic>{};
    return edit(
      context,
      Editor(
        title: title,
        label: 'Save account',
        content: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            if (account == null) ...[
              DropdownButtonFormField<String>(
                isExpanded: true,
                decoration: const InputDecoration(labelText: 'Platform'),
                items: [
                  for (final entry in _platforms.entries)
                    DropdownMenuItem(
                      value: entry.key,
                      child: Row(
                        children: [
                          _PlatformIcon(entry.key),
                          const SizedBox(width: 8),
                          Text(entry.value),
                        ],
                      ),
                    ),
                ],
                onChanged: (value) => platform = value,
                validator: (value) =>
                    value == null ? 'Choose a platform.' : null,
              ),
              const SizedBox(height: 12),
            ],
            field(
              'Username',
              (value) => values['account_handle'] = value,
              value: account?['account_handle'] ?? account?['account_name'],
              required: true,
            ),
            TextFormField(
              initialValue: textValue(account?['profile_url']),
              decoration: const InputDecoration(
                labelText: 'Profile link',
                hintText: 'https://',
              ),
              keyboardType: TextInputType.url,
              validator: (value) {
                final uri = Uri.tryParse(value?.trim() ?? '');
                return uri != null &&
                        {'http', 'https'}.contains(uri.scheme) &&
                        uri.host.isNotEmpty
                    ? null
                    : 'Enter an HTTP or HTTPS profile link.';
              },
              onSaved: (value) => values['profile_url'] = value!.trim(),
            ),
          ],
        ),
        save: () async {
          if (account == null) {
            await api.request(
              _path,
              method: 'POST',
              body: {...values, 'platform': platform},
            );
          } else {
            await api.request(
              '$_path/${account['id']}',
              method: 'PUT',
              body: values,
            );
          }
        },
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final canEdit = {'owner', 'admin'}.contains(workspace['pivot']?['role']);
    return Scaffold(
      appBar: AppBar(title: const Text('Social accounts')),
      body: Records(
        api: api,
        path: _path,
        title: 'Saved profiles',
        header: PageHeader(
          title: 'Saved profiles',
          icon: Icons.hub_outlined,
          subtitle: textValue(workspace['name']),
        ),
        empty: 'No social profiles saved.',
        addLabel: 'Add account',
        create: canEdit ? () => _editAccount(context) : null,
        tile: (account, refresh) {
          final slug = textValue(account['platform']?['slug']);
          final url = textValue(account['profile_url']);
          return ListTile(
            leading: _PlatformIcon(slug),
            title: Text(
              textValue(account['account_handle'] ?? account['account_name']),
            ),
            subtitle: Text(
              [
                _platforms[slug] ?? textValue(account['platform']?['name']),
                if (url.isNotEmpty) url,
              ].join('\n'),
            ),
            onTap: canEdit
                ? () async {
                    if (await _editAccount(context, account)) await refresh();
                  }
                : null,
            trailing: url.isEmpty
                ? null
                : IconButton(
                    tooltip: 'Copy profile link',
                    icon: const Icon(Icons.copy_outlined),
                    onPressed: () async {
                      await Clipboard.setData(ClipboardData(text: url));
                      if (context.mounted) {
                        notice(context, 'Profile link copied.');
                      }
                    },
                  ),
          );
        },
      ),
    );
  }
}

class _PlatformIcon extends StatelessWidget {
  const _PlatformIcon(this.slug);

  final String slug;

  @override
  Widget build(BuildContext context) => switch (slug) {
    'facebook' => const Icon(Icons.facebook, color: Color(0xff165fcc)),
    'x' || 'twitter' => const SizedBox.square(
      dimension: 24,
      child: Center(child: Text('𝕏', style: TextStyle(fontSize: 20))),
    ),
    'youtube' => const Icon(Icons.smart_display, color: Color(0xffc81528)),
    'tiktok' => const Icon(Icons.tiktok),
    _ => const Icon(Icons.link),
  };
}

import 'package:flutter/material.dart';

import 'api.dart';
import 'ui.dart';
import 'web_page.dart';

class Settings extends StatelessWidget {
  const Settings({
    super.key,
    required this.api,
    required this.user,
    required this.signOut,
    this.openAdPrivacy,
  });
  final Api api;
  final Json user;
  final Future<void> Function() signOut;
  final VoidCallback? openAdPrivacy;

  @override
  Widget build(BuildContext context) => ScreenList(
    children: [
      PageHeader(
        title: textValue(user['name']),
        subtitle: textValue(user['email']),
        icon: Icons.settings_outlined,
      ),
      const SizedBox(height: 24),
      const Heading('Preferences'),
      ActionGroup(
        actions: [
          ActionTile(
            icon: Icons.palette_outlined,
            title: 'Page templates',
            onTap: () => Navigator.push(
              context,
              MaterialPageRoute(builder: (_) => Templates(api: api)),
            ),
          ),
          ActionTile(
            icon: Icons.receipt_long_outlined,
            title: 'Plans and subscription',
            onTap: () => Navigator.push(
              context,
              MaterialPageRoute(builder: (_) => Plans(api: api)),
            ),
          ),
          ActionTile(
            icon: Icons.tune,
            title: 'Language and currency',
            onTap: () => _preferences(context),
          ),
        ],
      ),
      const SizedBox(height: 24),
      const Heading('Support and privacy'),
      ActionGroup(
        actions: [
          ActionTile(
            icon: Icons.help_outline,
            title: 'Contact support',
            onTap: () => openWebPage(
              context,
              api,
              api.base.resolve('/support/contact'),
              'Contact support',
            ),
          ),
          ActionTile(
            icon: Icons.privacy_tip_outlined,
            title: 'Privacy policy',
            onTap: () => openWebPage(
              context,
              api,
              Uri.parse('https://privacy.sbglobal.uk/privacy.html'),
              'Privacy policy',
            ),
          ),
          if (openAdPrivacy case final open?)
            ActionTile(
              icon: Icons.tune_rounded,
              title: 'Ad privacy choices',
              onTap: open,
            ),
          ActionTile(
            icon: Icons.person_remove_outlined,
            title: 'Delete account',
            onTap: () => openWebPage(
              context,
              api,
              api.base.resolve('/delete-account'),
              'Delete account',
            ),
          ),
        ],
      ),
      const SizedBox(height: 18),
      OutlinedButton.icon(
        icon: const Icon(Icons.logout),
        label: const Text('Sign out'),
        onPressed: () async {
          if (!await confirm(context, 'Sign out of CloudFolio?') ||
              !context.mounted) {
            return;
          }
          try {
            await signOut();
          } catch (error) {
            if (context.mounted) notice(context, error);
          }
        },
      ),
    ],
  );

  Future<void> _preferences(BuildContext context) async {
    try {
      final result = await api.snapshot('/preferences');
      if (!context.mounted) return;
      final data = <String, dynamic>{
        'language': result['language'],
        'currency': result['currency'],
      };
      Widget select(String key, String label, Json values) =>
          DropdownButtonFormField<String>(
            isExpanded: true,
            initialValue: data[key] as String? ?? '',
            decoration: InputDecoration(labelText: label),
            items: [
              DropdownMenuItem(
                value: '',
                child: Text('Site default (${result['default_$key']})'),
              ),
              for (final entry in values.entries)
                DropdownMenuItem(
                  value: entry.key,
                  child: Text(
                    key == 'currency'
                        ? '${entry.key} · ${entry.value}'
                        : textValue(entry.value),
                  ),
                ),
            ],
            onChanged: (value) => data[key] = value == '' ? null : value,
          );
      if (await edit(
            context,
            Editor(
              title: 'Language and currency',
              content: Column(
                children: [
                  select(
                    'language',
                    'Account language',
                    result['languages'] as Json,
                  ),
                  const SizedBox(height: 12),
                  select(
                    'currency',
                    'Shop currency',
                    result['currencies'] as Json,
                  ),
                ],
              ),
              save: () async =>
                  api.request('/preferences', method: 'PUT', body: data),
            ),
          ) &&
          context.mounted) {
        notice(context, 'Preferences saved.');
      }
    } catch (error) {
      if (context.mounted) notice(context, error);
    }
  }
}

class Plans extends StatefulWidget {
  const Plans({super.key, required this.api});
  final Api api;

  @override
  State<Plans> createState() => _PlansState();
}

class _PlansState extends State<Plans> {
  late var _data = _load();

  Future<({List<Json> plans, Json subscription})> _load() async {
    final results = await Future.wait([
      widget.api.request('/plans'),
      widget.api.request('/subscription'),
    ]);
    return (plans: rows(results.first), subscription: results.last as Json);
  }

  Future<void> _refresh() async {
    setState(() {
      _data = _load();
    });
    try {
      await _data;
    } catch (_) {
      // LoadView displays the request error.
    }
  }

  Future<void> _request(Json plan, Json gateways) async {
    final saved = await Navigator.push<bool>(
      context,
      MaterialPageRoute(
        builder: (_) =>
            _PlanRequest(api: widget.api, plan: plan, gateways: gateways),
      ),
    );
    if (mounted && saved == true) await _refresh();
  }

  Future<void> _withdraw(Json pending) async {
    if (!await confirm(context, 'Withdraw the plan request?') || !mounted) {
      return;
    }
    try {
      await widget.api.request(
        '/subscription/requests/${pending['id']}',
        method: 'DELETE',
      );
      if (mounted) await _refresh();
    } catch (error) {
      if (mounted) notice(context, error);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Plans')),
    body: LoadView(
      future: _data,
      retry: _refresh,
      builder: (data) {
        final current = data.subscription['current'] as Json?;
        final pending = data.subscription['pending'] as Json?;
        return ScreenList(
          refresh: _refresh,
          children: [
            PageHeader(
              title: 'Subscription',
              icon: Icons.receipt_long_outlined,
              subtitle: current == null
                  ? 'No active plan'
                  : 'Current plan · ${current['plan']['name']}',
            ),
            if (pending != null) ...[
              const SizedBox(height: 12),
              Card(
                child: ListTile(
                  leading: const Icon(Icons.schedule),
                  title: Text('Pending · ${pending['plan']['name']}'),
                  trailing: TextButton(
                    onPressed: () => _withdraw(pending),
                    child: const Text('Withdraw'),
                  ),
                ),
              ),
            ],
            const SizedBox(height: 24),
            const Heading('Available plans'),
            for (final plan in data.plans)
              Card(
                child: ListTile(
                  title: Text(textValue(plan['name'])),
                  subtitle: Text(
                    [
                      '${money(plan['price_minor'], plan['currency'])} / ${plan['billing_interval']}',
                      plan['item_limit'] == null
                          ? 'Unlimited page items'
                          : "${plan['item_limit']} page items",
                      if (textValue(plan['description']).isNotEmpty)
                        textValue(plan['description']),
                    ].join('\n'),
                  ),
                  trailing: current?['plan']['id'] == plan['id']
                      ? const Icon(
                          Icons.check_circle_outline,
                          semanticLabel: 'Current plan',
                        )
                      : pending != null
                      ? null
                      : TextButton(
                          onPressed: () => _request(
                            plan,
                            (data.subscription['gateways'] as Json?) ?? {},
                          ),
                          child: const Text('Request'),
                        ),
                ),
              ),
          ],
        );
      },
    ),
  );
}

class _PlanRequest extends StatefulWidget {
  const _PlanRequest({
    required this.api,
    required this.plan,
    this.gateways = const {},
  });
  final Api api;
  final Json plan;
  final Json gateways;

  @override
  State<_PlanRequest> createState() => _PlanRequestState();
}

class _PlanRequestState extends State<_PlanRequest> {
  final _promo = TextEditingController();
  Json? _quote;
  bool _checking = false;

  @override
  void dispose() {
    _promo.dispose();
    super.dispose();
  }

  Future<void> _check() async {
    final code = _promo.text.trim();
    if (code.isEmpty) return;
    setState(() {
      _quote = null;
      _checking = true;
    });
    try {
      final quote = await widget.api.object(
        '/subscription/promo',
        method: 'POST',
        body: {'plan_id': widget.plan['id'], 'promo_code': code},
      );
      if (mounted && code == _promo.text.trim()) setState(() => _quote = quote);
    } catch (error) {
      if (mounted) notice(context, error);
    } finally {
      if (mounted) setState(() => _checking = false);
    }
  }

  Future<void> _pay(String provider) async {
    final code = _promo.text.trim();
    if (code.isNotEmpty && _quote == null) {
      notice(context, 'Check the promo code before paying.');
      return;
    }
    try {
      final result = await widget.api.object(
        '/subscription/checkout/${widget.plan['id']}',
        method: 'POST',
        body: {'provider': provider, if (code.isNotEmpty) 'promo_code': code},
      );
      if (!mounted) return;
      final paid = await openCheckout(
        context,
        Uri.parse(textValue(result['checkout_url'])),
      );
      if (mounted && paid) Navigator.pop(context, true);
    } catch (error) {
      if (mounted) notice(context, error);
    }
  }

  @override
  Widget build(BuildContext context) => Editor(
    title: 'Request ${widget.plan['name']}',
    label: 'Send request',
    content: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Heading(
          'Plan change',
          subtitle:
              '${money(widget.plan['price_minor'], widget.plan['currency'])} / ${widget.plan['billing_interval']}',
        ),
        const Text(
          'Your current plan stays active until staff approve the request.',
        ),
        const SizedBox(height: 16),
        TextField(
          controller: _promo,
          decoration: const InputDecoration(labelText: 'Promo code (optional)'),
          onChanged: (_) {
            if (_quote != null) setState(() => _quote = null);
          },
        ),
        TextButton(
          onPressed: _checking ? null : _check,
          child: const Text('Check code'),
        ),
        if (_quote != null)
          Text(
            'First period · ${money(_quote!['total_minor'], _quote!['currency'])}',
          ),
        if ((widget.plan['price_minor'] as num? ?? 0) > 0) ...[
          const SizedBox(height: 16),
          if (widget.gateways['stripe'] == true)
            FilledButton(
              onPressed: () => _pay('stripe'),
              child: const Text('Pay with Stripe'),
            ),
          if (widget.gateways['paypal'] == true)
            FilledButton(
              onPressed: () => _pay('paypal'),
              child: const Text('Pay with PayPal'),
            ),
          if (widget.gateways['stripe'] == true ||
              widget.gateways['paypal'] == true)
            const Text('Paying activates the plan immediately.'),
        ],
      ],
    ),
    save: () async {
      final code = _promo.text.trim();
      if (code.isNotEmpty && _quote == null) {
        throw const ApiFailure(
          'Check the promo code before sending the request.',
        );
      }
      await widget.api.request(
        '/subscription/requests/${widget.plan['id']}',
        method: 'POST',
        body: {
          if (code.isNotEmpty) ...{
            'promo_code': code,
            'quoted_minor': _quote!['total_minor'],
          },
        },
      );
    },
  );
}

class Templates extends StatefulWidget {
  const Templates({super.key, required this.api});
  final Api api;

  @override
  State<Templates> createState() => _TemplatesState();
}

class _TemplatesState extends State<Templates> {
  late var _catalog = widget.api.object('/templates');
  bool _busy = false;

  Future<void> _refresh() async {
    setState(() {
      _catalog = widget.api.object('/templates');
    });
    try {
      await _catalog;
    } catch (_) {
      // LoadView displays the request error.
    }
  }

  Future<void> _action(Json design, {bool withdraw = false}) async {
    if (_busy) return;
    if (withdraw &&
        (!await confirm(context, 'Withdraw the template request?') ||
            !mounted)) {
      return;
    }
    setState(() => _busy = true);
    try {
      if (withdraw) {
        await widget.api.request(
          '/templates/orders/${design['order']['id']}',
          method: 'DELETE',
        );
      } else {
        await widget.api.request(
          '/templates/${design['id']}',
          method: 'POST',
          body: {
            'action': design['can_apply'] == true ? 'apply' : 'request',
            'price_minor': design['price_minor'],
          },
        );
      }
      if (mounted) await _refresh();
    } catch (error) {
      if (mounted) notice(context, error);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _buy(Json design, String provider) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      final result = await widget.api.object(
        '/templates/${design['id']}/checkout',
        method: 'POST',
        body: {'provider': provider},
      );
      if (!mounted) return;
      await openCheckout(context, Uri.parse(textValue(result['checkout_url'])));
      if (mounted) await _refresh();
    } catch (error) {
      if (mounted) notice(context, error);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _customize(Json design) async {
    final path = '/templates/${design['id']}/paper';
    try {
      final result = await widget.api.object(path);
      if (!mounted) return;
      final settings = result['settings'] as Json;
      final data = Map<String, dynamic>.from(result['overrides'] as Json);
      final content = Map<String, dynamic>.from(data['content'] as Json? ?? {});
      data['content'] = content;
      final fields = <String, String>{
        'name': 'Display name',
        'role': 'Headline',
        'intro': 'Introduction',
        'bio': 'About',
        'overview': 'Services introduction',
        'services': 'Services',
        'skills': 'Skills',
        'process': 'Process',
        'future': 'Goals',
        'email': 'Public email',
        'website': 'Website',
        'social': 'Social handle',
        'social_url': 'Social link',
        'location': 'Location',
      };
      final saved = await edit(
        context,
        Editor(
          title: 'Customize ${design['name']}',
          content: Column(
            children: [
              for (final entry in fields.entries)
                field(
                  entry.value,
                  (value) {
                    if (value.isEmpty) {
                      content.remove(entry.key);
                    } else {
                      content[entry.key] = value;
                    }
                  },
                  value: content[entry.key],
                  lines:
                      [
                        'intro',
                        'bio',
                        'overview',
                        'services',
                        'skills',
                        'process',
                        'future',
                      ].contains(entry.key)
                      ? 3
                      : 1,
                ),
              DropdownButtonFormField<String>(
                isExpanded: true,
                initialValue: textValue(settings['font']),
                decoration: const InputDecoration(labelText: 'Font'),
                items: const [
                  DropdownMenuItem(value: 'classic', child: Text('Classic')),
                  DropdownMenuItem(value: 'modern', child: Text('Modern')),
                  DropdownMenuItem(value: 'serif', child: Text('Serif')),
                ],
                onChanged: (value) => data['font'] = value,
              ),
              const SizedBox(height: 12),
              StatefulBuilder(
                builder: (context, update) => SwitchListTile(
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Show page QR in contact section'),
                  value: (data['profile_qr'] ?? settings['profile_qr']) == true,
                  onChanged: (value) =>
                      update(() => data['profile_qr'] = value),
                ),
              ),
            ],
          ),
          save: () async => widget.api.request(path, method: 'PUT', body: data),
        ),
      );
      if (mounted && saved) notice(context, 'Template settings saved.');
    } catch (error) {
      if (mounted) notice(context, error);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Templates')),
    body: LoadView<Json>(
      future: _catalog,
      retry: _refresh,
      builder: (catalog) => ScreenList(
        refresh: _refresh,
        children: [
          const PageHeader(
            title: 'Page templates',
            icon: Icons.palette_outlined,
          ),
          const SizedBox(height: 16),
          for (final design in rows(catalog['data']))
            Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      textValue(design['name']),
                      style: Theme.of(context).textTheme.titleLarge,
                    ),
                    Text(
                      "${design['layout']} · ${money(design['price_minor'], design['currency'])}",
                    ),
                    const SizedBox(height: 8),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        if (catalog['active_template_id'] == design['id'])
                          const Chip(
                            label: Text('Current template'),
                            backgroundColor: mint,
                          )
                        else if (design['order']?['status'] == 'pending')
                          OutlinedButton(
                            onPressed: _busy
                                ? null
                                : () => _action(design, withdraw: true),
                            child: const Text('Withdraw pending request'),
                          )
                        else
                          FilledButton(
                            onPressed: _busy ? null : () => _action(design),
                            child: Text(
                              design['can_apply'] == true ? 'Apply' : 'Request',
                            ),
                          ),
                        if (design['can_apply'] != true &&
                            (design['price_minor'] as num? ?? 0) > 0) ...[
                          if ((catalog['gateways'] as Json?)?['stripe'] == true)
                            FilledButton(
                              onPressed: _busy
                                  ? null
                                  : () => _buy(design, 'stripe'),
                              child: const Text('Buy with Stripe'),
                            ),
                          if ((catalog['gateways'] as Json?)?['paypal'] == true)
                            FilledButton(
                              onPressed: _busy
                                  ? null
                                  : () => _buy(design, 'paypal'),
                              child: const Text('Buy with PayPal'),
                            ),
                        ],
                        if (design['can_customize'] == true)
                          TextButton(
                            onPressed: _busy ? null : () => _customize(design),
                            child: const Text('Customize'),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    ),
  );
}

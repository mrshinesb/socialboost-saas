import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'api.dart';
import 'ui.dart';
import 'web_page.dart';

class SignIn extends StatelessWidget {
  const SignIn({super.key, required this.api, required this.adopt});

  final Api api;
  final Future<void> Function(Json) adopt;

  @override
  Widget build(BuildContext context) {
    final credentials = <String, dynamic>{'device_name': 'CloudFolio Mobile'};
    return _AuthShell(
      title: 'Sign in',
      icon: Icons.fingerprint,
      heading: 'CLOUDFOLIO',
      footer: Column(
        children: [
          Wrap(
            alignment: WrapAlignment.center,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              const Padding(
                padding: EdgeInsets.only(top: 12),
                child: Text("Don't have an account? "),
              ),
              TextButton(
                onPressed: () => Navigator.push(
                  context,
                  MaterialPageRoute(
                    builder: (_) => Registration(api: api, adopt: adopt),
                  ),
                ),
                child: const Text('Create an account'),
              ),
            ],
          ),
          TextButton(
            onPressed: () => Navigator.push(
              context,
              MaterialPageRoute(builder: (_) => ForgotPassword(api: api)),
            ),
            child: const Text('Forgot password?'),
          ),
          TextButton(
            onPressed: () => openWebPage(
              context,
              api,
              Uri.parse('https://privacy.sbglobal.uk/privacy.html'),
              'Privacy policy',
            ),
            child: const Text('Privacy policy'),
          ),
        ],
      ),
      child: _LoginForm(api: api, adopt: adopt, credentials: credentials),
    );
  }
}

class ForgotPassword extends StatefulWidget {
  const ForgotPassword({super.key, required this.api});
  final Api api;

  @override
  State<ForgotPassword> createState() => _ForgotPasswordState();
}

class _ForgotPasswordState extends State<ForgotPassword> {
  final _form = GlobalKey<FormState>();
  String _email = '';
  bool _busy = false;
  String? _error;

  Future<void> _send() async {
    if (!_form.currentState!.validate()) return;
    _form.currentState!.save();
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final response = await widget.api.object(
        '/auth/forgot-password',
        method: 'POST',
        body: {'email': _email},
      );
      if (mounted) notice(context, textValue(response['message']));
    } catch (error) {
      if (mounted) setState(() => _error = error.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => _AuthShell(
    title: 'Forgot password',
    icon: Icons.lock_reset,
    heading: 'Reset your password',
    footer: TextButton(
      onPressed: () => Navigator.pop(context),
      child: const Text('Back to sign in'),
    ),
    child: Form(
      key: _form,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const Text('Enter your email and we will send you a reset link.'),
          const SizedBox(height: 24),
          field(
            'Email',
            (value) => _email = value,
            required: true,
            keyboard: TextInputType.emailAddress,
          ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: Text(
                _error!,
                style: TextStyle(color: Theme.of(context).colorScheme.error),
              ),
            ),
          FilledButton(
            onPressed: _busy ? null : _send,
            child: Text(_busy ? 'PLEASE WAIT...' : 'SEND RESET LINK'),
          ),
        ],
      ),
    ),
  );
}

class _AuthShell extends StatelessWidget {
  const _AuthShell({
    required this.title,
    required this.icon,
    required this.heading,
    required this.child,
    required this.footer,
  });
  final String title;
  final IconData icon;
  final String heading;
  final Widget child;
  final Widget footer;

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(title)),
    body: ScreenList(
      maxWidth: 480,
      children: [
        PageHeader(title: heading, icon: icon),
        const SizedBox(height: 16),
        Card(
          child: Padding(padding: const EdgeInsets.all(18), child: child),
        ),
        const SizedBox(height: 8),
        footer,
      ],
    ),
  );
}

class _AuthEditor extends StatefulWidget {
  const _AuthEditor({
    required this.title,
    required this.label,
    required this.save,
    required this.content,
  });
  final String title;
  final String label;
  final Future<void> Function() save;
  final Widget content;

  @override
  State<_AuthEditor> createState() => _AuthEditorState();
}

class _AuthEditorState extends State<_AuthEditor> {
  final _form = GlobalKey<FormState>();
  bool _busy = false;
  String? _error;

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    _form.currentState!.save();
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.save();
      if (mounted) Navigator.pop(context, true);
    } catch (error) {
      if (mounted) {
        setState(() {
          _error = error.toString();
          _busy = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) => _AuthShell(
    title: widget.title,
    icon: Icons.corporate_fare_outlined,
    heading: 'Create account',
    footer: TextButton(
      onPressed: _busy ? null : () => Navigator.pop(context),
      child: const Text('Already a member? Login here'),
    ),
    child: Form(
      key: _form,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          widget.content,
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: Text(
                _error!,
                style: TextStyle(color: Theme.of(context).colorScheme.error),
              ),
            ),
          FilledButton(
            onPressed: _busy ? null : _submit,
            child: Text(_busy ? 'PROCESSING...' : widget.label.toUpperCase()),
          ),
        ],
      ),
    ),
  );
}

class _LoginForm extends StatefulWidget {
  const _LoginForm({
    required this.api,
    required this.adopt,
    required this.credentials,
  });
  final Api api;
  final Future<void> Function(Json) adopt;
  final Json credentials;

  @override
  State<_LoginForm> createState() => _LoginFormState();
}

class _LoginFormState extends State<_LoginForm> {
  final _form = GlobalKey<FormState>();
  bool _busy = false;
  String? _error;

  Future<void> _login() async {
    if (!_form.currentState!.validate()) return;
    _form.currentState!.save();
    setState(() {
      _error = null;
      _busy = true;
    });
    try {
      await widget.adopt(
        await widget.api.object(
          '/auth/login',
          method: 'POST',
          body: widget.credentials,
        ),
      );
    } catch (error) {
      if (mounted) setState(() => _error = error.toString());
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Form(
    key: _form,
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        field(
          'Email or username',
          (value) => widget.credentials['email'] = value,
          required: true,
        ),
        field(
          'Password',
          (value) => widget.credentials['password'] = value,
          required: true,
          secret: true,
        ),
        if (_error != null)
          Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: Text(
              _error!,
              style: TextStyle(color: Theme.of(context).colorScheme.error),
            ),
          ),
        FilledButton(
          onPressed: _busy ? null : _login,
          child: Text(_busy ? 'Signing in…' : 'Sign in'),
        ),
      ],
    ),
  );
}

class Registration extends StatefulWidget {
  const Registration({super.key, required this.api, required this.adopt});
  final Api api;
  final Future<void> Function(Json) adopt;

  @override
  State<Registration> createState() => _RegistrationState();
}

class _RegistrationState extends State<Registration> {
  final _data = <String, dynamic>{'category': 'personal'};
  late var _plans = widget.api.request('/plans').then(rows);
  late var _captcha = widget.api.object('/auth/captcha');
  final _promo = TextEditingController();
  Json? _quote;
  int? _quotedPlan;
  String? _quotedCode;

  @override
  void dispose() {
    _promo.dispose();
    super.dispose();
  }

  Future<void> _quotePromo() async {
    final plan = _data['plan_id'];
    final code = _promo.text.trim();
    if (plan is! int || code.isEmpty) return;
    try {
      final result = await widget.api.object(
        '/auth/register/promo',
        method: 'POST',
        body: {'plan_id': plan, 'promo_code': code},
      );
      if (!mounted || plan != _data['plan_id'] || code != _promo.text.trim()) {
        return;
      }
      setState(() {
        _quote = result;
        _quotedPlan = plan;
        _quotedCode = code;
      });
    } catch (error) {
      if (mounted) notice(context, error);
    }
  }

  void _newCaptcha() {
    setState(() {
      _data.remove('captcha_id');
      _data.remove('captcha');
      _captcha = widget.api.object('/auth/captcha');
    });
  }

  Future<void> _register() async {
    if (_data['captcha_id'] == null || _data['captcha'] == null) {
      throw const ApiFailure(
        'Wait for the image code and enter it before registering.',
      );
    }
    final code = _promo.text.trim();
    final payload = {..._data};
    if (code.isNotEmpty) {
      payload['promo_code'] = code;
      if (_quotedPlan == _data['plan_id'] && _quotedCode == code) {
        payload['quoted_minor'] = _quote?['total_minor'];
      }
    }
    try {
      await widget.adopt(
        await widget.api.object(
          '/auth/register',
          method: 'POST',
          body: payload,
        ),
      );
    } catch (_) {
      if (mounted) {
        _newCaptcha();
      }
      rethrow;
    }
  }

  @override
  Widget build(BuildContext context) => LoadView<List<Json>>(
    future: _plans,
    retry: () => setState(() {
      _plans = widget.api.request('/plans').then(rows);
    }),
    builder: (plans) {
      if (plans.isEmpty) {
        return Scaffold(
          appBar: AppBar(),
          body: const Center(
            child: Text('Registration has no available plans.'),
          ),
        );
      }
      _data['plan_id'] ??= plans.first['id'];
      return _AuthEditor(
        title: 'Create an account',
        label: 'Create account',
        save: _register,
        content: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            field('Name', (v) => _data['name'] = v, required: true),
            field(
              'Email',
              (v) => _data['email'] = v,
              required: true,
              keyboard: TextInputType.emailAddress,
            ),
            field('Username (optional)', (v) => _data['username'] = v),
            field(
              'Password',
              (v) => _data['password'] = v,
              required: true,
              secret: true,
            ),
            field(
              'Confirm password',
              (v) => _data['password_confirmation'] = v,
              required: true,
              secret: true,
            ),
            DropdownButtonFormField<String>(
              isExpanded: true,
              initialValue: 'personal',
              decoration: const InputDecoration(labelText: 'Page type'),
              items: const [
                DropdownMenuItem(value: 'personal', child: Text('Portfolio')),
                DropdownMenuItem(value: 'cafe', child: Text('Café menu')),
              ],
              onChanged: (value) => _data['category'] = value,
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<int>(
              isExpanded: true,
              initialValue: _data['plan_id'] as int,
              decoration: const InputDecoration(labelText: 'Plan'),
              items: [
                for (final plan in plans)
                  DropdownMenuItem(
                    value: plan['id'] as int,
                    child: Text(
                      '${plan['name']} · ${money(plan['price_minor'], plan['currency'])}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                    ),
                  ),
              ],
              onChanged: (value) => setState(() {
                _data['plan_id'] = value;
                _quote = null;
              }),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _promo,
              decoration: const InputDecoration(
                labelText: 'Promo code (optional)',
              ),
              onChanged: (_) {
                if (_quote != null) setState(() => _quote = null);
              },
            ),
            TextButton(onPressed: _quotePromo, child: const Text('Check code')),
            if (_quote != null)
              Text(
                'First period · ${money(_quote!['total_minor'], _quote!['currency'])}',
              ),
            const SizedBox(height: 12),
            FutureBuilder<Json>(
              future: _captcha,
              builder: (context, snapshot) {
                if (snapshot.connectionState == ConnectionState.waiting) {
                  return const LinearProgressIndicator();
                }
                if (snapshot.hasError) return Text(snapshot.error.toString());
                final captcha = snapshot.requireData;
                _data['captcha_id'] = captcha['captcha_id'];
                final bytes = base64Decode(
                  (captcha['image'] as String).split(',').last,
                );
                return Column(
                  children: [
                    Image.memory(bytes, height: 60),
                    KeyedSubtree(
                      key: ValueKey(captcha['captcha_id']),
                      child: field(
                        'Image code',
                        (v) => _data['captcha'] = v,
                        required: true,
                        keyboard: TextInputType.number,
                      ),
                    ),
                  ],
                );
              },
            ),
            TextButton(
              onPressed: _newCaptcha,
              child: const Text('New image code'),
            ),
          ],
        ),
      );
    },
  );
}

class VerifyAccount extends StatefulWidget {
  const VerifyAccount({
    super.key,
    required this.api,
    required this.email,
    required this.reload,
    required this.signOut,
  });
  final Api api;
  final String email;
  final Future<void> Function() reload;
  final Future<void> Function() signOut;

  @override
  State<VerifyAccount> createState() => _VerifyAccountState();
}

class _VerifyAccountState extends State<VerifyAccount> {
  final _code = TextEditingController();
  bool _busy = false;

  @override
  void dispose() {
    _code.dispose();
    super.dispose();
  }

  Future<void> _run(Future<void> Function() action) async {
    setState(() => _busy = true);
    try {
      await action();
    } catch (error) {
      if (mounted) notice(context, error);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('CloudFolio')),
    body: ScreenList(
      children: [
        PageHeader(
          title: 'Check your email',
          icon: Icons.mark_email_unread_outlined,
          subtitle: 'Enter the six-digit code sent to ${widget.email}.',
        ),
        const SizedBox(height: 24),
        TextField(
          controller: _code,
          decoration: const InputDecoration(labelText: 'Verification code'),
          keyboardType: TextInputType.number,
          inputFormatters: [
            FilteringTextInputFormatter.digitsOnly,
            LengthLimitingTextInputFormatter(6),
          ],
        ),
        const SizedBox(height: 16),
        FilledButton(
          onPressed: _busy
              ? null
              : () => _run(() async {
                  if (_code.text.length != 6) {
                    throw const ApiFailure('Enter all six digits.');
                  }
                  await widget.api.request(
                    '/auth/verify',
                    method: 'POST',
                    body: {'code': _code.text},
                  );
                  await widget.reload();
                }),
          child: const Text('Verify email'),
        ),
        TextButton(
          onPressed: _busy
              ? null
              : () => _run(() async {
                  await widget.api.request(
                    '/auth/verification-notification',
                    method: 'POST',
                    body: {},
                  );
                  if (context.mounted) {
                    notice(context, 'A new code was requested.');
                  }
                }),
          child: const Text('Resend code'),
        ),
        TextButton(
          onPressed: _busy ? null : () => _run(widget.signOut),
          child: const Text('Sign out'),
        ),
      ],
    ),
  );
}

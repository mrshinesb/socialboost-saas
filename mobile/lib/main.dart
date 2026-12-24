import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'account.dart';
import 'api.dart';
import 'public_page.dart';
import 'settings.dart';
import 'ui.dart';
import 'workspace.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  try {
    runApp(CloudFolio(api: Api(apiBase())));
  } on ArgumentError catch (error) {
    runApp(
      MaterialApp(
        home: Scaffold(
          body: Center(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Text(textValue(error.message)),
            ),
          ),
        ),
      ),
    );
  }
}

class CloudFolio extends StatefulWidget {
  const CloudFolio({super.key, required this.api});
  final Api api;

  @override
  State<CloudFolio> createState() => _CloudFolioState();
}

class _CloudFolioState extends State<CloudFolio> {
  final _navigator = GlobalKey<NavigatorState>();
  final _storage = const FlutterSecureStorage(
    aOptions: AndroidOptions(encryptedSharedPreferences: true),
  );
  late final _tokenKey = 'session:${widget.api.base}';
  Json? _session;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    widget.api.onUnauthorized = _expire;
    _restore();
  }

  @override
  void dispose() {
    widget.api.onUnauthorized = null;
    widget.api.close();
    super.dispose();
  }

  Future<void> _restore() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final token = await _storage.read(key: _tokenKey);
      if (!mounted) return;
      widget.api.token = token;
      if (token != null) await _reload();
    } on ApiFailure catch (error) {
      if (error.status == 403) {
        await _clearSession();
      } else if (mounted && error.status != 401) {
        setState(() => _error = error.message);
      }
    } catch (error) {
      if (mounted) {
        setState(() => _error = 'Could not restore the saved session. $error');
      }
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _adopt(Json session) async {
    final token = session['token'] as String;
    await _storage.write(key: _tokenKey, value: token);
    if (!mounted) return;
    widget.api.token = token;
    setState(() => _session = session);
  }

  Future<void> _reload() async {
    final session = await widget.api.object('/auth/status');
    if (mounted && widget.api.token != null) setState(() => _session = session);
  }

  void _expire() async {
    try {
      await _clearSession();
    } catch (_) {
      if (mounted) {
        setState(() => _error = 'Could not clear the saved session.');
      }
    }
  }

  Future<void> _clearSession() async {
    widget.api.token = null;
    if (mounted) {
      _navigator.currentState?.popUntil((route) => route.isFirst);
      setState(() => _session = null);
    }
    await _storage.delete(key: _tokenKey);
  }

  Future<void> _signOut() async {
    try {
      await widget.api.request('/auth/logout', method: 'POST');
    } on ApiFailure catch (error) {
      if (error.status != 401 && error.status != 403) rethrow;
    }
    await _clearSession();
  }

  @override
  Widget build(BuildContext context) => MaterialApp(
    navigatorKey: _navigator,
    debugShowCheckedModeBanner: false,
    title: 'CloudFolio',
    theme: ThemeData(
      colorScheme: ColorScheme.fromSeed(seedColor: violet),
      scaffoldBackgroundColor: canvas,
      appBarTheme: const AppBarTheme(
        backgroundColor: canvas,
        foregroundColor: ink,
      ),
      cardTheme: CardThemeData(
        margin: const EdgeInsets.only(bottom: 8),
        color: Colors.white,
        elevation: 0,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(16),
          side: const BorderSide(color: Color(0xffe6e5f1)),
        ),
      ),
      navigationBarTheme: const NavigationBarThemeData(
        backgroundColor: Colors.white,
        indicatorColor: Color(0xffe7e2ff),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: Colors.white,
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(14)),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: violet,
          minimumSize: const Size(0, 48),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(14),
          ),
        ),
      ),
    ),
    home: _screen(),
  );

  Widget _screen() {
    if (_loading) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }
    if (_error case final error?) {
      return Scaffold(
        body: SafeArea(
          child: ScreenList(
            children: [
              const Heading('CloudFolio'),
              Text(error),
              const SizedBox(height: 12),
              FilledButton(onPressed: _restore, child: const Text('Try again')),
            ],
          ),
        ),
      );
    }
    final session = _session;
    if (session == null) return SignIn(api: widget.api, adopt: _adopt);
    final user = session['user'] as Json;
    if (session['verification_required'] == true) {
      return VerifyAccount(
        api: widget.api,
        email: textValue(user['email']),
        reload: _reload,
        signOut: _signOut,
      );
    }
    return _Home(api: widget.api, user: user, signOut: _signOut);
  }
}

class _Home extends StatefulWidget {
  const _Home({required this.api, required this.user, required this.signOut});
  final Api api;
  final Json user;
  final Future<void> Function() signOut;

  @override
  State<_Home> createState() => _HomeState();
}

class _HomeState extends State<_Home> {
  int _tab = 0;
  int? _workspaceId;
  late var _workspaces = widget.api.request('/workspaces').then(rows);

  void _selectTab(int index) => setState(() => _tab = index);

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Image.asset(
        'assets/cloudfolio-logo.png',
        width: 138,
        height: 46,
        semanticLabel: 'CloudFolio',
      ),
      actions: [
        if (_tab == 0 || _tab == 2)
          FutureBuilder<List<Json>>(
            future: _workspaces,
            builder: (context, snapshot) {
              final workspaces = snapshot.data ?? [];
              if (workspaces.length < 2) return const SizedBox.shrink();
              return PopupMenuButton<int>(
                tooltip: 'Switch workspace',
                icon: const Icon(Icons.swap_horiz_rounded),
                initialValue: _workspaceId ?? workspaces.first['id'] as int,
                onSelected: (value) => setState(() => _workspaceId = value),
                itemBuilder: (context) => [
                  for (final workspace in workspaces)
                    PopupMenuItem(
                      value: workspace['id'] as int,
                      child: Text(textValue(workspace['name'])),
                    ),
                ],
              );
            },
          ),
        const SizedBox(width: 8),
      ],
    ),
    body: switch (_tab) {
      1 => PublicPage(api: widget.api),
      3 => Settings(
        api: widget.api,
        user: widget.user,
        signOut: widget.signOut,
      ),
      _ => LoadView<List<Json>>(
        future: _workspaces,
        retry: () => setState(() {
          _workspaces = widget.api.request('/workspaces').then(rows);
        }),
        builder: (workspaces) {
          final selected =
              workspaces
                  .where((row) => row['id'] == _workspaceId)
                  .firstOrNull ??
              workspaces.firstOrNull;
          return _tab == 2
              ? Drafts(
                  key: ValueKey(selected?['id']),
                  api: widget.api,
                  workspace: selected,
                )
              : Overview(
                  key: ValueKey(selected?['id']),
                  api: widget.api,
                  email: textValue(widget.user['email']),
                  workspace: selected,
                  openPage: () => _selectTab(1),
                  openDrafts: () => _selectTab(2),
                );
        },
      ),
    },
    bottomNavigationBar: NavigationBar(
      selectedIndex: _tab,
      onDestinationSelected: _selectTab,
      destinations: const [
        NavigationDestination(
          icon: Icon(Icons.space_dashboard_outlined),
          selectedIcon: Icon(Icons.space_dashboard),
          label: 'Overview',
        ),
        NavigationDestination(
          icon: Icon(Icons.language_outlined),
          selectedIcon: Icon(Icons.language),
          label: 'Page',
        ),
        NavigationDestination(
          icon: Icon(Icons.edit_note_outlined),
          selectedIcon: Icon(Icons.edit_note),
          label: 'Drafts',
        ),
        NavigationDestination(
          icon: Icon(Icons.settings_outlined),
          selectedIcon: Icon(Icons.settings),
          label: 'Settings',
        ),
      ],
    ),
  );
}

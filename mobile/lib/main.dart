import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'ads.dart';
import 'account.dart';
import 'api.dart';
import 'public_page.dart';
import 'public_views.dart';
import 'settings.dart';
import 'ui.dart';
import 'workspace.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  try {
    final bannerAdUnit = configuredBannerAdUnit(
      platform: defaultTargetPlatform,
      release: kReleaseMode,
      testAds: const bool.fromEnvironment('ADMOB_TEST_ADS'),
      androidId: const String.fromEnvironment('ADMOB_ANDROID_BANNER_ID'),
      iosId: const String.fromEnvironment('ADMOB_IOS_BANNER_ID'),
    );
    runApp(CloudFolio(api: Api(apiBase()), bannerAdUnit: bannerAdUnit));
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
  const CloudFolio({super.key, required this.api, this.bannerAdUnit});
  final Api api;
  final String? bannerAdUnit;

  @override
  State<CloudFolio> createState() => _CloudFolioState();
}

class _CloudFolioState extends State<CloudFolio> {
  final _navigator = GlobalKey<NavigatorState>();
  final _storage = const FlutterSecureStorage(
    aOptions: AndroidOptions(encryptedSharedPreferences: true),
  );
  late final _tokenKey = 'session:${widget.api.base}';
  late final _ads = switch (widget.bannerAdUnit) {
    final id? => AdMobSession(id),
    null => null,
  };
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
    _ads?.dispose();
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

    // Registration responses can omit the current verification state. Fetch
    // the canonical session after adopting the token so new accounts always
    // redirect to the verification-code screen before entering the app.
    var current = session;
    if (!session.containsKey('user') ||
        !session.containsKey('verification_required')) {
      final status = await widget.api.object('/auth/status');
      current = {...status, 'token': token};
    }
    if (mounted) setState(() => _session = current);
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
      await widget.api.request('/auth/logout', method: 'POST', body: {});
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
    theme: cloudFolioTheme(),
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
    return _Home(api: widget.api, user: user, signOut: _signOut, ads: _ads);
  }
}

class _Home extends StatefulWidget {
  const _Home({
    required this.api,
    required this.user,
    required this.signOut,
    required this.ads,
  });
  final Api api;
  final Json user;
  final Future<void> Function() signOut;
  final AdMobSession? ads;

  @override
  State<_Home> createState() => _HomeState();
}

class _HomeState extends State<_Home> {
  int _tab = 0;
  int? _workspaceId;
  late var _workspaces = widget.api.request('/workspaces').then(rows);

  void _selectTab(int index) => setState(() => _tab = index);

  static const _destinations = [
    (
      label: 'Overview',
      icon: Icons.space_dashboard_outlined,
      selected: Icons.space_dashboard,
    ),
    (label: 'Page', icon: Icons.language_outlined, selected: Icons.language),
    (
      label: 'Public View',
      icon: Icons.visibility_outlined,
      selected: Icons.visibility,
    ),
    (
      label: 'Settings',
      icon: Icons.settings_outlined,
      selected: Icons.settings,
    ),
  ];

  @override
  Widget build(BuildContext context) {
    final wide = MediaQuery.sizeOf(context).width >= 900;
    final reducedMotion = MediaQuery.disableAnimationsOf(context);
    final page = KeyedSubtree(key: ValueKey(_tab), child: _selectedPage());
    final content = reducedMotion
        ? page
        : AnimatedSwitcher(
            duration: const Duration(milliseconds: 220),
            switchInCurve: Curves.easeOutCubic,
            switchOutCurve: Curves.easeIn,
            layoutBuilder: (current, previous) => Stack(
              alignment: Alignment.topCenter,
              children: [
                for (final child in [...previous, ?current])
                  KeyedSubtree(
                    key: child.key,
                    child: ExcludeSemantics(
                      excluding: child != current,
                      child: IgnorePointer(
                        ignoring: child != current,
                        child: child,
                      ),
                    ),
                  ),
              ],
            ),
            transitionBuilder: (child, animation) => FadeTransition(
              opacity: animation,
              child: SlideTransition(
                position: Tween(
                  begin: const Offset(0, .018),
                  end: Offset.zero,
                ).animate(animation),
                child: child,
              ),
            ),
            child: page,
          );
    return Scaffold(
      appBar: AppBar(
        title: Image.asset(
          'assets/cloudfolio-wordmark.webp',
          width: 138,
          height: 46,
          semanticLabel: 'CloudFolio',
        ),
        actions: [
          if (_tab == 0)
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
      body: wide
          ? Row(
              children: [
                SafeArea(
                  top: false,
                  child: NavigationRail(
                    selectedIndex: _tab,
                    onDestinationSelected: _selectTab,
                    labelType: NavigationRailLabelType.all,
                    minWidth: 104,
                    destinations: [
                      for (final item in _destinations)
                        NavigationRailDestination(
                          icon: Icon(item.icon),
                          selectedIcon: Icon(item.selected),
                          label: Text(item.label),
                        ),
                    ],
                  ),
                ),
                const VerticalDivider(width: 1, color: edge),
                Expanded(child: content),
              ],
            )
          : content,
      bottomNavigationBar: wide
          ? null
          : NavigationBar(
              selectedIndex: _tab,
              onDestinationSelected: _selectTab,
              destinations: [
                for (final item in _destinations)
                  NavigationDestination(
                    icon: Icon(item.icon),
                    selectedIcon: Icon(item.selected),
                    label: item.label,
                  ),
              ],
            ),
    );
  }

  Widget _selectedPage() => switch (_tab) {
    1 => PublicPage(api: widget.api),
    2 => PublicViews(api: widget.api),
    3 => _settings(),
    _ => LoadView<List<Json>>(
      future: _workspaces,
      retry: () => setState(() {
        _workspaces = widget.api.request('/workspaces').then(rows);
      }),
      builder: (workspaces) {
        final selected =
            workspaces.where((row) => row['id'] == _workspaceId).firstOrNull ??
            workspaces.firstOrNull;
        return Overview(
          key: ValueKey(selected?['id']),
          api: widget.api,
          email: textValue(widget.user['email']),
          workspace: selected,
          openPage: () => _selectTab(1),
          openPublicView: () => _selectTab(2),
          ads: widget.ads,
        );
      },
    ),
  };

  Widget _settings() {
    final ads = widget.ads;
    Settings settings([VoidCallback? openAdPrivacy]) => Settings(
      api: widget.api,
      user: widget.user,
      signOut: widget.signOut,
      openAdPrivacy: openAdPrivacy,
    );
    if (ads == null) return settings();
    return ListenableBuilder(
      listenable: ads,
      builder: (context, _) => settings(
        ads.showPrivacyOptions ? () => ads.openPrivacyOptions(context) : null,
      ),
    );
  }
}

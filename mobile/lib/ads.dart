import 'dart:async';

import 'package:flutter/material.dart';
import 'package:google_mobile_ads/google_mobile_ads.dart';

import 'ui.dart';

String? configuredBannerAdUnit({
  required TargetPlatform platform,
  required bool release,
  required bool testAds,
  required String androidId,
  required String iosId,
}) {
  const testPublisher = 'ca-app-pub-3940256099942544';
  final (id, testId) = switch (platform) {
    TargetPlatform.android => (androidId, '$testPublisher/6300978111'),
    TargetPlatform.iOS => (iosId, '$testPublisher/2934735716'),
    _ => ('', ''),
  };
  if (!release) return testAds && testId.isNotEmpty ? testId : null;
  if (id.startsWith('$testPublisher/') ||
      !RegExp(r'^ca-app-pub-[0-9]{16}/[0-9]{10}$').hasMatch(id)) {
    return null;
  }
  return id;
}

class AdMobSession extends ChangeNotifier {
  AdMobSession(this.bannerId);

  final String bannerId;
  final _consent = ConsentInformation.instance;
  Future<void>? _refresh;
  Future<InitializationStatus>? _initialization;
  bool _disposed = false;
  bool _showingPrivacy = false;
  bool canShowBanner = false;
  bool showPrivacyOptions = false;

  Future<void> start() => _refresh ??= _requestConsent();

  Future<void> _requestConsent() async {
    try {
      final updated = Completer<bool>();
      _consent.requestConsentInfoUpdate(
        ConsentRequestParameters(),
        () => updated.complete(true),
        (error) {
          debugPrint('AdMob consent update failed: ${error.message}');
          updated.complete(false);
        },
      );
      if (await updated.future && !_disposed) {
        await ConsentForm.loadAndShowConsentFormIfRequired((error) {
          if (error != null) debugPrint('AdMob consent form: ${error.message}');
        });
      }
      await _applyConsent();
    } catch (error) {
      debugPrint('AdMob could not read consent: $error');
    }
  }

  Future<void> _applyConsent() async {
    if (_disposed) return;
    final privacyRequired =
        await _consent.getPrivacyOptionsRequirementStatus() ==
        PrivacyOptionsRequirementStatus.required;
    final allowed = await _consent.canRequestAds();
    if (_disposed) return;
    showPrivacyOptions = privacyRequired;
    canShowBanner = allowed;
    notifyListeners();
  }

  Future<void> initialize() async {
    await (_initialization ??= MobileAds.instance.initialize());
  }

  Future<void> openPrivacyOptions(BuildContext context) async {
    if (_showingPrivacy) return;
    _showingPrivacy = true;
    try {
      await ConsentForm.showPrivacyOptionsForm((error) {
        if (error != null && context.mounted) {
          notice(context, 'Ad privacy options could not be opened.');
        }
      });
      await _applyConsent();
    } catch (_) {
      if (context.mounted) {
        notice(context, 'Ad privacy options could not be opened.');
      }
    } finally {
      _showingPrivacy = false;
    }
  }

  @override
  void dispose() {
    _disposed = true;
    super.dispose();
  }
}

class OverviewAd extends StatefulWidget {
  const OverviewAd({super.key, required this.session});

  final AdMobSession session;

  @override
  State<OverviewAd> createState() => _OverviewAdState();
}

class _OverviewAdState extends State<OverviewAd> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) unawaited(widget.session.start());
    });
  }

  @override
  Widget build(BuildContext context) => ListenableBuilder(
    listenable: widget.session,
    builder: (context, _) {
      if (!widget.session.canShowBanner) return const SizedBox.shrink();
      return SafeArea(
        top: false,
        bottom: false,
        child: LayoutBuilder(
          builder: (context, constraints) =>
              constraints.maxWidth < AdSize.banner.width
              ? const SizedBox.shrink()
              : _Banner(session: widget.session),
        ),
      );
    },
  );
}

class _Banner extends StatefulWidget {
  const _Banner({required this.session});
  final AdMobSession session;

  @override
  State<_Banner> createState() => _BannerState();
}

class _BannerState extends State<_Banner> {
  BannerAd? _ad;
  bool _loaded = false;

  @override
  void initState() {
    super.initState();
    unawaited(_load());
  }

  Future<void> _load() async {
    try {
      await widget.session.initialize();
      if (!mounted || !widget.session.canShowBanner) return;
      final ad = _ad = BannerAd(
        adUnitId: widget.session.bannerId,
        size: AdSize.banner,
        request: const AdRequest(nonPersonalizedAds: true),
        listener: BannerAdListener(
          onAdLoaded: (ad) {
            if (mounted && identical(ad, _ad)) setState(() => _loaded = true);
          },
          onAdFailedToLoad: (ad, error) {
            debugPrint('AdMob banner ${error.code}: ${error.message}');
            if (mounted && identical(ad, _ad)) {
              setState(() => _loaded = false);
              _releaseAd();
            }
          },
        ),
      );
      await ad.load();
    } catch (error) {
      debugPrint('AdMob banner could not load: $error');
      _releaseAd();
    }
  }

  void _releaseAd() {
    final ad = _ad;
    _ad = null;
    if (ad != null) unawaited(ad.dispose());
  }

  @override
  void dispose() {
    _releaseAd();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final ad = _ad;
    if (!_loaded || ad == null) return const SizedBox.shrink();
    return DecoratedBox(
      decoration: const BoxDecoration(
        color: Colors.white,
        border: Border(top: BorderSide(color: edge)),
      ),
      child: Padding(
        padding: const EdgeInsets.only(top: 6, bottom: 8),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Text(
              'Advertisement',
              style: TextStyle(color: ink, fontSize: 11),
            ),
            const SizedBox(height: 4),
            SizedBox(
              width: ad.size.width.toDouble(),
              height: ad.size.height.toDouble(),
              child: AdWidget(ad: ad),
            ),
          ],
        ),
      ),
    );
  }
}

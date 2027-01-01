import 'package:flutter/material.dart';
import 'package:webview_flutter/webview_flutter.dart';

import 'api.dart';
import 'ui.dart';

bool isSitePage(Uri uri, Uri site) =>
    uri.hasAuthority &&
    uri.userInfo.isEmpty &&
    (uri.scheme == 'https' || uri.scheme == 'http') &&
    uri.origin == site.origin &&
    uri.pathSegments.firstOrNull?.toLowerCase() != 'admin';

Future<void> openPortfolioPreview(
  BuildContext context,
  Api api, {
  String title = 'Public page',
}) async {
  try {
    final response = await api.object('/page');
    final page = response['data'] as Json;
    if (!context.mounted) return;
    final preview = page['owner_preview_url'] as String?;
    if (preview == null) {
      notice(context, 'Publish your page to open it here.');
      return;
    }

    await openWebPage(context, api, Uri.tryParse(preview), title);
  } catch (error) {
    if (context.mounted) notice(context, error);
  }
}

Future<void> openWebPage(
  BuildContext context,
  Api api,
  Uri? uri,
  String title,
) async {
  if (uri == null || !isSitePage(uri, api.base)) {
    notice(context, 'This page is unavailable in the app.');
    return;
  }
  await Navigator.push<void>(
    context,
    MaterialPageRoute(
      builder: (_) => SitePreview(uri: uri, title: title),
    ),
  );
}

class SitePreview extends StatefulWidget {
  const SitePreview({super.key, required this.uri, this.title});

  final Uri uri;
  final String? title;

  @override
  State<SitePreview> createState() => _SitePreviewState();
}

class _SitePreviewState extends State<SitePreview> {
  late final WebViewController _controller;
  int _progress = 0;
  bool _canGoBack = false;
  bool _failed = false;

  @override
  void initState() {
    super.initState();
    _controller = WebViewController();
    _initialize();
  }

  Future<void> _initialize() async {
    try {
      await _controller.setJavaScriptMode(JavaScriptMode.unrestricted);
      await _controller.setNavigationDelegate(
        NavigationDelegate(
          onNavigationRequest: (request) {
            final uri = Uri.tryParse(request.url);
            if ((uri != null && isSitePage(uri, widget.uri)) ||
                (!request.isMainFrame &&
                    (request.url == 'about:blank' ||
                        request.url == 'about:srcdoc'))) {
              return NavigationDecision.navigate;
            }
            if (request.isMainFrame && mounted) {
              notice(context, 'This page is unavailable in the app.');
            }
            return NavigationDecision.prevent;
          },
          onPageStarted: (_) {
            if (mounted) {
              setState(() {
                _failed = false;
                _progress = 0;
              });
            }
          },
          onProgress: (progress) {
            if (mounted) setState(() => _progress = progress);
          },
          onPageFinished: (_) async {
            final canGoBack = await _controller.canGoBack();
            if (mounted) {
              setState(() {
                _canGoBack = canGoBack;
                _progress = 100;
              });
            }
          },
          onWebResourceError: (error) {
            if (mounted && error.isForMainFrame == true) {
              setState(() => _failed = true);
            }
          },
        ),
      );
      await _controller.loadRequest(widget.uri);
    } catch (_) {
      if (mounted) setState(() => _failed = true);
    }
  }

  Future<void> _retry() async {
    setState(() {
      _failed = false;
      _progress = 0;
    });
    try {
      await _controller.loadRequest(widget.uri);
    } catch (_) {
      if (mounted) setState(() => _failed = true);
    }
  }

  @override
  Widget build(BuildContext context) {
    final content = _content();
    final title = widget.title;
    if (title == null) return content;
    return Scaffold(
      appBar: AppBar(
        title: Text(title),
        actions: [
          if (_canGoBack)
            IconButton(
              tooltip: 'Previous webpage',
              icon: const Icon(Icons.arrow_back),
              onPressed: _controller.goBack,
            ),
        ],
      ),
      body: content,
    );
  }

  Widget _content() => Stack(
    children: [
      WebViewWidget(controller: _controller),
      if (_failed)
        Positioned.fill(
          child: ColoredBox(
            color: canvas,
            child: Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Text('Could not load this page.'),
                  TextButton(onPressed: _retry, child: const Text('Try again')),
                ],
              ),
            ),
          ),
        )
      else if (_progress < 100)
        LinearProgressIndicator(value: _progress / 100),
    ],
  );
}

/// Opens a hosted Stripe/PayPal checkout. Returns true when the provider
/// redirects back to the site with ?payment=success (or the PayPal
/// template return page), false on cancel/close. Note: Apple Pay /
/// Google Pay wallets may not appear inside a WebView; cards and PayPal
/// balance work.
Future<bool> openCheckout(BuildContext context, Uri uri) async {
  if (uri.scheme != 'https') {
    notice(context, 'This payment page is unavailable in the app.');
    return false;
  }
  final result = await Navigator.push<bool>(
    context,
    MaterialPageRoute(builder: (_) => _CheckoutPage(uri: uri)),
  );
  return result ?? false;
}

class _CheckoutPage extends StatefulWidget {
  const _CheckoutPage({required this.uri});
  final Uri uri;

  @override
  State<_CheckoutPage> createState() => _CheckoutPageState();
}

class _CheckoutPageState extends State<_CheckoutPage> {
  late final WebViewController _controller;
  int _progress = 0;

  @override
  void initState() {
    super.initState();
    _controller = WebViewController()
      ..setJavaScriptMode(JavaScriptMode.unrestricted)
      ..setNavigationDelegate(
        NavigationDelegate(
          onNavigationRequest: (request) {
            final uri = Uri.tryParse(request.url);
            final payment = uri?.queryParameters['payment'];
            if (payment == 'success' || payment == 'cancelled') {
              if (mounted) Navigator.pop(context, payment == 'success');
              return NavigationDecision.prevent;
            }
            if (uri != null &&
                uri.path.contains('/templates/payment/paypal/return')) {
              // Let the server capture the order, then close on the
              // templates page it redirects to (payment=saved flow).
              return NavigationDecision.navigate;
            }
            if (uri != null &&
                uri.path.endsWith('/dashboard/templates') &&
                request.isMainFrame) {
              if (mounted) Navigator.pop(context, true);
              return NavigationDecision.prevent;
            }
            return uri?.scheme == 'https' || request.url == 'about:blank'
                ? NavigationDecision.navigate
                : NavigationDecision.prevent;
          },
          onProgress: (progress) {
            if (mounted) setState(() => _progress = progress);
          },
        ),
      )
      ..loadRequest(widget.uri);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Checkout')),
    body: Stack(
      children: [
        WebViewWidget(controller: _controller),
        if (_progress < 100) LinearProgressIndicator(value: _progress / 100),
      ],
    ),
  );
}

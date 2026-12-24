import 'package:flutter/material.dart';
import 'package:webview_flutter/webview_flutter.dart';

import 'api.dart';
import 'ui.dart';

Future<void> openAdminLogin(BuildContext context, Api api) => openWebPage(
  context,
  api,
  api.base.resolve('/admin/login'),
  'Admin sign-in',
);

bool isSitePage(Uri uri, Uri site) =>
    uri.hasAuthority &&
    uri.userInfo.isEmpty &&
    (uri.scheme == 'https' || uri.scheme == 'http') &&
    uri.origin == site.origin;

Future<void> openWebPage(
  BuildContext context,
  Api api,
  Uri? uri,
  String title,
) async {
  if (uri == null || !isSitePage(uri, api.base)) {
    notice(context, 'This link is outside your CloudFolio site.');
    return;
  }
  await Navigator.push<void>(
    context,
    MaterialPageRoute(
      builder: (_) => _WebPage(uri: uri, title: title),
    ),
  );
}

class _WebPage extends StatefulWidget {
  const _WebPage({required this.uri, required this.title});

  final Uri uri;
  final String title;

  @override
  State<_WebPage> createState() => _WebPageState();
}

class _WebPageState extends State<_WebPage> {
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
              notice(context, 'This link is outside your CloudFolio site.');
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
      // The WebView uses the website's cookies for admin sign-in.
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
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(
      title: Text(widget.title),
      actions: [
        if (_canGoBack)
          IconButton(
            tooltip: 'Previous webpage',
            icon: const Icon(Icons.arrow_back),
            onPressed: _controller.goBack,
          ),
      ],
    ),
    body: Stack(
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
                    TextButton(
                      onPressed: _retry,
                      child: const Text('Try again'),
                    ),
                  ],
                ),
              ),
            ),
          )
        else if (_progress < 100)
          LinearProgressIndicator(value: _progress / 100),
      ],
    ),
  );
}

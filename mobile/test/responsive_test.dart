import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:socialboost_mobile/api.dart';
import 'package:socialboost_mobile/main.dart';
import 'package:socialboost_mobile/ui.dart';

const _origin = 'https://cloudfolio.example';
const _fixturePng =
    'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';
const _account = {
  'id': 42,
  'name': 'Independent CloudFolio Design Studio',
  'email': 'long-preview-account@cloudfolio.example',
};

http.Response _fixture(http.Request request) {
  final path = request.url.path;
  final data = switch (path) {
    '/api/v1/auth/status' => {'user': _account, 'verification_required': false},
    '/api/v1/auth/captcha' => {
      'captcha_id': 'layout-check',
      'image': 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0gAAAABJRU5ErkJggg==',
    },
    '/api/v1/workspaces' => [
      {'id': 42, 'name': 'Independent CloudFolio Design Studio'},
    ],
    '/api/v1/dashboard' => {
      'connected_accounts': 2,
      'total_posts': 12,
      'scheduled_posts': 0,
    },
    '/api/v1/workspaces/42/social-accounts' => {
      'data': [],
      'current_page': 1,
      'last_page': 1,
    },
    '/api/v1/page' => {
      'data': {
        'id': 42,
        'category': 'personal',
        'published': true,
        'display_name': _account['name'],
        'headline': 'Designer and researcher',
        'bio': 'Independent design studio',
        'location': 'Valencia',
        'address': 'Studio 42',
        'phone': '5551234',
        'public_language': 'en',
        'public_url': '$_origin/layoutpreview',
        'visiting_card_url': '$_origin/layoutpreview/visitingcard',
        'visiting_card_artwork': {'back': 'data:image/png;base64,$_fixturePng'},
        'wiki_url': '$_origin/layoutpreview/wiki',
        'wiki_title': 'layoutpreview Wiki',
        'wiki_published': true,
      },
    },
    '/api/v1/page/items' => {'data': [], 'current_page': 1, 'last_page': 1},
    '/api/v1/page/visiting-card/qr.png' => null,
    '/api/v1/page/wiki' => {'data': [], 'current_page': 1, 'last_page': 1},
    '/api/v1/page/views' => {
      'summary': {'days': 30, 'total': 4, 'identified': 1, 'anonymous': 3},
      'share_visits': false,
      'data': [],
      'has_more': false,
    },
    '/api/v1/preferences' => {
      'language': 'en',
      'currency': 'EUR',
      'default_language': 'en',
      'default_currency': 'EUR',
      'languages': {'en': 'English'},
      'currencies': {'EUR': '€'},
    },
    '/api/v1/plans' => [
      {
        'id': 1,
        'name': 'Professional portfolio and business publishing',
        'currency': 'EUR',
        'price_minor': 999,
        'billing_interval': 'month',
      },
    ],
    '/api/v1/subscription' => {'current': null, 'pending': null},
    '/api/v1/templates' => {'data': [], 'active_template_id': null},
    _ => throw StateError('Unexpected fixture request: $path'),
  };
  if (data == null) {
    return http.Response.bytes(
      base64Decode(_fixturePng),
      200,
      headers: {'content-type': 'image/png'},
    );
  }
  return http.Response(
    jsonEncode(data),
    200,
    headers: {'content-type': 'application/json'},
  );
}

void _configureViewport(WidgetTester tester, Size size) {
  tester.view.devicePixelRatio = 1;
  tester.view.physicalSize = size;
  tester.platformDispatcher.textScaleFactorTestValue = 1.3;
  addTearDown(tester.view.resetDevicePixelRatio);
  addTearDown(tester.view.resetPhysicalSize);
  addTearDown(tester.platformDispatcher.clearTextScaleFactorTestValue);
}

Future<void> _open(WidgetTester tester, String label) async {
  final target = find.text(label).first;
  await Scrollable.ensureVisible(tester.element(target), alignment: 0.5);
  await tester.pumpAndSettle();
  await tester.tap(target);
  await tester.pumpAndSettle();
  expect(tester.takeException(), isNull, reason: label);
}

void main() {
  testWidgets('screen headers respect reduced motion', (tester) async {
    Widget screen({required bool reduceMotion}) => MaterialApp(
      home: MediaQuery(
        data: MediaQueryData(disableAnimations: reduceMotion),
        child: const Scaffold(
          body: PageHeader(
            title: 'Public pages',
            icon: Icons.visibility_outlined,
          ),
        ),
      ),
    );

    await tester.pumpWidget(screen(reduceMotion: false));
    expect(find.byType(TweenAnimationBuilder<double>), findsOneWidget);
    await tester.pumpWidget(screen(reduceMotion: true));
    expect(find.byType(TweenAnimationBuilder<double>), findsNothing);
    expect(find.text('Public pages').hitTestable(), findsOneWidget);
  });

  testWidgets('Share PDF exports the full visiting card preview', (
    tester,
  ) async {
    _configureViewport(tester, const Size(320, 640));
    Json? savedArtwork;
    final api = Api(
      Uri.parse('$_origin/api/v1'),
      client: MockClient((r) async {
        if (r.method == 'PUT' && r.url.path == '/api/v1/page') {
          savedArtwork =
              (jsonDecode(r.body) as Json)['visiting_card_artwork'] as Json;
        }
        return _fixture(r);
      }),
    );
    FlutterSecureStorage.setMockInitialValues({
      'session:${api.base}': 'layout-preview',
    });
    const channel = MethodChannel('net.nfet.printing');
    final messenger = tester.binding.defaultBinaryMessenger;
    MethodCall? shared;
    messenger.setMockMethodCallHandler(channel, (call) async {
      shared = call;
      return 1;
    });
    addTearDown(() => messenger.setMockMethodCallHandler(channel, null));

    await tester.pumpWidget(CloudFolio(api: api));
    await tester.pumpAndSettle();
    await _open(tester, 'Page');
    await _open(tester, 'Visiting Card');
    await _open(tester, 'Share PDF');
    final photoSizes = tester
        .widgetList<Image>(find.byType(Image))
        .where((image) => image.fit == BoxFit.cover)
        .map((image) => tester.getSize(find.byWidget(image)).width);
    expect(photoSizes, [closeTo(58 * .68, .01), 180.0]);
    final button = tester.widget<FilledButton>(
      find.widgetWithText(FilledButton, 'Share PDF'),
    );
    await tester.runAsync(() async {
      button.onPressed!();
      for (var frame = 0; frame < 100 && shared == null; frame++) {
        await tester.pump();
        await Future<void>.delayed(const Duration(milliseconds: 20));
      }
      expect(
        shared,
        isNotNull,
        reason: tester
            .widgetList<Text>(find.byType(Text))
            .map((t) => t.data)
            .join(' | '),
      );
      final call = shared!;
      expect(call.method, 'sharePdf');
      expect(call.arguments['name'], 'visiting-card.pdf');
      final bytes = call.arguments['doc'] as Uint8List;
      expect(ascii.decode(bytes.take(5).toList()), '%PDF-');
    });
    await tester.pumpAndSettle();
    expect(find.text('Visiting Card'), findsOneWidget);
    await _open(tester, 'Edit card details');
    expect(find.text('User logo'), findsOneWidget);
    expect(find.text('Front logo'), findsOneWidget);
    expect(find.text('Back photo'), findsOneWidget);
    final resetBack = find.byTooltip('Reset back photo');
    await tester.ensureVisible(resetBack);
    await tester.tap(resetBack);
    await tester.pumpAndSettle();
    await _open(tester, 'Save');
    expect(savedArtwork, isEmpty);
  });

  testWidgets('registration fits a small phone with large text', (
    tester,
  ) async {
    _configureViewport(tester, const Size(320, 640));
    FlutterSecureStorage.setMockInitialValues({});
    final api = Api(
      Uri.parse('$_origin/api/v1'),
      client: MockClient((r) async => _fixture(r)),
    );
    await tester.pumpWidget(CloudFolio(api: api));
    await tester.pumpAndSettle();

    await _open(tester, 'Create an account');
    await tester.ensureVisible(find.byType(DropdownButtonFormField<int>));
    await tester.pumpAndSettle();
    expect(tester.takeException(), isNull);
  });

  for (final size in [
    const Size(320, 640),
    const Size(390, 844),
    const Size(768, 1024),
    const Size(1024, 768),
  ]) {
    testWidgets(
      'customer routes fit ${size.width.toInt()}×${size.height.toInt()} with large text',
      (tester) async {
        _configureViewport(tester, size);
        final api = Api(
          Uri.parse('$_origin/api/v1'),
          client: MockClient((r) async => _fixture(r)),
        );
        FlutterSecureStorage.setMockInitialValues({
          'session:${api.base}': 'layout-preview',
        });
        await tester.pumpWidget(CloudFolio(api: api));
        await tester.pumpAndSettle();
        expect(find.text('Workspace activity'), findsOneWidget);
        expect(find.text('12'), findsOneWidget);
        expect(tester.takeException(), isNull);

        await _open(tester, 'Social accounts');
        expect(find.text('No social profiles saved.'), findsOneWidget);
        await tester.pageBack();
        await tester.pumpAndSettle();
        await _open(tester, 'Manage public page');
        for (final screen in [
          'Edit page',
          'Visiting Card',
          'Profile views',
          'Manage projects',
        ]) {
          await _open(tester, screen);
          if (screen == 'Visiting Card') {
            for (final (action, submitLabel) in [
              (find.byTooltip('Save as PDF or print'), 'OK'),
              (find.byTooltip('Print or save as PDF'), 'OK'),
              (find.text('Share PDF'), 'Share PDF'),
            ]) {
              await tester.ensureVisible(action);
              await tester.pumpAndSettle();
              await tester.tap(action);
              await tester.pumpAndSettle();
              expect(find.text('FRONT'), findsOneWidget);
              expect(find.text('BACK'), findsOneWidget);
              expect(
                find.widgetWithText(FilledButton, submitLabel).hitTestable(),
                findsOneWidget,
              );
              expect(tester.takeException(), isNull);
              await tester.binding.handlePopRoute();
              await tester.pumpAndSettle();
            }
          }
          await tester.pageBack();
          await tester.pumpAndSettle();
        }
        await _open(tester, 'Overview');
        await _open(tester, 'Preview public pages');
        expect(find.text('Portfolio'), findsOneWidget);
        expect(find.text('Visiting Card'), findsOneWidget);
        expect(find.text('layoutpreview Wiki'), findsNothing);
        await _open(tester, 'Settings');
        for (final screen in [
          'Page templates',
          'Plans and subscription',
          'Language and currency',
        ]) {
          await _open(tester, screen);
          await tester.pageBack();
          await tester.pumpAndSettle();
        }
      },
    );
  }
}

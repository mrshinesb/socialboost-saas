import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:socialboost_mobile/api.dart';
import 'package:socialboost_mobile/main.dart';

const _origin = 'https://cloudfolio.example';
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
    '/api/v1/page' => {
      'data': {
        'category': 'personal',
        'published': true,
        'display_name': _account['name'],
        'headline': 'Designer and researcher',
        'public_language': 'en',
        'public_url': '$_origin/layoutpreview',
        'visiting_card_url': '$_origin/layoutpreview/visitingcard',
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
      base64Decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0gAAAABJRU5ErkJggg==',
      ),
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
        expect(tester.takeException(), isNull);

        await _open(tester, 'Page');
        for (final screen in [
          'Edit page',
          'Visiting Card',
          'layoutpreview Wiki',
          'Profile views',
          'Manage projects',
        ]) {
          await _open(tester, screen);
          await tester.pageBack();
          await tester.pumpAndSettle();
        }
        await _open(tester, 'Public View');
        expect(find.text('Portfolio'), findsOneWidget);
        expect(find.text('Visiting Card'), findsOneWidget);
        expect(find.text('layoutpreview Wiki'), findsOneWidget);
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

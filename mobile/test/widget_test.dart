import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:socialboost_mobile/api.dart';
import 'package:socialboost_mobile/main.dart';
import 'package:socialboost_mobile/profile_views.dart';
import 'package:socialboost_mobile/web_page.dart';

http.Response jsonResponse(Object body, [int status = 200]) => http.Response(
  jsonEncode(body),
  status,
  headers: {'content-type': 'application/json'},
);

void main() {
  testWidgets('shows named viewers and saves visit privacy', (tester) async {
    var share = false;
    final api = Api(
      Uri.parse('https://socialboost.example/api/v1'),
      client: MockClient((request) async {
        if (request.method == 'PUT') {
          expect(request.url.path, '/api/v1/page/views/privacy');
          share = jsonDecode(request.body)['share_visits'] as bool;
          return jsonResponse({'share_visits': share});
        }
        expect(request.url.path, '/api/v1/page/views');
        return jsonResponse({
          'summary': {'days': 30, 'total': 4, 'identified': 1, 'anonymous': 3},
          'share_visits': share,
          'data': [
            {
              'name': 'Alex Studio',
              'username': 'alex',
              'viewed_at': '2026-12-24T11:00:00.000000Z',
            },
          ],
          'has_more': false,
        });
      }),
    );
    addTearDown(api.close);
    await tester.pumpWidget(MaterialApp(home: ProfileViews(api: api)));
    await tester.pumpAndSettle();
    expect(find.text('Anonymous views'), findsOneWidget);
    expect(find.text('Alex Studio'), findsOneWidget);
    await tester.tap(find.byType(SwitchListTile));
    await tester.pumpAndSettle();
    expect(
      tester.widget<SwitchListTile>(find.byType(SwitchListTile)).value,
      isTrue,
    );
  });

  test('in-app pages stay on the configured CloudFolio origin', () {
    final site = Uri.parse('https://socialboost.example/api/v1');
    expect(isSitePage(site.resolve('/admin/login'), site), isTrue);
    expect(isSitePage(site.resolve('/alex'), site), isTrue);
    expect(isSitePage(Uri.parse('https://example.org/alex'), site), isFalse);
    expect(
      isSitePage(Uri.parse('http://socialboost.example/alex'), site),
      isFalse,
    );
    expect(
      isSitePage(Uri.parse('https://socialboost.example:8443/alex'), site),
      isFalse,
    );
    expect(
      isSitePage(Uri.parse('https://user@socialboost.example/alex'), site),
      isFalse,
    );
  });

  testWidgets('signs in, verifies email and creates a draft in the workspace', (
    tester,
  ) async {
    FlutterSecureStorage.setMockInitialValues({});
    var verified = false;
    final drafts = <Json>[];
    final user = {'id': 1, 'name': 'Alex', 'email': 'alex@example.test'};
    final client = MockClient((request) async {
      final path = request.url.path;
      if (path == '/api/v1/auth/login') {
        expect(jsonDecode(request.body)['email'], 'alex');
        return jsonResponse({
          'user': user,
          'verification_required': true,
          'token': 'sandbox-token',
        });
      }
      expect(request.headers['authorization'], 'Bearer sandbox-token');
      switch (path) {
        case '/api/v1/auth/verify':
          expect(jsonDecode(request.body)['code'], '065432');
          verified = true;
          return jsonResponse({'message': 'Verified'});
        case '/api/v1/auth/status':
          return jsonResponse({
            'user': user,
            'verification_required': !verified,
          });
        case '/api/v1/workspaces':
          return jsonResponse([
            {
              'id': 7,
              'name': 'Alex Studio',
              'pivot': {'role': 'owner'},
            },
          ]);
        case '/api/v1/dashboard':
          expect(request.url.queryParameters['workspace_id'], '7');
          return jsonResponse({
            'total_posts': 2,
            'connected_accounts': 0,
            'scheduled_posts': 0,
          });
        case '/api/v1/workspaces/7/drafts':
          if (request.method == 'POST') {
            final payload = jsonDecode(request.body) as Json;
            expect(payload['caption'], 'Post idea');
            drafts.add({'id': 42, ...payload});
            return jsonResponse({'data': drafts.single}, 201);
          }
          return jsonResponse({
            'data': drafts,
            'current_page': 1,
            'last_page': 1,
          });
        default:
          return jsonResponse({'message': 'Unknown endpoint'}, 404);
      }
    });
    final api = Api(
      Uri.parse('https://socialboost.example/api/v1'),
      client: client,
    );
    await tester.pumpWidget(CloudFolio(api: api));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextFormField).at(0), 'alex');
    await tester.enterText(find.byType(TextFormField).at(1), 'password');
    await tester.tap(find.widgetWithText(FilledButton, 'Sign in'));
    await tester.pumpAndSettle();
    expect(find.text('Check your email'), findsOneWidget);
    await tester.enterText(find.byType(TextField), '065432');
    await tester.tap(find.text('Verify email'));
    await tester.pumpAndSettle();
    expect(find.text('Alex Studio'), findsOneWidget);
    expect(find.text('Total posts'), findsOneWidget);
    expect(find.text('2'), findsOneWidget);
    expect(
      await const FlutterSecureStorage().read(key: 'session:${api.base}'),
      'sandbox-token',
    );
    await tester.tap(find.text('Drafts'));
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(FilledButton, 'New draft'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextFormField).at(0), 'Launch');
    await tester.enterText(find.byType(TextFormField).at(1), 'Post idea');
    await tester.tap(find.widgetWithText(FilledButton, 'Save'));
    await tester.pumpAndSettle();
    expect(find.text('Launch'), findsOneWidget);
  });

  test(
    'requests retain validation errors and never follow redirects',
    () async {
      final api = Api(
        Uri.parse('https://socialboost.example/api/v1/'),
        client: MockClient((request) async {
          expect(request.url.path, '/api/v1/page');
          expect(request.followRedirects, false);
          expect(request.headers['authorization'], 'Bearer test-token');
          return jsonResponse({
            'message': 'Invalid input',
            'errors': {
              'display_name': ['Enter a display name.'],
            },
          }, 422);
        }),
      )..token = 'test-token';
      addTearDown(api.close);
      await expectLater(
        api.request('/page', method: 'PUT', body: {}),
        throwsA(
          isA<ApiFailure>()
              .having((error) => error.status, 'status', 422)
              .having(
                (error) => error.message,
                'message',
                'Enter a display name.',
              )
              .having(
                (error) => error.fields,
                'fields',
                contains('display_name'),
              ),
        ),
      );
    },
  );
}

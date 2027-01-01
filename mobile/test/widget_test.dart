import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:socialboost_mobile/api.dart';
import 'package:socialboost_mobile/main.dart';
import 'package:socialboost_mobile/personal_pages.dart';
import 'package:socialboost_mobile/profile_views.dart';
import 'package:socialboost_mobile/public_page.dart';
import 'package:socialboost_mobile/public_views.dart';
import 'package:socialboost_mobile/web_page.dart';

http.Response jsonResponse(Object body, [int status = 200]) => http.Response(
  jsonEncode(body),
  status,
  headers: {'content-type': 'application/json'},
);

void main() {
  testWidgets('Edit portfolio shows template choices and inline edit controls', (tester) async {
    var active = 1;
    final api = Api(
      Uri.parse('https://cloudfolio.example/api/v1'),
      client: MockClient((request) async {
        switch (request.url.path) {
          case '/api/v1/page':
            return jsonResponse({
              'data': {
                'category': 'personal',
                'display_name': 'Alex Studio',
                'headline': 'Designer',
                'published': false,
                'template_id': active,
              },
            });
          case '/api/v1/preferences':
            return jsonResponse({'languages': {}, 'currencies': {}});
          case '/api/v1/templates':
            return jsonResponse({
              'active_template_id': active,
              'data': [
                {'id': 1, 'name': 'Classic', 'can_apply': true, 'price_minor': 0},
                {'id': 2, 'name': 'Editorial', 'can_apply': true, 'price_minor': 0},
                {'id': 3, 'name': 'Locked template', 'can_apply': false, 'price_minor': 1000},
              ],
            });
          case '/api/v1/templates/2':
            expect(request.method, 'POST');
            expect(jsonDecode(request.body), {'action': 'apply', 'price_minor': 0});
            active = 2;
            return jsonResponse({'data': {'template_id': active}});
          case '/api/v1/page/items':
            return jsonResponse({
              'data': [{'id': 7, 'title': 'First project'}],
              'current_page': 1,
              'last_page': 1,
            });
          default:
            return jsonResponse({'message': 'Not found'}, 404);
        }
      }),
    );
    addTearDown(api.close);
    await tester.pumpWidget(MaterialApp(home: Scaffold(body: PublicViews(api: api))));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Edit portfolio'));
    await tester.pumpAndSettle();
    expect(find.text('Edit portfolio page'), findsOneWidget);
    expect(find.text('Alex Studio'), findsOneWidget);
    await tester.tap(find.byType(DropdownButton<Object>));
    await tester.pumpAndSettle();
    expect(find.text('Locked template'), findsNothing);
    await tester.tap(find.text('Editorial').last);
    await tester.pumpAndSettle();
    expect(active, 2);
    expect(find.text('Editorial'), findsOneWidget);
    await tester.tap(find.text('Edit portfolio details'));
    await tester.pumpAndSettle();
    expect(find.widgetWithText(AppBar, 'Edit portfolio details'), findsOneWidget);
    await tester.pageBack();
    await tester.pumpAndSettle();
    final editProject = find.byTooltip('Edit project');
    await Scrollable.ensureVisible(tester.element(editProject), alignment: .5);
    await tester.pumpAndSettle();
    await tester.tap(editProject);
    await tester.pumpAndSettle();
    expect(find.widgetWithText(AppBar, 'Edit project'), findsOneWidget);
  });

  testWidgets(
    'Public View opens published links and the printable card preview',
    (tester) async {
      const origin = 'https://cloudfolio.example';
      const page = '$origin/alex';
      final opened = <String>[];
      var requests = 0;
      final api = Api(
        Uri.parse('$origin/api/v1'),
        client: MockClient((request) async {
          if (request.url.path == '/api/v1/page/visiting-card/qr.png') {
            return http.Response.bytes(
              base64Decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
              ),
              200,
            );
          }
          expect(request.url.path, '/api/v1/page');
          requests++;
          return jsonResponse({
            'data': {
              'category': 'personal',
              'published': true,
              'public_url': page,
              'owner_preview_url': '$origin/p/123/preview',
              'visiting_card_url': '$page/visitingcard',
              'visiting_card_artwork': <String, String>{},
              'wiki_published': true,
              'wiki_url': '$page/wiki',
            },
          });
        }),
      );
      addTearDown(api.close);
      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(
            body: PublicViews(
              api: api,
              openPage: (_, _, url, _) async => opened.add(url.toString()),
            ),
          ),
        ),
      );
      await tester.pumpAndSettle();
      for (final label in ['View portfolio', 'View visiting card']) {
        final button = find.widgetWithText(FilledButton, label);
        await tester.ensureVisible(button);
        await tester.tap(button);
        await tester.pumpAndSettle();
        if (label == 'View visiting card') {
          expect(find.text('FRONT'), findsOneWidget);
          expect(find.text('BACK'), findsOneWidget);
          expect(find.widgetWithText(AppBar, 'Visiting Card'), findsOneWidget);
          await tester.tap(find.widgetWithText(TextButton, 'OK'));
          await tester.pumpAndSettle();
          expect(button, findsOneWidget);
          await tester.tap(button);
          await tester.pumpAndSettle();
          await tester.tap(find.byIcon(Icons.arrow_back_ios_new));
          await tester.pumpAndSettle();
          expect(button, findsOneWidget);
        }
      }
      expect(find.text('View wiki'), findsNothing);
      expect(opened, [page]);
      expect(requests, 1);
    },
  );

  test(
    'tab snapshots share requests and refresh after an edit or sign-in',
    () async {
      var reads = 0;
      final api = Api(
        Uri.parse('https://cloudfolio.example/api/v1'),
        client: MockClient((request) async {
          if (request.method == 'GET') {
            return jsonResponse({'version': ++reads});
          }
          return jsonResponse({'saved': true});
        }),
      )..token = 'first-account';
      addTearDown(api.close);

      final results = await Future.wait([
        api.snapshot('/page'),
        api.snapshot('/page'),
      ]);
      expect(reads, 1);
      results.first['version'] = 99;
      expect(results.last['version'], 1);
      expect((await api.snapshot('/page'))['version'], 1);

      await api.request('/page', method: 'PUT', body: {});
      expect((await api.snapshot('/page'))['version'], 2);
      expect((await api.snapshot('/page', refresh: true))['version'], 3);
      api.token = 'second-account';
      expect((await api.snapshot('/page'))['version'], 4);
    },
  );

  testWidgets(
    'personal navigation hides Wiki without changing its existing editor',
    (tester) async {
      final entries = <Json>[];
      var selectedCard = 'studio';
      final api = Api(
        Uri.parse('https://cloudfolio.example/api/v1'),
        client: MockClient((request) async {
          switch (request.url.path) {
            case '/api/v1/page/personal-templates':
              return jsonResponse({
                'data': {
                  'visiting-card': {
                    'selected': selectedCard,
                    'options': {
                      'studio': {
                        'name': 'Studio',
                        'description': 'Soft gradients',
                      },
                      'midnight': {
                        'name': 'Midnight',
                        'description': 'Dark card',
                      },
                    },
                  },
                },
              });
            case '/api/v1/page/personal-templates/visiting-card':
              expect(request.method, 'PUT');
              selectedCard = jsonDecode(request.body)['template'] as String;
              return jsonResponse({'template': selectedCard});
            case '/api/v1/page':
              return jsonResponse({
                'data': {
                  'category': 'personal',
                  'display_name': 'Alex Studio',
                  'published': false,
                  'wiki_url': 'https://cloudfolio.example/alex/wiki',
                  'wiki_title': 'alex Wiki',
                },
              });
            case '/api/v1/preferences':
              return jsonResponse({'languages': {}, 'currencies': {}});
            case '/api/v1/page/wiki/visibility':
              expect(request.method, 'PUT');
              expect(jsonDecode(request.body)['published'], true);
              return jsonResponse({
                'wiki_published': true,
                'wiki_url': 'https://cloudfolio.example/alex/wiki',
              });
            case '/api/v1/page/wiki':
              if (request.method == 'POST') {
                final entry = jsonDecode(request.body) as Json;
                expect(entry['content'], 'Private reference');
                entries.add({
                  'id': 42,
                  'title': entry['title'],
                  'excerpt': entry['content'],
                });
                return jsonResponse({'data': entries.single}, 201);
              }
              return jsonResponse({
                'data': entries,
                'current_page': 1,
                'last_page': 1,
              });
            default:
              return jsonResponse({'message': 'Unknown endpoint'}, 404);
          }
        }),
      );
      addTearDown(api.close);
      await tester.pumpWidget(
        MaterialApp(
          home: Scaffold(body: PublicPage(api: api)),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Portfolio'), findsOneWidget);
      expect(find.text('Upload profile video'), findsNothing);
      expect(
        tester.getTopLeft(find.text('Portfolio')).dy,
        lessThan(tester.getTopLeft(find.text('Visiting Card')).dy),
      );
      await tester.tap(find.widgetWithText(ListTile, 'Portfolio'));
      await tester.pumpAndSettle();
      expect(find.text('Publish your page to open it here.'), findsOneWidget);
      await tester.pump(const Duration(seconds: 5));
      await tester.pumpAndSettle();
      expect(find.text('alex Wiki'), findsNothing);
      await tester.tap(find.text('Visiting Card'));
      await tester.pumpAndSettle();
      expect(
        find.text('Publish your portfolio to share your visiting card.'),
        findsOneWidget,
      );
      final changeTemplate = find.text('Change template');
      await Scrollable.ensureVisible(tester.element(changeTemplate), alignment: .5);
      await tester.pumpAndSettle();
      await tester.tap(changeTemplate);
      await tester.pumpAndSettle();
      await tester.tap(find.text('Midnight'));
      await tester.pumpAndSettle();
      expect(selectedCard, 'midnight');
      await tester.pageBack();
      await tester.pumpAndSettle();

      await tester.pumpWidget(
        MaterialApp(
          home: MyWiki(
            api: api,
            page: {
              'wiki_title': 'alex Wiki',
              'wiki_url': 'https://cloudfolio.example/alex/wiki',
            },
          ),
        ),
      );
      await tester.pumpAndSettle();
      await tester.tap(find.text('New entry'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextFormField).at(0), 'Notes');
      await tester.enterText(
        find.byType(TextFormField).at(1),
        'Private reference',
      );
      await tester.ensureVisible(find.text('Save'));
      await tester.tap(find.text('Save'));
      await tester.pumpAndSettle();
      expect(find.text('Private entries'), findsOneWidget);
      expect(find.text('Notes'), findsOneWidget);
      await tester.ensureVisible(find.text('Publish wiki'));
      await tester.tap(find.text('Publish wiki'));
      await tester.pumpAndSettle();
      expect(find.text('Published wiki'), findsOneWidget);
      expect(find.text('Copy wiki link'), findsOneWidget);
    },
  );

  testWidgets('café users can manage a visiting card from Page and Public View', (tester) async {
    final api = Api(
      Uri.parse('https://cloudfolio.example/api/v1'),
      client: MockClient((request) async {
        if (request.url.path == '/api/v1/page') {
          return jsonResponse({
            'data': {
              'category': 'cafe',
              'display_name': 'Coffee shop',
              'published': false,
            },
          });
        }
        return jsonResponse({'languages': {}, 'currencies': {}});
      }),
    );
    addTearDown(api.close);
    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(body: PublicPage(api: api)),
      ),
    );
    await tester.pumpAndSettle();
    expect(find.text('Café menu'), findsOneWidget);
    expect(find.text('Portfolio'), findsNothing);
    expect(find.text('alex Wiki'), findsNothing);

    final card = find.text('Visiting Card');
    await Scrollable.ensureVisible(tester.element(card), alignment: .5);
    await tester.pumpAndSettle();
    await tester.tap(card);
    await tester.pumpAndSettle();
    expect(find.text('Publish your café menu to share your visiting card.'), findsOneWidget);
    await tester.pageBack();
    await tester.pumpAndSettle();

    await tester.pumpWidget(MaterialApp(home: Scaffold(body: PublicViews(api: api))));
    await tester.pumpAndSettle();
    expect(find.text('Edit café menu'), findsOneWidget);
    final editCard = find.text('Edit visiting card');
    await Scrollable.ensureVisible(tester.element(editCard), alignment: .5);
    await tester.pumpAndSettle();
    await tester.tap(editCard);
    await tester.pumpAndSettle();
    expect(find.widgetWithText(AppBar, 'Visiting Card'), findsOneWidget);
  });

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

  test('in-app pages stay on the customer side of the configured CloudFolio origin', () {
    final site = Uri.parse('https://socialboost.example/api/v1');
    expect(isSitePage(site.resolve('/admin/login'), site), isFalse);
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

  testWidgets('signs in, verifies email and opens all public page types', (
    tester,
  ) async {
    FlutterSecureStorage.setMockInitialValues({});
    var verified = false;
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
        case '/api/v1/page':
          return jsonResponse({
            'data': {
              'category': 'personal',
              'published': true,
              'public_url': 'https://socialboost.example/alex',
              'visiting_card_url':
                  'https://socialboost.example/alex/visitingcard',
              'wiki_url': 'https://socialboost.example/alex/wiki',
              'wiki_title': 'alex Wiki',
              'wiki_published': true,
            },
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
    expect(find.text('Admin sign-in'), findsNothing);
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
    expect(find.text('Drafts'), findsNothing);
    await tester.tap(find.text('Public View'));
    await tester.pumpAndSettle();
    expect(find.text('Portfolio'), findsOneWidget);
    expect(find.text('Visiting Card'), findsOneWidget);
    expect(find.text('alex Wiki'), findsNothing);
    expect(find.text('Edit wiki'), findsNothing);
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

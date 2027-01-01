import 'dart:async';
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:socialboost_mobile/ads.dart';
import 'package:socialboost_mobile/api.dart';
import 'package:socialboost_mobile/workspace.dart';

class _RecordingAdSession extends AdMobSession {
  _RecordingAdSession() : super('test-banner');

  int starts = 0;

  @override
  Future<void> start() async => starts++;
}

void main() {
  const liveAndroid = 'ca-app-pub-1234567890123456/1234567890';
  const androidTest = 'ca-app-pub-3940256099942544/6300978111';
  const iosTest = 'ca-app-pub-3940256099942544/2934735716';

  String? banner({
    TargetPlatform platform = TargetPlatform.android,
    bool release = false,
    bool testAds = false,
    String androidId = '',
    String iosId = '',
  }) => configuredBannerAdUnit(
    platform: platform,
    release: release,
    testAds: testAds,
    androidId: androidId,
    iosId: iosId,
  );

  test('development only requests sample ads when explicitly enabled', () {
    expect(banner(androidId: liveAndroid), isNull);
    expect(banner(testAds: true, androidId: liveAndroid), androidTest);
    expect(banner(testAds: true, platform: TargetPlatform.iOS), iosTest);
    expect(banner(testAds: true, platform: TargetPlatform.macOS), isNull);
  });

  test('release requires a real banner unit for the current platform', () {
    expect(banner(release: true, testAds: true), isNull);
    expect(banner(release: true, androidId: androidTest), isNull);
    expect(
      banner(
        release: true,
        androidId: 'ca-app-pub-1234567890123456~1234567890',
      ),
      isNull,
    );
    expect(banner(release: true, androidId: liveAndroid), liveAndroid);
    expect(
      banner(
        release: true,
        androidId: liveAndroid,
        platform: TargetPlatform.iOS,
      ),
      isNull,
    );
  });

  testWidgets('Overview only starts ads after fresh eligibility is confirmed', (
    tester,
  ) async {
    var response = Completer<http.Response>();
    final api = Api(
      Uri.parse('https://cloudfolio.example/api/v1'),
      client: MockClient((_) => response.future),
    );
    final ads = _RecordingAdSession();
    addTearDown(api.close);
    addTearDown(ads.dispose);

    void respond(Map<String, Object?> data) => response.complete(
      http.Response(
        jsonEncode(data),
        200,
        headers: {'content-type': 'application/json'},
      ),
    );

    await tester.pumpWidget(
      MaterialApp(
        home: Scaffold(
          body: Overview(
            api: api,
            email: 'studio@example.com',
            workspace: const {'id': 42, 'name': 'Studio'},
            openPage: () {},
            openPublicView: () {},
            ads: ads,
          ),
        ),
      ),
    );
    expect(ads.starts, 0);
    respond({'ads_eligible': false});
    await tester.pumpAndSettle();
    expect(ads.starts, 0);
    expect(find.byType(OverviewAd), findsNothing);

    RefreshIndicatorState indicator() =>
        tester.state(find.byType(RefreshIndicator));
    response = Completer<http.Response>();
    final freeRefresh = indicator().show();
    await tester.pump(const Duration(milliseconds: 200));
    respond({'ads_eligible': true});
    await tester.pumpAndSettle();
    await freeRefresh;
    expect(ads.starts, 1);
    expect(find.byType(OverviewAd), findsOneWidget);

    response = Completer<http.Response>();
    final paidRefresh = indicator().show();
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 200));
    await tester.pump();
    expect(find.byType(OverviewAd), findsNothing);
    respond({});
    await tester.pumpAndSettle();
    await paidRefresh;
    expect(ads.starts, 1);
    expect(find.byType(OverviewAd), findsNothing);
  });
}

# CloudFolio Mobile

The Flutter app lives in `mobile/` and uses the Laravel `/api/v1` endpoints. It supports Android and iOS.

The Android application ID and iOS bundle ID are both `com.cloudfolio.sbglobal.uk`.

## Run locally

Start Laravel from the repository root.

```sh
npm run serve
```

In a second terminal, start an Android emulator or iOS Simulator and run Flutter.

```sh
cd mobile
flutter pub get
flutter devices
flutter run
```

The development build defaults to `http://10.0.2.2:8000/api/v1` on the Android emulator and `http://localhost:8000/api/v1` on iOS Simulator. For a physical device or a different backend, set the API URL explicitly.

```sh
flutter run --dart-define=SOCIALBOOST_API_URL=https://your-cloudfolio-host/api/v1
```

Release builds require an HTTPS API URL. Use your own app signing configuration for distribution.

## App workflows

- Create an account with a CAPTCHA, verify email, sign in, and request password or username recovery. Password reset links open the web reset form.
- View workspace activity and connected account metadata. Switch workspaces and create, edit, or delete drafts when your role permits.
- Edit and publish a portfolio or café menu. Manage items, add photos or profile video, and display or copy the public QR link.
- See 30 days of profile views and manage visit sharing under **Page → Profile views**.
- Apply templates, request paid designs, edit Paper text and typography, compare plans, and request subscription changes.

Use **Open page** to view your published page inside the app. **Admin sign-in** opens the site's admin console in the app and uses your web admin credentials. Rendered template previews, the complete Paper design editor, and Google/Facebook sign-in are available in the web interface.

## Checks

```sh
flutter analyze
flutter test
```

See the [Flutter API guide](../README.md#flutter-api) for endpoint details.

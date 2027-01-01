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

Release builds use `https://social.quantixerp.com/api/v1` by default. To test against a different server, set `SOCIALBOOST_API_URL` to that server's HTTPS API URL.

## App workflows

- Create an account with a CAPTCHA, verify email, sign in, and request password or username recovery. Password reset links open the web reset form.
- View workspace activity and connected account metadata. Switch between active workspaces from Overview.
- Edit and publish a portfolio or café menu. Manage items, add photos, and display or copy the public QR link.
- Personal accounts see **Visiting Card** and **Username Wiki** below Portfolio in the **Page** tab. **Change template** saves the design in the app and on the web. The visiting card can be shared at `/{username}/visitingcard` once the portfolio is published.
- **Public View** provides preview, copy, and edit actions for each available page. The wiki starts private. **Publish wiki** makes all current and future entries visible at `/{username}/wiki`. The owner can edit entries from that view and make the wiki private again.
- See 30 days of profile views and manage visit sharing under **Page → Profile views**.
- Apply templates, request paid designs, edit Paper text and typography, compare plans, and request subscription changes.

Use **Open page** to view your published page inside the app. The admin console, rendered template previews, the complete Paper design editor, and Google/Facebook sign-in are available in the web interface.

## Checks

```sh
flutter analyze
flutter test
```

The Flutter layout tests cover registration and the main customer screens at small-phone, large-phone, and tablet sizes with enlarged text.

## Store releases

Deploy Laravel on your production HTTPS origin, run the database migrations, and configure outbound mail and the Laravel scheduler. Test registration, recovery, publishing, public links, and account deletion with a disposable verified account. Provide a separate verified demo account with representative content for store review.

The public privacy policy is at `/privacy-policy`, account deletion starts at `/delete-account`, and the support form is at `/support/contact`. Set `CLOUDFOLIO_SUPPORT_EMAIL` to a monitored mailbox for support and privacy requests. Set a public support email in the store listing after you provision and verify the mailbox. Review the policy against the deployed hosting, mail, retention, and support practices before submitting it.

### Google Play

Use the Google Play upload key registered for `com.cloudfolio.sbglobal.uk`. Create the ignored local file `mobile/android/key.properties` with these entries, and keep the keystore and passwords outside version control.

```properties
storeFile=/path/to/upload-keystore.jks
storePassword=YOUR_STORE_PASSWORD
keyAlias=YOUR_UPLOAD_KEY_ALIAS
keyPassword=YOUR_KEY_PASSWORD
```

From `mobile/`, build the signed AAB. Increment the build number for any version already submitted.

```sh
flutter build appbundle --release
```

The bundle is written to `build/app/outputs/bundle/release/app-release.aab`. A build without `key.properties` produces an unsigned bundle for inspection. Confirm the signature before uploading. The current Android build targets API 36 and uses 16 KB-aligned native libraries. [Target API requirements](https://developer.android.com/google/play/requirements/target-sdk) · [16 KB page size support](https://developer.android.com/guide/practices/page-sizes)

### App Store

Use Xcode 26 or later with the iOS 26 SDK or newer. Open `ios/Runner.xcworkspace`, assign the Apple Developer team under **Signing & Capabilities**, and confirm that the App Store Connect record uses `com.cloudfolio.sbglobal.uk`. Test on iPhone and iPad before building.

```sh
flutter build ipa --release
```

Validate the signed archive in Xcode Organizer before upload. [Apple SDK requirements](https://developer.apple.com/support/upcoming-requirements/requirement-20260428a/)

### Remaining submission requirements

- Verify the deployed privacy policy and account-deletion flow, including review of deletion requests for accounts with shared workspaces or billing records. Add the public URLs to both store listings and complete the Data safety and App Privacy disclosures. [Google Play account deletion](https://support.google.com/googleplay/android-developer/answer/13327111) · [Apple account deletion](https://developer.apple.com/help/app-review/guideline-reference/5-1-1-account-deletion)
- Review reporting and moderation for public pages, wikis, and uploads. Decide how paid plans and templates will be offered in store builds before making digital purchases available. [Google Play developer policies](https://support.google.com/googleplay/android-developer/answer/18977446) · [Apple App Review Guidelines](https://developer.apple.com/app-store/review/guidelines/)

See the [Flutter API guide](../README.md#flutter-api) for endpoint details.

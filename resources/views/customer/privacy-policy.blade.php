@extends('customer.layout')
@section('title', 'Privacy policy')
@section('content')
<main class="wrap">
    <article class="card">
        <h1>CloudFolio privacy policy</h1>
        <p>This policy covers CloudFolio’s Android and iOS app and website. For privacy questions or requests, use the <a href="{{ route('customer.support') }}">CloudFolio support form</a>.</p>

        <h2>Information we handle</h2>
        <ul>
            <li><strong>Accounts.</strong> We use your name, email address, username, securely hashed password, verification information, and language and currency preferences to provide and protect your account. If you use an available Google or Facebook sign-in option, we use the provider’s account identifier and the profile details needed for sign-in.</li>
            <li><strong>Content.</strong> We store the portfolios, menus, visiting card details, wiki entries, drafts, settings, and files you add. These can include contact details, links, photos, and videos. The app reads media you select for upload. CloudFolio publishes content you choose to make public, including through shared links and QR codes. Public content may be copied or indexed by others.</li>
            <li><strong>Workspace activity.</strong> We use workspace membership, connected account information, drafts, analytics, and profile visits to provide activity reports. You can control whether your name and username appear to page owners when you visit their pages.</li>
            <li><strong>Plans and support.</strong> We use subscription requests, promo codes, payment references where applicable, and messages you send us to manage plans and respond to requests.</li>
            <li><strong>Security and delivery.</strong> We use session cookies, app sign-in tokens, and technical information such as IP addresses and server logs to operate the service, reduce abuse, and investigate issues. The mobile app uses platform secure storage for its sign-in token.</li>
        </ul>

        <h2>Who can access your information</h2>
        <p>CloudFolio staff with a service or support need may access the relevant records. Hosting and email providers process information needed to run the service and deliver messages. Providers you choose to connect, including social sign-in providers where available, receive information required for that connection. People who visit your public pages can see what you publish. Your workspace role determines which shared records you and other members can access.</p>

        <h2>Retention and deletion</h2>
        <p>We keep account and content information while needed to provide the service. When account deletion is confirmed, CloudFolio removes the account, its public pages, wiki, and eligible workspace data from the active service and removes the associated uploaded files. Contact support if your account has shared workspace content or billing records so these can be handled without deleting other users’ records. Information needed for legitimate billing, security, fraud prevention, or legal reasons may be retained for those purposes. Copies in backups or logs may remain until the relevant retention period ends.</p>
        <p>Use <a href="{{ route('customer.deletion') }}">Delete your CloudFolio account</a> to start the process from the web or from Settings in the app. You can also use the <a href="{{ route('customer.support') }}">support form</a> for access, correction, and other privacy requests.</p>
    </article>
</main>
@endsection

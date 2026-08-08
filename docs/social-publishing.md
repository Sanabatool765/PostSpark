# Social Publishing

Provider-swappable architecture for publishing generated captions/images to social platforms. `PublishManager` selects a driver (implementing `App\Contracts\PublishProviderInterface`) based on the target platform and `config/social_publishing.php` — nothing outside the driver layer knows or cares which platform it's talking to.

| Platform | Driver | Status |
|---|---|---|
| Facebook, Instagram | `MetaGraphDriver` | **Production-ready** (needs your own Meta App credentials) |
| LinkedIn | `LinkedInDriver` | **Production-ready** (needs your own LinkedIn App credentials) |
| X (Twitter) | `TwitterDriver` | **Production-ready** (needs your own X App credentials) |
| Playwright (browser automation) | — | Not implemented. Would only ever be an optional fallback, never the default — see "Why not Playwright as primary" below. |

Common to every real driver: `App\Exceptions\ConfigurationException` (a `SocialPublishingException` subclass) is thrown immediately by every method if that provider's credentials aren't set — no partial/confusing failures partway through a request. `PublishController` never leaks a driver's raw error message to the API response (`"Publishing failed. Please try again."`); the real message goes to the server log and the stored `PublishedPost.error_message` only.

---

## Meta (Facebook & Instagram)

### Required environment variables

```
META_APP_ID=
META_APP_SECRET=
META_GRAPH_VERSION=v21.0     # optional, defaults to v21.0
META_API_TIMEOUT=30          # optional, seconds
```

Get these from [developers.facebook.com](https://developers.facebook.com) → your app → Settings → Basic. The app needs the **Facebook Login** and **Instagram Graph API** products added.

### OAuth flow

There is only **one** connect entry point — "Connect Facebook" — not a separate one for Instagram. One authorization detects and connects every destination it can:

1. User clicks "Connect Facebook" → `GET /social/facebook/redirect` (`SocialAccountController::redirect`).
2. A random `state` value is generated and stashed in the session, then the browser is redirected to `MetaGraphDriver::getAuthorizationUrl()`'s URL — Facebook's OAuth dialog (`facebook.com/{version}/dialog/oauth`), requesting the **combined** Facebook + Instagram scope set up front (see below) so nothing further needs re-authorizing later.
3. User approves → Facebook redirects back to `GET /social/facebook/callback?code=...&state=...` (`SocialAccountController::callback`).
4. The controller verifies `state` matches what's in the session (CSRF protection for the OAuth flow itself) before calling `SocialAccountConnectionService::connect()`, which calls `MetaGraphDriver::handleCallback()`.
5. `handleCallback()` does three more HTTP round-trips, all server-to-server:
   - Exchange the authorization `code` for a **short-lived** user access token (~1 hour).
   - Exchange the short-lived token for a **long-lived** user access token (~60 days) via `grant_type=fb_exchange_token`.
   - Call `/me/accounts` with the long-lived token to list **every** Facebook Page the user manages, each with its own **Page access token**.
6. For **every** Page returned, `handleCallback()` builds a Facebook `SocialAccount` entry, then also checks that Page's `instagram_business_account` field — if a linked Instagram Business account exists, it fetches its `username` and adds an Instagram entry too. A Page with no linked Instagram account just contributes its Facebook entry; that's not an error. A transient failure checking one Page's Instagram link doesn't abort the rest (see `tryBuildInstagramAccountResult()` — catches and returns `null` rather than propagating).
7. `PublishProviderInterface::handleCallback()` returns a **list**, not a single account, precisely to support this — one OAuth grant can resolve several connectable destinations (Facebook Page + its Instagram account, and again for each additional Page). `SocialAccountConnectionService::connect()` creates a `SocialAccount` row for each entry in that list via `SocialAccountRepository::createOrUpdateFromCallback()`.
8. **Choosing which connected account to actually post to happens at publish time** (the existing multi-select account picker on each caption card), not at connect time — there's no dedicated "pick a Page" screen. This reuses already-built, already-tested UI instead of adding a new one.

### Required permissions / scopes

| Scope | Why |
|---|---|
| `pages_show_list` | List the Pages the user manages |
| `pages_read_engagement` | Required alongside `pages_manage_posts` by Meta's permission model |
| `pages_manage_posts` | Publish to a Facebook Page's feed |
| `instagram_basic` | Read the linked Instagram Business account's identity (Instagram connections only) |
| `instagram_content_publish` | Publish to Instagram (Instagram connections only) |
| `business_management` | Required to resolve the Page↔Instagram Business account link (Instagram connections only) |

All six are requested together on every connect, since one "Connect Facebook" authorization needs to be able to detect linked Instagram accounts too — see `MetaGraphDriver::SCOPES`.

**Note**: `pages_manage_posts` and `instagram_content_publish` require **App Review** from Meta before they work for anyone other than your app's own test users/admins. Until reviewed, connecting accounts works for developers added to the app in Meta's dashboard; publishing for real end users requires passing review.

### Token storage strategy

- `SocialAccount.access_token` / `refresh_token` are stored with Eloquent's `'encrypted'` cast (Laravel's `APP_KEY`-based encryption) and are `$hidden` from any array/JSON serialization of the model.
- The token stored is the **Page access token** (or, for Instagram, the linked Page's token — Instagram publishing has no separate token of its own), not the user's own access token. Page tokens derived from a long-lived user token do not expire under normal conditions, so `token_expires_at` is stored as `null`.
- `refresh_token` is also `null` — Meta doesn't use a traditional OAuth refresh-token grant (see below).

### Refresh token strategy

Meta's OAuth does **not** use a traditional `refresh_token` grant. Instead:

- **Page tokens** (what's actually stored and used for publishing) are effectively long-lived and don't need proactive refreshing under normal conditions.
- **User tokens** (only used transiently during the connect flow, never stored) expire after ~60 days, and are "refreshed" by re-exchanging the *still-valid* current token for a new one via the same endpoint used in step 5 above (`grant_type=fb_exchange_token`).

`MetaGraphDriver::refreshLongLivedUserToken(string $currentToken)` implements this exchange and is available for a future scheduled job to call proactively, but **nothing currently invokes it automatically** — it isn't needed for the Page-token-based publish flow this driver actually uses.

### Image upload flow

Meta's Graph API takes an **image URL**, not raw uploaded bytes — the image must already be publicly reachable. Since `GeneratedImage` images are already stored on the `public` disk, `MetaGraphDriver::publicUrlFor()` just resolves the existing public storage URL and passes that straight through:

- **Facebook**, with an image: `POST /{page-id}/photos` with `url` (the public image URL) + `caption`.
- **Facebook**, no image: `POST /{page-id}/feed` with `message`.
- **Instagram**: always requires an image — the Instagram Graph API has no text-only post. Publishing is a two-step process: `POST /{ig-account-id}/media` (creates a "container" referencing the image URL + caption, returns a `creation_id`) then `POST /{ig-account-id}/media_publish` with that `creation_id`. Calling `publish()` for an Instagram account with no image throws `SocialPublishingException` immediately, before any HTTP call.

### Error handling

Every Graph API call goes through one private `request()` method. A connection-level failure (DNS, timeout) is retried once, then wrapped in `SocialPublishingException` with the underlying exception attached as `$previous`. A non-2xx HTTP response has its Graph API error body parsed (`{"error": {"message": ..., "code": ...}}`) and the platform's own message surfaced directly (`"Meta Graph API error: <message>"`).

### Retry strategy

Up to 2 attempts per request. A retry happens only for what Meta's own error codes mark as transient: any HTTP 5xx, or Graph API error codes `1` (unknown/transient), `2` (service temporarily unavailable), `4`/`17`/`32` (various rate-limit codes). Anything else (invalid token, invalid parameter, permission denied) fails on the first attempt.

---

## LinkedIn

### Required environment variables

```
LINKEDIN_CLIENT_ID=
LINKEDIN_CLIENT_SECRET=
LINKEDIN_API_TIMEOUT=30      # optional, seconds
```

Get these from [linkedin.com/developers/apps](https://www.linkedin.com/developers/apps) → your app → Auth tab. The app needs **"Sign In with LinkedIn using OpenID Connect"** and **"Share on LinkedIn"** products added.

### OAuth flow

1. User clicks "Connect LinkedIn" → `GET /social/linkedin/redirect`, same `state`-in-session pattern as Meta.
2. Browser redirects to `LinkedInDriver::getAuthorizationUrl()`'s URL (`linkedin.com/oauth/v2/authorization`).
3. User approves → LinkedIn redirects to `GET /social/linkedin/callback?code=...&state=...`.
4. `handleCallback()`:
   - `POST /oauth/v2/accessToken` (form-encoded, not JSON) to exchange the code for an access token — and a refresh token, *if* this app has that product approved (see "Refresh token strategy").
   - `GET /v2/userinfo` (the OpenID Connect endpoint) to get the member's identity. LinkedIn's older `/v2/me` profile endpoint is being phased out in favor of this OpenID Connect flow, so this driver uses `/userinfo` from the start rather than something already being deprecated.
5. **Known scope limit**: connects the member's own personal profile only, via `urn:li:person:{sub}`. Posting as an **Organization** (company) Page needs `r_organization_social`/`w_organization_social` scopes and a page-selection step. `PublishProviderInterface::handleCallback()` returning a list (added to support Meta's multi-Page/Instagram detection) means the interface itself no longer blocks this — `LinkedInDriver::handleCallback()` would just need to also fetch and return the user's administered Organization Pages the same way `MetaGraphDriver` does for Facebook Pages. Not implemented yet, but no longer an interface-level limitation.

### Required permissions / scopes

| Scope | Why |
|---|---|
| `openid` | OpenID Connect identity flow |
| `profile` | Read the member's name for `account_name` |
| `w_member_social` | Publish posts as the member |

Requested together as `openid profile w_member_social` (see `LinkedInDriver::SCOPES`).

### Token storage strategy

Same encrypted-cast / hidden-from-serialization approach as Meta. Unlike Meta, LinkedIn's access token genuinely does expire (~60 days) with no Page-token equivalent that outlives it, so `token_expires_at` is populated from the token response's `expires_in`.

### Refresh token strategy

LinkedIn only issues a `refresh_token` if your app has been **approved for the "Programmatic Refresh Tokens" product** — this is a restricted, separately-gated LinkedIn feature, not something every app gets by default. `LinkedInDriver` handles both cases correctly without any special configuration on your end:

- **If approved**: `handleCallback()` captures the `refresh_token` LinkedIn returns, and `LinkedInDriver::refreshAccessToken()` (not part of `PublishProviderInterface` — available for a scheduled job) exchanges it for a new access token via `grant_type=refresh_token`.
- **If not approved**: LinkedIn simply never includes `refresh_token` in the response, so it's stored as `null` — there is nothing to refresh, and the user must fully reconnect (redo the OAuth flow) once their access token expires.

Check your app's product access in the LinkedIn Developer Portal to know which case applies.

### Image upload flow

Unlike Meta's URL-based approach, LinkedIn's Posts/UGC API requires uploading the **actual image bytes** directly to LinkedIn. This is a genuine three-step flow (`LinkedInDriver::uploadImage()`):

1. `POST /v2/assets?action=registerUpload` — tells LinkedIn you're about to upload an image for this member; returns a one-time `uploadUrl` and an `asset` URN.
2. `PUT {uploadUrl}` with the raw image bytes (read from the `public` disk via `Storage::get()`) as the request body, authenticated with the same access token.
3. Reference that `asset` URN in the post body's `media` array, with `shareMediaCategory: "IMAGE"`.

A text-only post skips all of this (`shareMediaCategory: "NONE"`, no `media` array) — unlike Instagram, LinkedIn has no restriction against text-only posts.

### Error handling

Same one-`request()`-method pattern as Meta. LinkedIn's error responses are shaped `{"message": "...", "status": ...}` (flatter than Meta's nested `error.message`) — `formatApiError()` reads `message` directly. The post ID itself comes back in the `x-restli-id` **response header**, not the JSON body — an easy thing to miss if you're used to REST APIs returning the created resource's ID in the body.

### Retry strategy

Up to 2 attempts. Retries on any HTTP 5xx or a `429` (LinkedIn's rate-limit status). Same reasoning as Meta: anything else won't succeed on a second try.

---

## X (Twitter)

### Required environment variables

```
X_CLIENT_ID=
X_CLIENT_SECRET=
X_API_TIMEOUT=30      # optional, seconds
```

Get these from the [X Developer Portal](https://developer.x.com) → your app → "Keys and tokens" → OAuth 2.0 Client ID/Secret. The app needs **OAuth 2.0** enabled with "Read and write" permissions.

### OAuth flow (PKCE)

X requires **OAuth 2.0 with PKCE** (Proof Key for Code Exchange) — not optional, unlike Meta/LinkedIn's simpler authorization-code flow. This adds a `code_verifier`/`code_challenge` pair that has to survive between two separate HTTP requests (the redirect out to X, and X's callback back), with nowhere in `PublishProviderInterface` to pass it through explicitly:

1. `getAuthorizationUrl()` generates a random `code_verifier`, derives its `code_challenge` (`base64url(sha256(verifier))`), and stores the verifier in the **Laravel session** under `twitter_oauth_code_verifier` — the same mechanism `SocialAccountController` already uses for the OAuth `state` value. The authorization URL includes `code_challenge` + `code_challenge_method=S256`.
2. User approves on X → redirected back to `GET /social/x/callback?code=...&state=...`.
3. `handleCallback()` pulls the verifier back out of the session (and clears it — a verifier is single-use) and includes it as `code_verifier` in the token exchange, alongside HTTP Basic Auth using the app's client ID/secret.
4. `GET /2/users/me` fetches the connected account's `id`/`username`.

**Deliberate design choice**: this PKCE bookkeeping is handled entirely inside `TwitterDriver` — the interface and `SocialAccountController` stay provider-agnostic, exactly as they are for Meta and LinkedIn. If someone starts the X connect flow and completes the callback in a different browser session (verifier not found), `handleCallback()` throws a clear "expired or was started in a different session" error rather than a confusing token-exchange failure.

### Required permissions / scopes

| Scope | Why |
|---|---|
| `tweet.read` | Read access, required alongside write scopes |
| `tweet.write` | Publish tweets |
| `users.read` | Read the connected account's identity |
| `offline.access` | Issues a `refresh_token` (see below) |

### Token storage strategy

Same encrypted-cast / hidden-from-serialization approach as Meta and LinkedIn. X access tokens are short-lived (2 hours), so `token_expires_at` is always populated from the token response.

### Refresh token strategy

X issues a `refresh_token` by default whenever `offline.access` was requested — **no separate app-approval gate**, unlike LinkedIn's "Programmatic Refresh Tokens" product. `TwitterDriver::refreshAccessToken()` (not part of `PublishProviderInterface` — available for a scheduled job) exchanges it via `grant_type=refresh_token`. Given the 2-hour access token lifetime, a real deployment publishing on a schedule will want this wired into a scheduled job sooner than Meta's or LinkedIn's equivalent.

### Image upload flow

**This is the one integration point most likely to need re-verification against X's current docs before relying on it in production** — X's media-upload authentication requirements have changed more than once in recent years, unlike Meta's and LinkedIn's equivalents, which have been stable for a long time.

As implemented: X's v2 API has no native media upload endpoint, so this uses the older v1.1 endpoint (`POST upload.twitter.com/1.1/media/upload.json`), a multipart upload of the raw image bytes, authenticated with the same OAuth 2.0 bearer token used everywhere else in this driver. Returns a `media_id_string`, which is then referenced in the tweet body as `media.media_ids`. Text-only tweets skip this entirely — X has no restriction against text-only posts.

### Validation

`TwitterDriver::validateCaption()` checks the caption against X's 280-character limit **before** any HTTP call — a clear, immediate `SocialPublishingException` naming the actual character count, rather than a less useful API-level rejection.

### Error handling

X's v2 API uses two different error body shapes depending on the failure: `{"errors": [{"message": "..."}]}` for most content-validation failures, or an RFC 7807 Problem Details shape (`{"title": "...", "detail": "..."}`) for some auth failures. `formatApiError()` checks both.

### Retry strategy

Up to 2 attempts. Retries on any HTTP 5xx or `429` — X is particularly well-known for strict rate limiting, so a single automatic retry (not a longer backoff loop, to avoid compounding an already-active rate limit) is deliberately conservative here.

---

## Why not Playwright as primary

Automating login and posting via a headless browser, outside a platform's official API, is against the Terms of Service of Meta, LinkedIn, and X — all three actively detect and ban accounts for this pattern. Since this app would be doing it on behalf of *your users'* real accounts (not a personal script), that risk lands on them, not just on this codebase. If a Playwright driver is ever added as a documented fallback, it should remain opt-in and clearly labeled as carrying that risk — never the default `PublishManager` resolves to.

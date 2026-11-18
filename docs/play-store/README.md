# Publishing Rihla on Google Play — step by step

Do the steps in this order. Each Play Console section links to the file in this folder with
the exact answers. Anything in `<angle brackets>` is yours to fill in.

Files in this folder:

| File | For |
|---|---|
| `store-listing.md` | Main store listing text (Amharic + English), graphics list |
| `data-safety.md` | Every Data safety question and our answer |
| `content-rating.md` | The IARC content rating questionnaire |
| `app-access.md` | Reviewer login instructions |
| `permissions.md` | Every permission in the app and why |
| `privacy-policy.md` | Text for the website's Privacy Policy page |
| `release-checklist.md` | Checks before every upload |

---

## 0. Before you start (once)

- [ ] The site is live on **HTTPS** at `https://rihla.yebirhandana.com`, with these pages
      opening without logging in:
  - `https://rihla.yebirhandana.com/privacy` — **must show a real privacy policy**. Fill in
    the `fill` values at the top of `database/data/legal-pages.json`, deploy, then run
    `php artisan rihla:import-pages database/data/legal-pages.json`. It publishes the Privacy
    Policy (`privacy`) and replaces the old sample Terms page (`terms`) with the Terms of Use,
    in Amharic and English. Edit them later in the admin (*Settings → Pages*) or re-run it.
  - `https://rihla.yebirhandana.com/account/delete`
  - `https://rihla.yebirhandana.com/legal/terms`
- [ ] Email for the store listing and Play account: `<support email you read daily>`.
- [ ] A **test account** for Google's reviewers (see `app-access.md`), created on the live
      site, with its email confirmed and profile complete.
- [ ] The Android keystore made by EAS is downloaded and backed up (`mobile/README.md`, *Signing*).

## 1. Google Play developer account (once, ~USD 25)

1. https://play.google.com/console/signup → choose **Organisation** if the jemea/organisation
   will own the app (needs a D-U-N-S number, takes longer but avoids the 12-tester rule
   below), or **Personal** (faster).
2. Complete identity verification (ID document; for organisations, D-U-N-S and website).
   The name you verify is shown publicly as the developer.
3. Verify the contact phone number and email.

> **Personal accounts created after November 2023 must run a closed test with at least 12
> testers, who stay opted in for 14 days in a row, before they can publish to Production.**
> Plan for this: recruit 15+ testers (jemea members) with Android phones and Gmail accounts
> before step 6.

## 2. Android developer verification (for the website APK)

Google is requiring apps installed outside Play on certified Android phones to come from
verified developers with their package name registered (rolling out country by country from
2026). In Play Console → *Android developer verification* (or https://developer.android.com/developer-verification):
register package `com.yebirhandana.rihla` with your signing key's SHA-256 fingerprint
(`eas credentials -p android`). Check the current rollout dates for Ethiopia there; register
anyway — it costs nothing and prevents install blocks later.

## 3. Create the app

Play Console → *Create app*:

| Field | Enter |
|---|---|
| App name | `Rihla` (the full listing title is set in step 5) |
| Default language | **Amharic – am** |
| App or game | App |
| Free or paid | **Free** (cannot change to paid later) |
| Declarations | Tick Developer Program Policies and US export laws |

## 4. App signing (before the first upload!)

*Test and release → App integrity → Play app signing*:

1. Choose **Use a different app signing key** → **Export and upload a key from Java keystore**.
2. Follow the shown steps with Google's `pepk` tool and the EAS keystore you downloaded
   (`keystore.jks`, alias and passwords from `eas credentials`). This makes Play sign the app
   with the **same key** as the website APK, so updates work across both.
3. Copy the **App signing key certificate → SHA-256** into the server's
   `ANDROID_SHA256_FINGERPRINTS` (`.env`), then `php artisan config:cache`.

## 5. Store listing

*Grow users → Store presence → Main store listing* — copy from `store-listing.md`
(Amharic as default, then *Add translations → English (United States) – en-US*). Upload the
graphics listed there.

*Store settings*: Category **Education**; Tags: Education, Religion & spirituality (pick the
closest offered); Contact email `<support email>`; Website `https://rihla.yebirhandana.com`;
External marketing: on.

## 6. App content (Policy → App content) — answer every item

| Section | Answer |
|---|---|
| Privacy policy | `https://rihla.yebirhandana.com/privacy` |
| App access | **All or some functionality is restricted** → add the instructions and test login from `app-access.md` |
| Ads | **No, my app does not contain ads** |
| Content rating | Fill in `content-rating.md` |
| Target audience and content | Ages **13–15, 16–17, 18 and over** (not under 13). "Could your store listing unintentionally appeal to children?" → **No** |
| News apps | **No** |
| COVID-19 contact tracing and status apps | **My app is not a publicly available COVID-19 contact tracing or status app** |
| Data safety | Fill in `data-safety.md` exactly |
| Government apps | **No** |
| Financial features | **My app doesn't provide any financial features** |
| Health | **My app does not have any health features** |
| Account deletion | **Yes, users can create an account**. Delete account URL: `https://rihla.yebirhandana.com/account/delete`. In-app: Profile → Settings → Delete my account |
| Photo and video permissions / Foreground service / Exact alarms | Not asked — the app doesn't use them (see `permissions.md`). If Play asks, the build has a permission it shouldn't: stop and check `permissions.md` |

## 7. Testing tracks

1. **Internal testing**: *Test and release → Testing → Internal testing → Create new release*,
   upload the `.aab` (`npm run build:aab`), release name `1.0.0 (versionCode)`, release notes
   from `store-listing.md`. Add yourself and 2–3 people as testers (email list), share the
   opt-in link, install from Play, run `release-checklist.md` on a real phone.
2. **Closed testing** (required for new personal accounts): *Closed testing → Create track*
   (e.g. "jemea"), countries **Ethiopia** (+ others you want), testers: a Google Group or
   email list of **at least 12** people. Release the same build. Testers must open the
   opt-in link, install, and **stay opted in for 14 days**. Ask them to use the app and send
   feedback; fix and upload new builds to the same track as needed.
3. After 14 days with 12+ testers: *Dashboard → Apply for production* and answer the
   questions about the test honestly (what testers did, what you changed).

## 8. Production

*Production → Countries/regions*: Ethiopia (+ others). *Create new release* → the tested
`.aab` → release notes → *Review release* → fix every error and warning shown → *Start
rollout to Production*. Start with a staged rollout (20%) if offered, then 100%.

Review takes from a few hours to 7+ days. If rejected, the email names the policy; fix
exactly that, reply in the Policy Center, and upload a new build if code changed.

## 9. After launch

- `.env`: `ANDROID_PLAY_URL=https://play.google.com/store/apps/details?id=com.yebirhandana.rihla`.
- Keep `docs/play-store/data-safety.md` true: any new data the app collects or sends needs a
  Data safety update **before** that release.
- Each August Google raises the required target Android version; update Expo (a new SDK) in
  time, rebuild and release.
- Answer reports in the admin (*Community → Reports*) promptly — Play expects active
  moderation of user content.

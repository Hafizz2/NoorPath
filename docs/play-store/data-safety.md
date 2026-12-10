# Data safety form — answers

*Policy → App content → Data safety*. These answers describe the app as built (December
2026, version 1.1.0 — push notifications added). If the app changes what it collects or where it sends it, update this file and the
form **before** releasing that version — a mismatch is a common reason for removal.

How the app handles data, for reference: the account (name, email, phone, city, the date the
person became Muslim) is stored on Rihla's own server; progress, daily ticks, quiz answers
and community posts are sent to that server to sync. No analytics, crash reporting, ads or
other third-party SDKs that collect data are included. All traffic is HTTPS. Reminders are
scheduled on the phone. Gifts, messages, badges and announcements from the team arrive as push
notifications: the app sends our server an Expo push token for the phone, and the server sends
through Expo's push service and Firebase Cloud Messaging. Both act as service providers for
Rihla (Play does not count that as sharing).

**YouTube videos in lessons.** Some lessons embed YouTube videos, played inside the app in
YouTube's privacy-enhanced player (`youtube-nocookie.com`) only when the learner taps play.
Google's guidance treats web content the app merely displays (like an embedded video) as the
website's own data handling, not data the app collects — so nothing extra is ticked below.
The privacy policy tells users about it (see `privacy-policy.md`, "Videos"). If Play
questions it, answer: "YouTube videos are shown with YouTube's privacy-enhanced embedded
player; the app sends no user data to YouTube."

## Data collection and security

| Question | Answer |
|---|---|
| Does your app collect or share any of the required user data types? | **Yes** |
| Is all of the user data collected by your app encrypted in transit? | **Yes** |
| Which of the following methods of account creation does your app support? | **Username and password** (email + password). (Google sign-in exists on the website only; if it is added to the app later, also tick *OAuth*.) |
| Do you provide a way for users to request that their data is deleted? | **Yes** — Delete account URL `https://rihla.yebirhandana.com/account/delete` (also in the app) |

## Data types — tick exactly these

For **every** type below: **Collected = Yes**, **Shared = No** (sent only to our own
server; Play does not count your own backend or hosting provider as "sharing"),
**Processed ephemerally = No**.

| Category → type | Required or optional | Purposes |
|---|---|---|
| Personal info → **Name** | Required | Account management, App functionality |
| Personal info → **Email address** | Required | Account management, App functionality (sign-in, password reset) |
| Personal info → **Phone number** | Required | Account management (contact by the team / mentors) |
| Personal info → **Address** (city chosen from a list) | Required | App functionality (finding nearby mentors), Account management |
| Personal info → **Religious or political beliefs** (the date the person became Muslim; using a learning app for new Muslims) | Required | App functionality (personalising the journey) |
| App activity → **App interactions** (lessons finished, quiz results, daily tasks ticked, streaks, points) | Required | App functionality |
| App activity → **Other user-generated content** (community stories, replies, reports) | Optional | App functionality |
| App activity → **Other actions** (people blocked in the community) | Optional | App functionality |
| Device or other IDs → **Device or other IDs** (the push notification token for the phone; no advertising ID) | Required | App functionality (delivering notifications) |
| App activity → **In-app search history** (when Search / "Ask Rihla" finds nothing, the words are sent to `/search/misses` without the user's name, so the team can add content) | Optional | Analytics |

Do **not** tick: Location (precise/approximate — the app has no location permission),
Financial info, Health and fitness, Messages, Photos and videos, Audio, Files and docs,
Calendar, Contacts, Web browsing, App info and performance (no crash/diagnostic SDK).
The advertising ID is not used (`AD_ID` permission is removed); the only ID is the push token above.

> Note on "Religious or political beliefs": it is a sensitive category, and declaring it is
> the honest answer for an app whose users are by definition new Muslims and which stores
> when they became Muslim. Not declaring it risks removal; declaring it does not.

## After saving

Play shows a preview of the "Data safety" section. Check it says: *No data shared with third
parties · Data is encrypted in transit · You can request that data be deleted.*

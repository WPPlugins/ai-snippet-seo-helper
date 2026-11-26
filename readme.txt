=== AI Snippet SEO Helper – AI Meta Description & SEO Title Generator for Rank Math ===
Contributors: rankpilotai
Tags: rank math, meta description, seo title, ai seo, ai
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.19
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI meta description and SEO title generator for Rank Math. Fill titles, descriptions, focus keywords and slugs in one click. 25 free tokens.

== Description ==

AI Snippet SEO Helper writes SEO titles, meta descriptions, focus keywords and slugs for you, right inside the Rank Math meta box. One click per post, or bulk generation (Pro) for the posts you have already published.

Writing a unique title and meta description for every post is the SEO task most sites skip. Without one, Google pulls a snippet from the page text, which rarely makes the best case for the click. The Helper writes a search-ready title and description from your content in seconds, shows a live score and preview, and saves it to Rank Math's own fields, so Rank Math keeps rendering the tags exactly as before.

**Three ways to use:**

1. **Free Trial** - Start instantly with 25 free tokens, no registration or API key needed.
2. **Bring Your Own Key (BYOK)** - Use your own OpenAI API key for unlimited single generations at no cost.
3. **Pro** - Upgrade for bulk generation, auto-slug, all AI models, custom prompts, and priority support. Plans start at $2.99/month, billed yearly. [See pricing](https://rankpilotai.com/ai-snippet-seo-helper-pricing/)

**Highlights**

- One-click AI generation in the post editor (Rank Math)
- Live score & SERP-style preview; optional custom prompt
- Optional **Auto-Slug** replacement (WordPress keeps a 301 via `_wp_old_slug`)
- Usage overview card (plan limit, remaining, progress)
- Model selection based on plan (GPT-4 Turbo / GPT-4.1 / GPT-4o)

**Requires Rank Math SEO**

AI Snippet SEO Helper only works when the Rank Math SEO plugin is installed and active.
This helper writes into Rank Math's meta fields and relies on Rank Math to render meta tags on the front end.
It will not generate or output any SEO tags by itself.

**Ratings**

If you enjoy using AI Snippet SEO Helper, please consider leaving a review on WordPress.org. Your feedback helps other users discover the plugin and motivates continued development.

== Installation ==

1. Install and activate the **Rank Math SEO** plugin (slug: `seo-by-rank-math`).
2. Upload and activate **AI Snippet SEO Helper**.
3. Go to **AI Snippet SEO Helper** in the admin menu.
4. Choose your mode:
   - **Free Trial** - Click "Start Free Trial" for 25 free tokens (no registration needed)
   - **Own API Key** - Enter your OpenAI API key for unlimited single generations
   - **Pro** - Enter your RankPilotAI Site Key for full features (bulk, auto-slug, all models)
5. Open any Rank Math enabled post or page and click **Generate with AI** from the helper panel.

== Frequently Asked Questions ==

= Do I need Rank Math? =
Yes. AI Snippet SEO Helper is built as an integration for the Rank Math SEO plugin and will not work without it.
It targets Rank Math fields only and relies on Rank Math to output meta tags on the front end.

= Do I need to register or create an account? =
No. The free trial starts instantly with one click. For BYOK mode, just paste your OpenAI API key.

= Is there a free option? =
Yes. 25 free trial tokens are included with no registration. After that, use your own OpenAI API key for unlimited free generations, or upgrade to Pro for advanced features.

= Which models are supported? =
GPT-4.1 Mini (Trial & BYOK), plus GPT-4 Turbo, GPT-4.1, and GPT-4o in Pro mode.

= What exactly is sent to the API? =
Only minimal context: post title, excerpt, current slug, site URL/domain, selected model, and your Site Key. In BYOK mode, data goes directly to OpenAI and nothing is sent to RankPilotAI.

= Will Auto-Slug break existing URLs? =
When enabled, the new slug replaces the old one and WordPress stores the previous slug in `_wp_old_slug`, serving an automatic **301**.

= Does it work with both Classic and Block Editor? =
Yes. The helper supports both editors and refreshes Rank Math's snippet preview accordingly.

= What is the difference between Trial, BYOK and Pro? =
- **Trial:** 25 lifetime tokens, GPT-4.1 Mini only, single generation only.
- **BYOK:** Unlimited single generations with your own OpenAI API key, GPT-4.1 Mini.
- **Pro:** Bulk generation, auto-slug, custom prompts, all models (GPT-4 Turbo, GPT-4.1, GPT-4o), priority support, multi-site licenses.

== External services ==

This plugin connects to RankPilotAI's API to generate SEO snippets and to fetch token status.

=== What is sent and when ===

- **Trial mode:** Site URL is sent to RankPilotAI for registration. Post title, excerpt, slug are sent to RankPilotAI for processing.
- **BYOK mode:** Post title, excerpt, slug are sent directly to OpenAI's API using your own API key. Nothing is sent to RankPilotAI.
- **Pro mode:** Post title, excerpt, slug, selected model, custom prompt, site URL, domain, plugin slug, and Site Token are sent to RankPilotAI.
- On token-status checks in the settings page (Pro mode only): Site Token, site URL and domain.

=== Why it is sent ===

- To generate the requested SEO snippet and return it to your editor
- To authorize usage and show your remaining balance (Pro mode)
- To register and track trial token usage (Trial mode)

=== Endpoints ===

- https://rankpilotai.com/wp-json/rankpilotai/v1/snippet (Pro)
- https://rankpilotai.com/wp-json/rankpilotai/v1/snippet-bulk (Pro bulk)
- https://rankpilotai.com/wp-json/rankpilotai/v1/token-info (Pro)
- https://rankpilotai.com/wp-json/rankpilotai/v1/trial-register (Trial)
- https://rankpilotai.com/wp-json/rankpilotai/v1/trial-snippet (Trial)
- https://api.openai.com/v1/chat/completions (BYOK - direct to OpenAI)

=== Providers ===

- RankPilotAI (Terms: https://rankpilotai.com/terms-and-conditions, Privacy: https://rankpilotai.com/privacy-policy)
- OpenAI (BYOK mode only - Terms: https://openai.com/policies/terms-of-use, Privacy: https://openai.com/policies/privacy-policy)

== Screenshots ==
1. Post editor - helper panel with Generate with AI button
2. Settings - mode selection cards (Trial, BYOK, Pro)
3. Settings - SEO settings and feature comparison table

== Changelog ==

= 1.0.19 =
* Fix: if the RankPilotAI API returns a structured error object instead of a plain string, trial registration now shows the actual message instead of "[object Object]", and the bulk generator reports the real reason for a failed row instead of "Array" (which also raised a PHP warning).
* Compatibility: verified on WordPress 7.1.3 with PHP 8.5 and the latest Rank Math. The official Plugin Check reports zero errors, and the post editor, the post list and the settings screen load without a single PHP notice or deprecation.

= 1.0.18 =
* Hardening: if the trial API returns a structured error object instead of a string, the request no longer ends in a fatal error; the message is shown to you instead.
* Maintenance: the plugin now passes the official WordPress Plugin Check with zero errors. This covers output escaping, unslashing and sanitizing every request value, and prepared uninstall queries. Where a check does not apply, the exemption is documented inline with its reason rather than left silent.
* Compatibility: verified on a real WordPress 7.1 install, including the post editor, the post list table and the settings screen.

= 1.0.17 =
* SECURITY: the Pro Site Key is no longer passed to the browser. It was printed into the admin page source on post, page and post-list screens, which exposed a paid API credential to any logged-in user who could open those screens, including Contributors. Nothing in the plugin's JavaScript used it.
* Fix: the plugin's focus-ring style is now scoped to its own meta box and settings screen. It was previously applied to every text field and textarea in wp-admin with !important, so it overrode the focus style of the post editor and of other plugins on any screen where this plugin loads its stylesheet.
* Hardening: form and query values are now unslashed before sanitizing, and the settings form action is normalized once before the nonce check instead of being read raw from the request.
* Maintenance: switched to wp_parse_url() for consistency with the rest of the codebase.
* Compatibility: tested with WordPress 7.1.

= 1.0.16 =
* NEW: Rank Math SEO is now declared as a formal dependency through the "Requires Plugins" header, so WordPress 6.5 and newer prevents activation without it and offers to install it for you.
* Improvement: `wp-admin/includes/plugin.php` is only loaded when it is actually needed, instead of on every admin request.
* Maintenance: remaining inline code comments translated to English.
* Compatibility: re-verified with WordPress 7.0.

= 1.0.15 =
* Maintenance: routine housekeeping, minor code cleanup and performance tuning. No functional changes.
* Compatibility: re-verified with WordPress 7.0.

= 1.0.14 =
* Maintenance: minor polish, code cleanup and stability improvements. No functional changes.
* Compatibility: re-verified with WordPress 7.0.

= 1.0.13 =
* Maintenance: internal code cleanup and stability improvements. No functional changes.
* Compatibility: re-verified with WordPress 7.0.

= 1.0.12 =
* Compatibility: tested up to WordPress 7.0.
* Maintenance: minor housekeeping and copy cleanup. No functional changes.

= 1.0.11 =
* NEW: Three-mode system - Trial (25 free tokens), BYOK (your own OpenAI key), Pro (RankPilotAI).
* NEW: Plugin works immediately after install with zero-friction free trial.
* NEW: BYOK mode - unlimited single generations using your own OpenAI API key.
* NEW: Redesigned settings page with mode selection, feature comparison table, and Pro feature indicators.
* Bulk generation, auto-slug, custom prompt, and model selection are now Pro-only features.

= 1.0.10 =
* Maintenance: tested with WordPress 6.9.1, minor compatibility improvements.

= 1.0.9 =
* UI: Settings header now displays the official AI Snippet SEO Helper logo.
* Fix: Restored animated GIF plugin icons on WordPress.org listing.

= 1.0.8 =
* UI: Redesigned settings page with modern card-based layout, gradient header, improved navigation and responsive design.
* UI: Modernized admin CSS for metabox, generate button and score badges.
* Tweak: Changed token CTA button label to "Buy Tokens" for clarity.

= 1.0.7 =
* Maintenance: minor version consistency updates and small documentation/copy cleanup. No functional changes.

= 1.0.6 =
* Maintenance: minor version consistency updates and small documentation/copy cleanup. No functional changes.

= 1.0.5 =
* Settings page: token usage normalization + CTA button labels

= 1.0.4 =
* Fix: Adjusted plugin file structure so activation from the Add Plugins screen works without errors.

= 1.0.3 =
* Tweak: Removed the custom "View details" link from the plugin row. WordPress now shows the standard link to the WordPress.org plugin page.
* Tweak: Removed the extra sidebar intro text from the settings UI.

= 1.0.2 =
* Tweak: Added WordPress.org style "View details" link to the Plugins screen.

= 1.0.1 =
* Tweak: Updated plugin banner and wording on the WordPress.org listing.
* Tweak: Small wording improvements inside the admin UI.

= 1.0.0 =
* Initial public release: Rank Math panel integration, token usage overview, Auto-Slug option, model gating by plan, hardened connection & retries.

== Upgrade Notice ==

= 1.0.19 =
Maintenance release, verified against WordPress 7.1.3 and PHP 8.5. Clearer error messages when the API reports a problem. Safe to update.

= 1.0.18 =
Maintenance release, verified against WordPress 7.1. Safe to update.

= 1.0.17 =
Security update. The Pro Site Key is no longer exposed in admin page source. Updating is strongly recommended.

= 1.0.16 =
Rank Math SEO is now declared as a formal plugin dependency. Safe to update; no change in behaviour if Rank Math is already active.
= 1.0.13 =
Maintenance release. Safe to update; no functional changes.

= 1.0.12 =
Compatibility update: tested up to WordPress 7.0. Minor maintenance, no functional changes.

= 1.0.11 =
Major update: Free trial (25 tokens), BYOK mode (unlimited with your own OpenAI key), redesigned settings page. Existing Pro users are not affected.

= 1.0.0 =
First public release.



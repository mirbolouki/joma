Javad AI — module for test.mirbolouki.com
==========================================

PLAIN-LANGUAGE GUIDE FOR A NON-TECHNICAL OWNER
 docs/JAVAD-AI-RAHNAMA-SADE.md - 10 numbered steps, no terminal, no code
 to write. Every step says exactly what to click and what "success" looks
 like. Includes a rollback section and a list of what is never asked of
 the owner (no key in chat, no purchases).

SELF-CHECK PAGE - runs the checks so the owner does not have to
 javad-ai/diagnostics/selfcheck.php - green/amber/red cards with a plain
 Persian fix under each. Admin session OR a key defined in
 config.local.php:
   define('JAVAD_DIAG_KEY', 'a-random-word-you-pick');
   /javad-ai/diagnostics/selfcheck.php?key=a-random-word-you-pick
 Without a key, or with a wrong key, it returns 403. The key is never
 printed or logged.

INSTALL + HOST TEST GUIDE
 docs/JAVAD-AI-KNOWLEDGE-DEPLOY-TEST.md - step-by-step:
   step 1  discover the real Document Root and home on the host
           (envcheck.php method, delete it right after)
   step 2  fill in the environment table - no path is assumed
   step 3  move clinic.md outside the real Document Root
   step 4  set JAVAD_KNOWLEDGE_FILE with the measured absolute path
   step 5  verify from PHP via diagnostics/knowledge.php
   step 6  HTTP checklist, 23 URLs with an expected status each
   step 7  sign-off table - empty until the owner runs it
 Nothing in this repo claims deployment security is verified.

DIAGNOSTICS PAGE
 javad-ai/diagnostics/knowledge.php - admin only, shows the resolved
 path, whether it is inside the Document Root (measured from
 $_SERVER['DOCUMENT_ROOT'], never assumed), parse health, and a live
 fail-closed test. It prints no knowledge content.

KNOWLEDGE FILE MOVED OUT OF THE WEB ROOT
 clinic.md now lives in ../javad-ai-secure/knowledge/, outside public_html.
 lib/knowledge.php resolves it via dirname(JAVAD_ROOT,2) and refuses any
 path that resolves inside javad-ai/. If nothing safe is found it returns
 a missing path - empty knowledge, never a public file.
 Override with JAVAD_KNOWLEDGE_FILE in config.local.php.
 Layers: javad-ai-secure/.htaccess (deny all), javad-ai/.htaccess
 (knowledge/data/lib/tests/admin + *.bak/clinic* patterns).
 HTTP test: node tools/http-deny-test.mjs <base> [prefix]
 Docs: docs/JAVAD-AI-KNOWLEDGE-ACCESS.md

SECURITY REVIEW 1.0 - 5 issues found, 4 fixed
 1. metadata was read past the '---' separator -> a pending section could
    fake its own source. Fixed with a metaClosed flag.
 2. section body could forge prompt structure (###, system:, ignore all
    previous). Fixed with sanitize_body + guard_context.
 3. any single-token body match retrieved a section. Fixed with an
    anchor/hit threshold; below it, nothing is retrieved.
 4. HTTP code in the provider test was always '-'. Now derived from the
    gateway error code, labelled as a display mapping. Network errors
    still report null - no fake numbers.
 5. verdict logic was untestable offline. Extracted to a pure function.
 OPEN, needs the owner: knowledge/clinic.md sits under the web root and
 can be downloaded. Needs an .htaccess deny rule.
 Full report: docs/JAVAD-AI-SECURITY-REVIEW.md

KNOWLEDGE BANK + PERSIAN RETRIEVAL + PROVIDER TEST
 knowledge/clinic.md   20 pending sections, approved+source required
 lib/knowledge.php     Persian normalizer, stemmer, keyword scoring,
                       max 4 sections / 2400 chars, source+date to model
 lib/provider-test.php tiny live probe; live ONLY if execution_mode=live
                       and served by the primary provider
 admin/index.php       "Test connection" button - admin + CSRF, 15s cooldown,
                       never shows the key, never changes settings
 lib/pipeline.php      retrieval sits between system prompt and gateway;
                       crisis path returns BEFORE retrieval
 Docs: docs/JAVAD-AI-KNOWLEDGE.md

UI v5.0 — OWL-MATCHED BUBBLES
 Owl, its size/placement and the panel frame are locked. Only the
 question/answer boxes and the interactive buttons were rebuilt:
 question on light blue, answer on light cream with a thin gold edge,
 navy high-contrast text, 5/6/700 weights, AA contrast (>=4.5:1).

UI v4.0 (superseded) — premium conversational experience
 Quiet luxury: bone/white, deep navy, soft teal, muted gold in details.
 Side card next to the widget ("salam, khosh amadi!") + round owl button.
 Long answers get headings, gold rules and bullet lists; errors offer
 a resend button; 2px teal-gold progress bar while the reply is built.
 Same one-panel chat, no dashboard. Preview: preview/javad-preview.html

UI v3.0 (superseded) — simple chat, first refinement
 One launcher -> one panel -> one text box. No sidebar, no dashboard,
 no tabs. Bubbles kept but refined; bone/white/navy/teal palette with
 muted gold only in details. Preview: preview/javad-preview.html

UI v2.0 (superseded)
 The install entry point is owl.php, which loads ui.php (structure),
 assets/javad.css (design system) and assets/javad.js (display logic).
 Palette: bone #F7F5F1 / white / navy #0E2233 / teal #0F766E /
 muted gold #B08D57 / warm grey #E7E2D9. No dark theme, no gradients.
 Clinical logic, risk, crisis library, OutputGuard, Redactor, auth,
 CSRF, rate limit and api/chat.php are untouched.
 Preview (self-contained, no server): preview/javad-preview.html

LEGACY FRONT-ENDS
 widget.php -> plain assistant widget (bottom corner, own look)
 owl.php    -> keep the existing OWL look, replace its brain
               Uses the REAL owl: 6 poses (greeting/listening/curious/
               thinking/answering/encouraging), eye tracking, blink, and
               the exact pose animations from joma-owl-drupal7-1.0.0-rc1.
               Poses live in assets/owl-poses/ (2.2 MB).
   Replace the old include with:  require_once .../javad-ai/owl.php
   Do NOT delete the old owl files - keep them for instant rollback.
   Preview without a server: open javad-ai/preview/index.html

INSTALL (5 steps)
 1. Backup the whole site folder AND export the database.
 2. Upload this ZIP into the site root and Extract -> folder "javad-ai".
 3. Make "javad-ai/data" writable (755 or 775).
 4. Add ONE line to includes/footer.php, just before </body>:
      <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/javad-ai/widget.php'; ?>
 5. Open /javad-ai/admin/index.php as an admin and confirm settings.

COEXISTENCE WITH AN EXISTING OWL MODULE
 If the site already has a floating "owl" guide widget, you do NOT have to
 disable it to install this module. Use /javad-ai/admin/coexistence.php as an
 admin: it asks 4 questions, scans the real page, and returns a verdict.
 It changes nothing.

 Placement (put in javad-ai/config.local.php):
    define('JAVAD_SIDE', 'left');            // left | right
    define('JAVAD_LIFT_PX', 72);             // raise above the other widget
    define('JAVAD_Z_INDEX', 9998);
    define('JAVAD_SUPPRESS_SELECTORS', '#owl-widget'); // optional, this page only

 Rule of thumb:
   static guide        -> both can stay, separate the corners
   AI + staff only     -> both can stay
   AI + public         -> only ONE may stay

CONFIGURATION (server only, never commit)
 In javad-ai/config.local.php:
    define('JOMA_LLM_PROVIDER', 'chabokan');
    define('JOMA_AI_BASE_URL', 'https://ai.chabokan.net/v1');
    define('JOMA_AI_MODEL', '<model confirmed in the real test>');
    define('JOMA_AI_API_KEY', '<your key>');

 The model name is NOT guessed anywhere. Fill in the exact one that worked.

DISABLE / ROLLBACK
 - Panel: uncheck "enabled" -> Save. Immediate, breaks nothing.
 - Or set JAVAD_ENABLED=0.
 - Or remove the one footer.php line / delete the javad-ai folder.
 No database tables were created, so no migration rollback is needed.

TESTS (no network, no real data)
   node tools/php-wasm-driver.mjs javad-ai/tests/run.php
   node tools/php-wasm-driver.mjs javad-ai/tests/security.php
   node tools/php-wasm-driver.mjs javad-ai/tests/coexistence.php
   node tools/php-wasm-driver.mjs javad-ai/tests/owl.php

SAFETY NOTES
 - Redactor removes direct identifiers but is NOT full anonymization.
 - Crisis path uses a verified-number library, not free model generation.
 - JOMA exercise API is not connected; no fake connection is made.
 - Public therapeutic use stays OFF until clinical + legal sign-off.

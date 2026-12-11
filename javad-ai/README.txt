Javad AI — module for test.mirbolouki.com
==========================================

INSTALL (5 steps)
 1. Backup the whole site folder AND export the database.
 2. Upload this ZIP into the site root and Extract -> folder "javad-ai".
 3. Make "javad-ai/data" writable (755 or 775).
 4. Add ONE line to includes/footer.php, just before </body>:
      <?php require_once $_SERVER['DOCUMENT_ROOT'] . '/javad-ai/widget.php'; ?>
 5. Open /javad-ai/admin/index.php as an admin and confirm settings.

CONFIGURATION (server only, never commit)
 In panel/config.local.php:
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

SAFETY NOTES
 - Redactor removes direct identifiers but is NOT full anonymization.
 - Crisis path uses a verified-number library, not free model generation.
 - JOMA exercise API is not connected; no fake connection is made.
 - Public therapeutic use stays OFF until clinical + legal sign-off.

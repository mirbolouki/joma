<?php
/**
 * Javad AI — بارگذاری دروازه
 * ---------------------------------------------------------------------
 * تنها نقطه ورود. ترتیب بارگذاری مهم است: قراردادها پیش از Providerها.
 */

declare(strict_types=1);

require_once __DIR__ . '/http.php';
require_once __DIR__ . '/redactor/redactor.php';
require_once __DIR__ . '/contracts/request.php';
require_once __DIR__ . '/contracts/response.php';
require_once __DIR__ . '/contracts/provider.php';
require_once __DIR__ . '/normalizers/normalize.php';
require_once __DIR__ . '/config/gateway-config.php';
require_once __DIR__ . '/providers/openai-compatible.php';
require_once __DIR__ . '/providers/gemini.php';
require_once __DIR__ . '/providers/local.php';
require_once __DIR__ . '/providers/mock.php';
require_once __DIR__ . '/gateway/gateway.php';

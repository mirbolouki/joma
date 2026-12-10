/**
 * سرور پیش‌نمایش محلی روی PHP-WASM
 * ✅ فقط برای دیدن پنل در مرورگر؛ برای استقرار واقعی از هاست PHP استفاده کنید.
 * اجرا:  JOMA_PREVIEW=1 node tools/serve-preview.mjs
 */
import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';
import { loadNodeRuntime, useHostFilesystem } from '@php-wasm/node';
import { PHP, setPhpIniEntries } from '@php-wasm/universal';

const ROOT = path.resolve(process.argv[2] || 'panel');
const PORT = Number(process.env.PORT || 8080);
const BASE = process.env.JOMA_BASE_URL || '';
const DATA_DIR = process.env.JOMA_DATA_DIR || path.join(path.dirname(ROOT), '.preview-data');

const rt = await loadNodeRuntime('8.4', { emscriptenOptions: { processId: 4242 } });
const php = new PHP(rt);
useHostFilesystem(php);

// متغیرهای محیطی پیش‌نمایش (متغیرهای env به PHP نمی‌رسند → از auto_prepend استفاده می‌کنیم)
const bootFile = path.join(DATA_DIR, '_env.php');
fs.mkdirSync(DATA_DIR, { recursive: true });
{
  const vars = {
    JOMA_PREVIEW: '1',
    JOMA_DATA_DIR: DATA_DIR,
    JOMA_AI_MODE: process.env.JOMA_AI_MODE || 'offline',
    JOMA_AI_API_KEY: process.env.JOMA_AI_API_KEY || '',
    JOMA_AI_MODEL: process.env.JOMA_AI_MODEL || 'gpt-4o-mini',
    JOMA_SEO_ALLOW_FETCH: process.env.JOMA_SEO_ALLOW_FETCH || '0',
  };
  const phpVars = Object.entries(vars)
    .map(([k, v]) => `putenv(${JSON.stringify(k + '=' + v)}); $_ENV[${JSON.stringify(k)}] = ${JSON.stringify(v)}; $_SERVER[${JSON.stringify(k)}] = ${JSON.stringify(v)};`)
    .join("\n");
  fs.writeFileSync(bootFile, `<?php\n${phpVars}\n`);
}
await setPhpIniEntries(php, {
  auto_prepend_file: bootFile,
  'session.save_path': path.join(DATA_DIR, 'sessions'),
  display_errors: '1',
});

const MIME = {
  '.css': 'text/css; charset=utf-8', '.js': 'text/javascript; charset=utf-8',
  '.png': 'image/png', '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg', '.svg': 'image/svg+xml',
  '.ttf': 'font/ttf', '.woff2': 'font/woff2', '.ico': 'image/x-icon', '.json': 'application/json',
};

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url, 'http://localhost');
  let pathname = decodeURIComponent(url.pathname);
  if (BASE && pathname.startsWith(BASE)) pathname = pathname.slice(BASE.length) || '/';

  // فایل‌های ایستا
  const ext = path.extname(pathname).toLowerCase();
  if (ext && ext !== '.php') {
    const file = path.join(ROOT, pathname);
    if (file.startsWith(ROOT) && fs.existsSync(file) && fs.statSync(file).isFile()) {
      res.writeHead(200, { 'Content-Type': MIME[ext] || 'application/octet-stream' });
      fs.createReadStream(file).pipe(res);
      return;
    }
    res.writeHead(404);
    res.end('not found');
    return;
  }

  const script = pathname === '/' || pathname === ''
    ? 'index.php'
    : pathname.replace(/^\/+/, '');
  const phpFile = path.join(ROOT, script);
  if (!phpFile.startsWith(ROOT) || !fs.existsSync(phpFile)) {
    res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
    res.end('صفحه یافت نشد');
    return;
  }

  let body = '';
  const chunks = [];
  for await (const c of req) chunks.push(c);
  body = Buffer.concat(chunks).toString('utf8');

  const cookies = {};
  for (const part of String(req.headers.cookie || '').split(';')) {
    const i = part.indexOf('=');
    if (i > 0) cookies[part.slice(0, i).trim()] = part.slice(i + 1).trim();
  }

  const env = {
    REQUEST_METHOD: req.method,
    REQUEST_URI: req.url,
    QUERY_STRING: url.searchParams.toString(),
    SCRIPT_NAME: '/' + script,
    PHP_SELF: '/' + script,
    HTTP_HOST: req.headers.host || 'localhost',
    REMOTE_ADDR: '127.0.0.1',
    HTTPS: req.headers['x-forwarded-proto'] === 'https' ? 'on' : '',
    CONTENT_TYPE: req.headers['content-type'] || '',
    CONTENT_LENGTH: String(Buffer.byteLength(body)),
    HTTP_COOKIE: Object.entries(cookies).map(([k, v]) => `${k}=${v}`).join('; '),
    JOMA_PREVIEW: '1',
    JOMA_DATA_DIR: DATA_DIR,
    JOMA_BASE_URL: BASE,
  };

  try {
    const out = await php.run({
      scriptPath: phpFile,
      relativeUri: req.url,
      method: req.method,
      headers: {
        'content-type': req.headers['content-type'] || 'application/x-www-form-urlencoded',
        'cookie': req.headers.cookie || '',
        'host': req.headers.host || 'localhost',
      },
      body,
      env,
      $_SERVER: { HTTP_COOKIE: req.headers.cookie || '', HTTP_HOST: req.headers.host || 'localhost' },
    });
    const headers = {};
    for (const [k, v] of Object.entries(out.headers || {})) {
      if (['transfer-encoding', 'connection', 'content-length', 'set-cookie'].includes(k.toLowerCase())) continue;
      headers[k] = Array.isArray(v) ? v.join(', ') : v;
    }
    // کوکی نشست: شناسه واقعی نشست را از پاسخ PHP می‌خوانیم تا نشست پایدار بماند
    let sessionId = cookies['joma_studio_sid'] || '';
    const setCookieHeader = out.headers?.['set-cookie'];
    if (setCookieHeader) {
      for (const raw of [].concat(setCookieHeader)) {
        const m = /joma_studio_sid=([a-zA-Z0-9]+)/.exec(String(raw));
        if (m) sessionId = m[1];
      }
    }
    if (!sessionId) sessionId = crypto.randomBytes(16).toString('hex');
    headers['set-cookie'] = `joma_studio_sid=${sessionId}; Path=/; HttpOnly; SameSite=Lax`;
    res.writeHead(out.httpStatusCode || 200, headers);
    res.end(Buffer.from(out.bytes || []));
  } catch (e) {
    res.writeHead(500, { 'Content-Type': 'text/html; charset=utf-8' });
    res.end('<pre style="direction:ltr">' + String(e.message || e).slice(0, 4000) + '</pre>');
  }
});

server.listen(PORT, '0.0.0.0', () => {
  console.log(`JOMA Studio preview: http://0.0.0.0:${PORT}/  (root: ${ROOT})`);
});

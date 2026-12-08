<?php
/**
 * bench.php — автоматизированное измерение характеристик проекта «Фотоцентр» в разных средах выполнения.
 *
 * Для каждой среды скрипт запускает встроенный веб-сервер PHP (php -S) с заданными параметрами,
 * измеряет время запуска, время отклика страниц (первый и повторные запросы), время работы PHP-кода
 * и пиковую память PHP на запрос, память процесса сервера, затем останавливает сервер.
 *
 * Запуск в консоли:   chcp 65001
 *                     php bench.php <метка>        например:  php bench.php 12zakazov
 * Результат выводится на экран и сохраняется в файл bench_<метка>.txt рядом со скриптом.
 *
 * Перед запуском: в OpenServer должны работать MySQL и порт БД должен совпадать с db.php проекта.
 */

// ===================== НАСТРОЙКИ (меняются здесь) =====================
$CONFIG = [
    // Папка photocenter проекта (внутри неё лежат templates, static, JS)
    'docroot'  => getenv('BENCH_DOCROOT') ?: 'C:\OSPanel\domains\localhost\fixed/photocenter',
    // Тестовая учётная запись АДМИНИСТРАТОРА (нужна для замера admin.php)
    'email'    => getenv('BENCH_EMAIL') ?: 'margog642@gmail.com',
    'password' => getenv('BENCH_PASS')  ?: 'parol',
    'port'     => 8081,
    'runs'     => 10,   // число повторных замеров каждой страницы
    // Среды. 'php' - путь к php.exe нужной версии, 'flags' - параметры запуска.
    // Вариант 1 (две версии PHP): укажите в 'php' пути к php.exe разных версий из C:/OSPanel/modules/
    // Вариант 2 (режимы одной версии): OPcache выключен / включен (используется по умолчанию)
    'envs' => [
        ['name' => 'Среда 1', 'php' => PHP_BINARY, 'flags' => ['-d', 'opcache.enable=0', '-d', 'opcache.enable_cli=0']],
        ['name' => 'Среда 2', 'php' => PHP_BINARY, 'flags' => ['-d', 'opcache.enable=1', '-d', 'opcache.enable_cli=1']],
    ],
];
if (getenv('BENCH_ENVS')) { $CONFIG['envs'] = json_decode(getenv('BENCH_ENVS'), true); }
$PAGES = [
    'index.php'   => ['/templates/main_pages/index.php', false],
    'catalog.php' => ['/templates/main_pages/catalog.php', false],
    'about.php'   => ['/templates/main_pages/about.php', false],
    'admin.php'   => ['/templates/admin/admin.php', true],   // требует входа администратора
];
// ======================================================================

$label = $argv[1] ?? 'result';
$out = '';
function say($s = '') { global $out; $out .= $s . PHP_EOL; echo $s . PHP_EOL; }

// Вспомогательный файл: подключается к каждому запросу и добавляет в ответ заголовки с замерами
$probe = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'bench_probe.php';
file_put_contents($probe, <<<'PHP'
<?php
$GLOBALS['__bench_t0'] = hrtime(true);
ob_start();
register_shutdown_function(function () {
    if (headers_sent()) { return; }
    $ms  = (hrtime(true) - $GLOBALS['__bench_t0']) / 1e6;
    $mem = memory_get_peak_usage(false) / 1048576;
    $oc  = 'off';
    if (function_exists('opcache_get_status')) { $s = @opcache_get_status(false); if ($s && !empty($s['opcache_enabled'])) { $oc = 'on'; } }
    header('X-Exec-Ms: ' . round($ms, 3));
    header('X-Peak-Mem-MB: ' . round($mem, 3));
    header('X-PHP-Version: ' . PHP_VERSION);
    header('X-Opcache: ' . $oc);
});
PHP);

function http_req(string $method, string $url, ?string $body = null, string $cookie = ''): array {
    $headers = "Connection: close\r\n";
    if ($body !== null) { $headers .= "Content-Type: application/x-www-form-urlencoded\r\n"; }
    if ($cookie !== '') { $headers .= "Cookie: $cookie\r\n"; }
    $ctx = stream_context_create(['http' => ['method' => $method, 'header' => $headers, 'content' => $body ?? '',
        'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 30]]);
    $t = hrtime(true);
    $resp = @file_get_contents($url, false, $ctx);
    $ms = (hrtime(true) - $t) / 1e6;
    $h = ['status' => 0];
    foreach (($http_response_header ?? []) as $i => $line) {
        if ($i === 0 && preg_match('~\s(\d{3})\s~', $line . ' ', $m)) { $h['status'] = (int)$m[1]; continue; }
        if (strpos($line, ':') !== false) {
            [$k, $v] = explode(':', $line, 2); $k = strtolower(trim($k));
            if ($k === 'set-cookie') { $h['cookies'][] = trim(explode(';', $v)[0]); } else { $h[$k] = trim($v); }
        }
    }
    return [$h, $resp === false ? '' : $resp, $ms];
}

function proc_mem_mb(int $pid): float {
    if (DIRECTORY_SEPARATOR === '\\') {
        $o = (string)shell_exec('tasklist /FI "PID eq ' . $pid . '" /FO CSV /NH 2>NUL');
        if (preg_match_all('~"([^"]*)"~', $o, $m) && count($m[1]) >= 5) { return (float)preg_replace('~\D~', '', $m[1][4]) / 1024; }
        return 0.0;
    }
    $s = @file_get_contents("/proc/$pid/status");
    return ($s && preg_match('~VmRSS:\s+(\d+)\s*kB~', $s, $m)) ? $m[1] / 1024 : 0.0;
}

function stats(array $v): array { return ['avg' => array_sum($v) / count($v), 'min' => min($v), 'max' => max($v)]; }
function f($x, $d = 1) { return number_format($x, $d, ',', ''); }

$docroot = str_replace('\\', '/', $CONFIG['docroot']);
if (!is_dir($docroot . '/templates')) { say("ОШИБКА: не найдена папка проекта: $docroot (внутри должна быть папка templates)"); exit(1); }
$base = 'http://127.0.0.1:' . $CONFIG['port'];
$null = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
$summary = [];

say("Замер характеристик, метка: $label, дата: " . date('d.m.Y H:i:s'));
say("Папка проекта: $docroot");
say("Число повторных замеров каждой страницы: " . $CONFIG['runs']);
say(str_repeat('-', 78));

foreach ($CONFIG['envs'] as $env) {
    $cmd = array_merge([$env['php']], $env['flags'], ['-d', 'auto_prepend_file=' . $probe, '-S', '127.0.0.1:' . $CONFIG['port'], '-t', $docroot]);
    $t0 = hrtime(true);
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']], $pipes);
    if (!is_resource($proc)) { say("ОШИБКА: не удалось запустить " . $env['php']); continue; }
    $pid = proc_get_status($proc)['pid'];

    // ожидание готовности сервера
    $ready = false; $first = null;
    for ($i = 0; $i < 200; $i++) {
        [$h] = http_req('GET', $base . '/templates/main_pages/about.php');
        if ($h['status'] === 200) { $ready = true; $first = $h; break; }
        usleep(100000);
    }
    $startup = (hrtime(true) - $t0) / 1e6;
    if (!$ready) { say("ОШИБКА: сервер среды «{$env['name']}» не ответил за 20 с"); proc_terminate($proc); continue; }

    say("=== {$env['name']}: PHP " . ($first['x-php-version'] ?? '?') . ", OPcache: " . ($first['x-opcache'] ?? '?') . " ===");
    say("Время запуска сервера до готовности к ответу: " . f($startup, 0) . " мс");

    // вход администратора
    $cookie = '';
    [$lh] = http_req('POST', $base . '/templates/account/login.php',
        http_build_query(['action_login' => 1, 'email' => $CONFIG['email'], 'password' => $CONFIG['password']]));
    if ($lh['status'] === 302 && !empty($lh['cookies'])) { $cookie = implode('; ', $lh['cookies']); }
    else { say("ВНИМАНИЕ: вход администратора не выполнен (код {$lh['status']}), замер admin.php будет пропущен. Проверьте email и пароль в настройках."); }

    say(sprintf("%-14s %9s %9s %8s %8s %10s %10s %9s", 'Страница', 'Первый,мс', 'Средн.,мс', 'Мин.,мс', 'Макс.,мс', 'PHP ср.,мс', 'Память,МБ', 'Строк'));
    $peakProc = proc_mem_mb($pid);
    foreach ($PAGES as $name => [$path, $auth]) {
        if ($auth && $cookie === '') { say(sprintf("%-14s %s", $name, 'пропущено (нет входа)')); continue; }
        $ck = $auth ? $cookie : '';
        [$fh, $fb, $fms] = http_req('GET', $base . $path, null, $ck);          // первый (холодный) запрос
        if ($fh['status'] !== 200) { say(sprintf("%-14s код ответа %d - замер невозможен", $name, $fh['status'])); continue; }
        $times = []; $exec = []; $mem = [];
        for ($i = 0; $i < $CONFIG['runs']; $i++) {
            [$h, $b, $ms] = http_req('GET', $base . $path, null, $ck);
            $times[] = $ms; $exec[] = (float)($h['x-exec-ms'] ?? 0); $mem[] = (float)($h['x-peak-mem-mb'] ?? 0);
        }
        $rows = substr_count($fb, 'name="order_id"');
        $s = stats($times); $e = stats($exec);
        say(sprintf("%-14s %9s %9s %8s %8s %10s %10s %9s", $name, f($fms), f($s['avg']), f($s['min']), f($s['max']), f($e['avg'], 2), f(max($mem), 2), $auth ? $rows : '-'));
        $summary[$env['name']][$name] = ['first' => $fms, 'avg' => $s['avg'], 'min' => $s['min'], 'max' => $s['max'], 'exec' => $e['avg'], 'mem' => max($mem), 'runs' => $times];
        $peakProc = max($peakProc, proc_mem_mb($pid));
    }
    say("Память процесса сервера (php) после замеров: " . f($peakProc) . " МБ");
    say("Время откликов повторных запросов, мс (по страницам):");
    foreach (($summary[$env['name']] ?? []) as $name => $d) { say("  $name: " . implode('; ', array_map(fn($x) => f($x), $d['runs']))); }
    say(str_repeat('-', 78));
    $summary[$env['name']]['_startup'] = $startup; $summary[$env['name']]['_proc'] = $peakProc;
    proc_terminate($proc); proc_close($proc);
    usleep(500000);
}
file_put_contents(__DIR__ . DIRECTORY_SEPARATOR . 'bench_' . $label . '.txt', $out);
say("Результат сохранён в файл bench_$label.txt");

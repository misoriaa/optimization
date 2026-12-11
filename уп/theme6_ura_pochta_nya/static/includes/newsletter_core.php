<?php
function nl_config(): array {
    $root = realpath($_SERVER['DOCUMENT_ROOT']);
    $dir = dirname($root) . '/newsletter-private';
    $cfg = ['demo'=>true, 'base'=>'http://cf169318.tw1.ru', 'sender'=>'', 'operator'=>'Учебный проект фотолаборатории', 'contact'=>''];
    if (is_file($dir.'/config.php')) $cfg = array_replace($cfg, require $dir.'/config.php');
    $cfg['dir'] = $dir;
    return $cfg;
}
function nl_e(string $s): string {return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');}
function nl_session(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
    if (empty($_SESSION['nl_csrf'])) $_SESSION['nl_csrf'] = bin2hex(random_bytes(32));
}
function nl_validate(array $p, bool $demo): array {
    $name = trim(is_string($p['name'] ?? null) ? $p['name'] : '');
    $email = strtolower(trim(is_string($p['email'] ?? null) ? $p['email'] : ''));
    if (!preg_match('/^[\p{L}\p{M}][\p{L}\p{M} .\x{0027}-]{0,59}$/u', $name)) throw new InvalidArgumentException('Укажите корректное имя.');
    if (strlen($email)>254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Введите корректный E-mail.');
    if (($p['personal'] ?? '') !== '1' || ($p['advertising'] ?? '') !== '1') throw new InvalidArgumentException('Необходимо отметить оба согласия.');
    return [$name,$email];
}
function nl_update(array $cfg, callable $fn) {
    $dir=$cfg['dir'];
    if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) throw new RuntimeException();
    $real=realpath($dir); $root=realpath($_SERVER['DOCUMENT_ROOT']);
    if (!$real || !$root || $real===$root || str_starts_with($real,$root.DIRECTORY_SEPARATOR)) throw new RuntimeException();
    $lock=fopen($dir.'/subscribers.lock','c');
    if (!$lock || !flock($lock,LOCK_EX)) throw new RuntimeException();
    try {
        $path=$dir.($cfg['demo']?'/demo-subscribers.json':'/subscribers.json');
        $rows=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):[];
        $result=$fn($rows);
        $tmp=tempnam($dir,'nl-');
        if (!$tmp || file_put_contents($tmp,json_encode($rows,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR))===false) throw new RuntimeException();
        chmod($tmp,0600);
        if (!rename($tmp,$path)) { @unlink($tmp); throw new RuntimeException(); }
        return $result;
    } finally {flock($lock,LOCK_UN);fclose($lock);}
}
// Учебная база не хранит исходные имя и email. Ключ привязан к сессии.
function nl_key(array $cfg, string $email): string {
    return $cfg['demo'] ? hash_hmac('sha256', $email, $_SESSION['nl_csrf']) : hash('sha256', $email);
}
function nl_url(array $cfg,string $action,string $token): string {
    return rtrim($cfg['base'],'/').'/templates/main_pages/newsletter.php?action='.$action.'&token='.$token;
}
function nl_ready(array $cfg): bool {
    return $cfg['demo'] || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off' && str_starts_with($cfg['base'],'https://') && filter_var($cfg['sender'],FILTER_VALIDATE_EMAIL) && filter_var($cfg['contact'],FILTER_VALIDATE_EMAIL) && $cfg['operator']!=='Учебный проект фотолаборатории');
}

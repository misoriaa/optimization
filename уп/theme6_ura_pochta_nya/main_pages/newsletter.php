<?php
require_once __DIR__.'/../includes/newsletter_core.php'; nl_session(); $cfg=nl_config();
header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');
$action=is_string($_GET['action']??null)?$_GET['action']:'';
$token=is_string($_GET['token']??null)?$_GET['token']:'';
$heading='Подписка на письма';$message='';$links=[];$confirm=false;
try {
 if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['nl_csrf'],$_POST['csrf'])) throw new InvalidArgumentException('Обновите страницу и повторите попытку.');
    if (!nl_ready($cfg)) throw new RuntimeException();
    if (in_array($action,['confirm','unsubscribe'],true)) {
        if (!preg_match('/^[a-f0-9]{64}$/D',$token)) throw new InvalidArgumentException('Недействительная ссылка.');
        $hash=hash('sha256',$token);
        $ok=nl_update($cfg,function(&$rows)use($hash,$action){
            foreach($rows as &$row){
                if($action==='confirm'&&$row['status']==='pending'&&$row['expires']>=time()&&hash_equals($row['confirm_hash'],$hash)){
                    $row['status']='active';$row['confirmed_at']=gmdate('c');$row['confirm_hash']='';return true;}
                if($action==='unsubscribe'&&hash_equals($row['unsubscribe_hash'],$hash)){
                    $row['status']='unsubscribed';$row['unsubscribed_at']=gmdate('c');$row['confirm_hash']='';return true;}
            }return false;
        });
        if(!$ok)throw new InvalidArgumentException('Ссылка недействительна или уже использована.');
        $heading=$action==='confirm'?'Подписка подтверждена':'Вы отписались';
        $message=$cfg['demo'] ? ($action==='confirm'?'Тестовая подписка активирована. Владение адресом не проверялось.':'Тестовая подписка отключена.') : ($action==='confirm'?'Адрес подтверждён. Теперь подписка активна.':'Рассылка на этот адрес прекращена.');
    }else{
        [$name,$email]=nl_validate($_POST,$cfg['demo']);
        if(time()-($_SESSION['nl_last']??0)<15)throw new InvalidArgumentException('Повторите попытку через 15 секунд.');
        $_SESSION['nl_last']=time();$ct=bin2hex(random_bytes(32));$ut=bin2hex(random_bytes(32));
        $key=nl_key($cfg,$email);
        $added=nl_update($cfg,function(&$rows)use($name,$email,$ct,$ut,$key,$cfg){
            $old=$rows[$key]??null;
            if($old&&($old['status']==='active'||($old['status']==='pending'&&$old['expires']>=time())))return false;
            $rows[$key]=['status'=>'pending','consent_at'=>gmdate('c'),'personal_consent'=>true,'advertising_consent'=>true,'consent_version'=>'2026-12-11-v1','confirm_hash'=>hash('sha256',$ct),'unsubscribe_hash'=>hash('sha256',$ut),'expires'=>time()+86400];
            if (!$cfg['demo']) { $rows[$key]['name']=$name; $rows[$key]['email']=$email; }
            return true;
        });
        $heading='Проверьте подписку';$message='Если адрес можно подписать, необходимо подтвердить его по ссылке.';
        if($added){
            $url=nl_url($cfg,'confirm',$ct);$unsub=nl_url($cfg,'unsubscribe',$ut);
            if($cfg['demo']){$message='Заявка принята в тестовом режиме. Письмо не отправлено; имя и адрес не записаны в базу. Ниже ссылки для проверки подтверждения и отписки.';$links=['Подтвердить подписку (демо)'=>$url,'Отказаться (демо)'=>$unsub];}
            else{
                $subject='=?UTF-8?B?'.base64_encode('Подтвердите подписку').'?=';
                $body="Подтвердите подписку: $url\nЕсли не запрашивали, проигнорируйте письмо.\nОтказ: $unsub\n".$cfg['operator'];
                if(!mail($email,$subject,$body,['From'=>$cfg['sender'],'MIME-Version'=>'1.0','Content-Type'=>'text/plain; charset=UTF-8'])){
                    nl_update($cfg,function(&$rows)use($email,$ct){$k=hash('sha256',$email);if(isset($rows[$k])&&hash_equals($rows[$k]['confirm_hash'],hash('sha256',$ct)))unset($rows[$k]);});throw new RuntimeException();}
            }
        }
    }
 }elseif(in_array($action,['confirm','unsubscribe'],true)){
    if(!preg_match('/^[a-f0-9]{64}$/D',$token))throw new InvalidArgumentException('Недействительная ссылка.');
    $heading=$action==='confirm'?'Подтверждение подписки':'Отказ от рассылки';$message='Нажмите кнопку, чтобы подтвердить действие.';$confirm=true;
 }
}catch(InvalidArgumentException $e){http_response_code(400);$heading='Проверьте данные';$message=$e->getMessage();}
catch(Throwable $e){http_response_code(503);$heading='Подписка временно недоступна';$message='Проверьте настройку хранилища и отправителя.';}
?>
<!doctype html><html lang="ru"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= nl_e($heading) ?></title><link rel="stylesheet" href="/static/css/newsletter.css"><style>body{margin:0;background:#f1ece2}</style></head><body>
<?php if($action==='privacy'): ?>
<main class="nl-box"><h2>Согласие на обработку персональных данных</h2><p>Оператор: <?= nl_e($cfg['operator']) ?>. Цель: ведение подписки и подтверждение адреса. Данные: имя, E-mail, отметки и даты согласия, статус подписки, технические токены. Обработка: запись, хранение, уточнение, использование, удаление. Согласие действует до отзыва; после отписки данные удаляются в установленный законом срок, если нет иных оснований хранения.</p><p>Отзыв – по ссылке отказа в письме<?= $cfg['contact']?' или по адресу '.nl_e($cfg['contact']):'' ?>. <?= $cfg['demo']?'В тестовом режиме исходные имя и адрес не сохраняются в базе, но передаются серверу. Используйте только вымышленные данные.':'' ?></p><p>Версия согласия: 2026-12-11-v1.</p><a href="/templates/main_pages/newsletter.php">К форме</a></main>
<?php elseif(!$message): require __DIR__.'/../includes/newsletter_form.php'; else: ?>
<main class="nl-box"><h2><?= nl_e($heading) ?></h2><p><?= nl_e($message) ?></p>
<?php foreach($links as $label=>$url): ?><p><a href="<?= nl_e($url) ?>"><?= nl_e($label) ?></a></p><?php endforeach; ?>
<?php if($confirm): ?><form method="post"><input type="hidden" name="csrf" value="<?= nl_e($_SESSION['nl_csrf']) ?>"><button class="nl-button"><?= $action==='confirm'?'Подтвердить':'Отписаться' ?></button></form><?php endif; ?>
<p><a href="/templates/main_pages/newsletter.php">К форме подписки</a> · <a href="/">На главную</a></p></main>
<?php endif; ?></body></html>

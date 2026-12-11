<?php require_once __DIR__.'/newsletter_core.php'; nl_session(); $nlcfg=nl_config(); ?>
<section class="nl-box" id="newsletter" aria-labelledby="nl-title">
<h2 id="nl-title">Письма из фотолаборатории</h2>
<p>Советы по плёночной фотографии, новые статьи и предложения по печати и проявке. Не чаще одного письма в неделю, кроме подтверждения подписки.</p>
<?php if($nlcfg['demo']): ?><p class="nl-note">Используйте вымышленное имя и тестовый адрес: соединение HTTP не защищено.</p><?php endif; ?>
<form method="post" action="/templates/main_pages/newsletter.php" class="nl-form" id="nl-form">
<input type="hidden" name="csrf" value="<?= nl_e($_SESSION['nl_csrf']) ?>">
<label for="nl-name">Имя</label>
<input id="nl-name" name="name" type="text" autocomplete="given-name" maxlength="60" required placeholder="Ваше имя">
<label for="nl-email">E-mail</label>
<input id="nl-email" name="email" type="email" autocomplete="email" maxlength="254" required placeholder="name@example.com">
<label class="nl-check"><input type="checkbox" name="personal" value="1" required><span>Согласен на <a href="/templates/main_pages/newsletter.php?action=privacy" target="_blank" rel="noopener">обработку персональных данных</a>.</span></label>
<label class="nl-check"><input type="checkbox" name="advertising" value="1" required><span>Согласен получать информационные и рекламные письма по E-mail. Могу отписаться в любое время.</span></label>
<button type="submit" class="nl-button">Подписаться</button>
</form></section>
<script>
(() => {
 const form=document.getElementById('nl-form');
 const checks=form.querySelectorAll('input[type="checkbox"]');
 const button=form.querySelector('button');
 const sync=()=>{button.disabled=!Array.from(checks).every(c=>c.checked);};
 checks.forEach(c=>c.addEventListener('change',sync));sync();
})();
</script>

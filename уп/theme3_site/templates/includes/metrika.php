<?php
// Подключение Яндекс Метрики и отправка целей.
// ВАЖНО: замените номер ниже на номер своего счётчика (Метрика -> Настройка -> номер счётчика).
const METRIKA_ID = 12345678;

// Код счётчика: выводится внутри <head> страницы
function metrika_counter(): void {
    $id = METRIKA_ID;
    echo <<<HTML
    <!-- Yandex.Metrika counter -->
    <script type="text/javascript">
        (function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
        m[i].l=1*new Date();
        for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
        k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})
        (window, document, "script", "https://mc.yandex.ru/metrika/tag.js", "ym");
        ym($id, "init", {clickmap:true, trackLinks:true, accurateTrackBounce:true, webvisor:true});
    </script>
    <noscript><div><img src="https://mc.yandex.ru/watch/$id" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
    <!-- /Yandex.Metrika counter -->

HTML;
}

// Отправка достижения цели (JavaScript-событие), вызывается после успешного действия пользователя
function metrika_goal(string $goal): void {
    $id = METRIKA_ID;
    echo "<script>ym($id, 'reachGoal', '" . htmlspecialchars($goal, ENT_QUOTES) . "');</script>\n";
}

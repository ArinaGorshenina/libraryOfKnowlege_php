<?php
if (!$_SESSION['USER'] || $USER['role'] != 3) {
?>
    <div class="banner my100">
        <div class="container">
            <div class="banner_txt">
                <h1>Онлайн библиотека: ваш цифровой книжный мир</h1>
                <p class="banner_txt_desc">Откройте для себя безграничный мир знаний. Наша онлайн-библиотека
                    предоставляет доступ к миллионам книг, диссертаций, доступных в любое
                    время и в любом месте. Наслаждайтесь удобным чтением онлайн-курсов, выполняйте задания,
                    выкладывайте
                    свои курсы и редактируйте их вместе.</p>
                <div class="banner_txt_btns">
                    <? if ($_SESSION['USER'] && $USER['role'] != 3) { ?>
                        <a href="?page=catalog" class="btn banner_btn1">Начать читать бесплатно</a>
                    <? } elseif (!$_SESSION['USER']) { ?>
                        <a href="?page=auto" class="btn banner_btn1">Начать читать бесплатно</a>
                    <? } ?>
                    <a href="?page=home#about" class="btn banner_btn2">Узнать больше</a>
                </div>
            </div>
            <img src="assets/images/banner/banner.jpg" alt="banner">
        </div>
    </div>

    <div class="about my100" id="about">
        <div class="container">
            <h2>Обширная коллекция цифровых документов</h2>
            <div class="about_txt_box">
                <p class="about_txt">Наша онлайн-библиотека создана для того, чтобы сделать образование
                    доступным каждому человеку, независимо от возраста, географического положения и финансовых
                    возможностей.</p>
                <p class="about_txt">Мы собрали в одном месте тысячи обучающих материалов по различным
                    направлениям – от
                    программирования и маркетинга до искусственного интеллекта и цифрового дизайна. Наша миссия
                    – помочь
                    людям развивать свои навыки, осваивать новые профессии и достигать успеха в быстро
                    меняющемся мире.
                </p>
            </div>
            <div class="about_images">
                <img src="assets/images/about/1.jpg" alt="about" class="ab1">
                <img src="assets/images/about/2.jpg" alt="about" class="ab2">
                <img src="assets/images/about/3.jpg" alt="about" class="ab3">
            </div>
        </div>
    </div>

    <div class="popul my100">
        <div class="container">
            <h2>Обширная коллекция цифровых документов</h2>
            <p class="popul_desc">Исследуйте мир цифрового чтения с нашей подборкой ведущих онлайн-библиотек и
                сервисов,
                каждый из которых предлагает уникальные преимущества:</p>
            <div class="popul_cards">
                <div class="popul_card pd1">
                    <p class="popul_card_title">Национальная электронная <br>библиотека (НЭБ)</p>
                    <p class="popul_card_desc"> Крупнейший в России агрегатор цифровых копий книг, диссертаций и
                        архивных материалов.</p>
                </div>
                <div class="popul_card pd2">
                    <p class="popul_card_title">MyBook</p>
                    <p class="popul_card_desc">
                        Более 874 000 книг по подписке, а также обширная коллекция бесплатных классических
                        произведений.
                    </p>
                </div>
                <div class="popul_card pd3">
                    <p class="popul_card_title">Литрес</p>
                    <p class="popul_card_desc">
                        700 000+ электронных и аудиокниг, включая бесплатные разделы и новинки.</p>
                </div>
                <div class="popul_card pd4">
                    <p class="popul_card_title">RoyalLib</p>
                    <p class="popul_card_desc"> Предлагает бесплатное скачивание книг в 5 форматах и удобную
                        онлайн-читалку без регистрации.</p>
                </div>
                <div class="popul_card pd5">
                    <p class="popul_card_title">Project Gutenberg</p>
                    <p class="popul_card_desc">
                        Пионер цифровых библиотек, предлагает более 75 000 бесплатных электронных книг на
                        иностранных
                        языках.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="function my100">
        <div class="container">
            <h2>Удобство чтения и функционал сайта</h2>
            <p class="function_desc">Мы стремимся сделать ваше чтение максимально комфортным и приятным. Наша
                онлайн-читалка предлагает широкий набор продуманного функционала, чтобы вы могли наслаждаться
                процессом
                чтения с максимальным удобством.</p>
            <div class="function_txt_box">
                <div class="function_txt">
                    <ul>
                        <li><b>Соавторство:</b> Редактируйте книги как индивидуально, так и вместе с другими
                            людьми.
                        </li>
                        <li><b>Задания к каждой главе:</b> Записывайтесь на курсы, отправляйте свои ответы на
                            задания на
                            проверку учителям.</li>
                        <li><b>Синхронизация прогресса:</b> Ваш прогресс чтения автоматически синхронизируется
                            между
                            всеми устройствами, позволяя бесшовно переключаться между смартфоном, планшетом и
                            компьютером.</li>
                        <li><b>Обратная связь:</b> Авторы книги получают обратную связь, тем самым улучшая свой
                            контент.
                        </li>
                    </ul>
                </div>
                <img src="assets/images/function/fun.jpg" alt="function_txt">
            </div>
            <p class="function_desc">С нашей библиотекой ваша учеба станет по-настоящему продуктивной и
                эффективной.
                Независимо от того, готовитесь ли вы к экзаменам,
                осваиваете новую специальность или просто расширяете кругозор, наша платформа предлагает все
                необходимые
                ресурсы в одном удобном месте.</p>
        </div>
    </div>
<? } elseif ($USER['role'] == 3) {
    echo '<script>  document.location.href="?page=admin"</script>';
} else {
 include('error404.php');
} ?>
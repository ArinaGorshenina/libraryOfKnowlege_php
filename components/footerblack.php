<footer class="footer_black">

    <div class="container">
        <img src="assets/images/header/bib_logo_white.svg" alt="logo" class="logo">

        <nav class="footer_nav">
            <a href="?page=home#banner" class="f_nav_link white">Главная</a>
            <a href="?page=home#about" class="f_nav_link white">О нас</a>
            <? if (isset($_SESSION['USER'])) { ?>
                <a href="?page=catalog" class="f_nav_link white">Все книги</a>
            <? } ?>
        </nav>
    </div>
</footer>
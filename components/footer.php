 <footer>
            <hr>
            <div class="container">
              <img src="assets/images/header/bib_logo.svg" alt="logo" class="logo">
                <nav class="footer_nav">
                    <a href="?page=home#banner" class="f_nav_link">Главная</a>
                    <a href="?page=home#about" class="f_nav_link">О нас</a>
                      <? if (isset($_SESSION['USER'])) { ?>
                    <a href="?page=catalog" class="f_nav_link">Все книги</a>
                    <?}?>
                </nav>
            </div>
        </footer>
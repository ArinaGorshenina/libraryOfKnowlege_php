 <header>
     <div class="container" id="banner">
         <? if ($_GET['page'] == 'auto' || $_GET['page'] == 'reg') { ?>
             <img src="assets/images/header/bib_logo_white.svg" alt="logo" class="logo">
         <? } else { ?>
             <img src="assets/images/header/bib_logo.svg" alt="logo" class="logo">
         <? }
            ?>

         <div class="header_nav-btn">
             <? if ($USER['role'] != 3) { ?>
                 <nav class="header_nav">
                     <? if ($_GET['page'] == 'auto' || $_GET['page'] == 'reg') { ?>
                         <a href="?page=home#banner" class="h_nav_link white h_nav_link_whiteH">Главная</a>
                         <a href="?page=home#about" class="h_nav_link white h_nav_link_whiteH">О нас</a>
                         <? if (isset($_SESSION['USER'])) { ?>
                             <a href="?page=catalog" class="h_nav_link white h_nav_link_whiteH">Все книги</a>
                         <? }
                        } else { ?>
                         <a href="?page=home#banner" class="h_nav_link">Главная</a>
                         <a href="?page=home#about" class="h_nav_link">О нас</a>
                         <? if (isset($_SESSION['USER'])) { ?>
                             <a href="?page=catalog" class="h_nav_link">Все книги</a>
                     <? }
                        }
                        ?>
                 </nav>
             <? } ?>
             <? if (!isset($_SESSION['USER'])) { ?>
                 <? if ($_GET['page'] == 'auto' || $_GET['page'] == 'reg') { ?>
                     <a href="?page=auto" class="btn btn_white">Авторизация</a>
                 <? } else { ?>
                     <a href="?page=auto" class="btn">Авторизация</a>
             <? }
                }
                ?>
             <? if (isset($_SESSION['USER'])) {
                    if ($_GET['page'] == 'auto' || $_GET['page'] == 'reg') { ?>
                     <a href="?exit" class="btn btn_white">Выйти</a>
                 <? } else { ?>
                     <a href="?exit" class="btn ">Выйти</a>
             <? }
                } ?>
         </div>
     </div>
 </header>
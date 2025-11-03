  <div class="error-container-white my100">
      <div class="container">
          <div class="error-code error-code-white">404</div>
          <h1 class="error-message error-message-white">Страница не найдена</h1>
          <p class="error-desc error-desc-white">
              К сожалению, запрашиваемая вами страница не существует или была перемещена.<br>
              Но не переживайте — вы можете вернуться на главную и продолжить путешествие.
          </p>
          <?php

    if ($USER['role'] == 3) { ?>
          <a href="?page=admin" class="home-btn home-btn-white">Вернуться на главную</a>
          <?} else {?>
             <a href="?page=home" class="home-btn home-btn-white">Вернуться на главную</a>
         <? }?>
      </div>
  </div>
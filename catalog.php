<?php
if ($_SESSION['USER'] && $USER['role'] != 3) {
?>

    <!--   для авторов -->
    <? if (isset($_SESSION['USER'])) {
        if ($USER['role'] == 2) {
            // Обработка GET-запросов для публикации/снятия с публикации
            if (isset($_GET['action']) && isset($_GET['id'])) {
                $book_id = (int)$_GET['id'];
                if ($_GET['action'] === 'publish') {
                    $update_sql = "UPDATE books SET public = 1 WHERE id = ?";
                    $PDO->prepare($update_sql)->execute([$book_id]);    
                } elseif ($_GET['action'] === 'unpublish') {
                    $update_sql = "UPDATE books SET public = 0 WHERE id = ?";
                    $PDO->prepare($update_sql)->execute([$book_id]);         
                }
                header("Location: ?page=catalog"); 
                exit;
            }
    ?>
            <div class="mybooks my100" style="margin-bottom: 100px">
                <div class="container">
                    <div class="mybooks_box">
                        <h2>Мои книги</h2>
                        <a href="?page=addBook"><img src="assets/images/mybooks/add.png" alt="add"></a>
                    </div>
                    <div class="catalog-cards">
                        <? $sql = "SELECT 
            books.*,
            users.name AS author_name, 
            users.surname AS author_surname 
        FROM `books` 
        JOIN `users` ON books.user_id = users.id 
        WHERE books.user_id = '$user_id'";
                        $books = $PDO->query($sql)->fetchAll();
                        if ($books) {
                            foreach ($books as $product) {
                                $id = $product['id'];
                        ?>
                                <div class="catalog-card">
                                    <div class="cat_card_imgBox">
                                        <img src="<?= $product['image'] ?>" alt="book">
                                        <button
                                            type="button"
                                            class="share-icon"
                                            title="Поделиться"
                                            onclick="copyLink('<?= $product['link'] ?>')">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <circle cx="18" cy="5" r="3"></circle>
                                                <circle cx="6" cy="12" r="3"></circle>
                                                <circle cx="18" cy="19" r="3"></circle>
                                                <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                                                <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                                            </svg>
                                        </button>
                                    </div>
                                    <div class="cat_name_author_box">
                                        <h3 class="cat_name"><?= $product['title'] ?></h3>
                                        <p class="cat_author"><?= $product['author_name'] . ' ' . $product['author_surname'] ?></p>
                                    </div>
                                    <div class="kol_box">
                                        <p class="kol_title">Количество глав:</p>
                                        <?php
                                        $count_sql = "SELECT COUNT(*) as count FROM chapter WHERE book_id = ?";
                                        $count_stmt = $PDO->prepare($count_sql);
                                        $count_stmt->execute([$product['id']]);
                                        $count = $count_stmt->fetch();
                                        ?>
                                        <p class="kol_desc"><?= $count['count'] ?></p>
                                    </div>
                                    <a href="<?= $product['link'] ?>" class="cat_btn">Читать</a>
                                    <a href="?page=updateBook&id=<?= $id ?>" class="cat_btn">Редактировать</a>
                                    <a href="?page=catalog&action=<?= $product['public'] == 0 ? 'publish' : ($product['public'] == 1 ? 'unpublish' : 'unpublish') ?>&id=<?= $product['id'] ?>"
                                        class="cat_btn publish-btn">
                                        <?php
                                        if ($product['public'] == 2) {
                                            echo 'Снять с публикации';
                                        } elseif ($product['public'] == 1) {
                                            echo 'На рассмотрении (Снять)';
                                        } else {
                                            echo 'Опубликовать';
                                        }
                                        ?>
                                    </a>
                                </div>
                        <? }
                        } else {
                            echo '<p class="errorP">У вас нет книг.</p>';
                        } ?>
                    </div>
                </div>
            </div>

    <? }
    } 
if ($_SESSION['USER'] && $USER['role'] == 1) {
?>
    <!--  общий каталог -->
    <div class="catalog my100">
        <div class="container">
            <div class="search_box">
                <h2>Список литературы</h2>
                <div class="search_container">
                    <form class="search_form" name="search" method="post">
                        <input type="text" class="search_input" placeholder="Поиск книг, авторов..." name="name">
                        <button type="submit" class="search_button" name="search">
                            <svg class="search_icon" width="20" height="20" viewBox="0 0 24 24" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M21 21L15 15M17 10C17 13.866 13.866 17 10 17C6.13401 17 3 13.866 3 10C3 6.13401 6.13401 3 10 3C13.866 3 17 6.13401 17 10Z"
                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>

            <div class="catalog-cards">
                <?php
                // Начальный SQL-запрос
                $sql = "
        SELECT 
            books.*,
            users.name AS author_name, 
            users.surname AS author_surname 
        FROM `books` 
        JOIN `users` ON books.user_id = users.id 
        WHERE books.public = 2";

                $params = [];

                // Если идёт поиск
                if (isset($_POST['search']) && !empty($_POST['name'])) {
                    $text = trim($_POST['name']);
                    if (!empty($text)) {
                        // Поиск по названию книги ИЛИ по имени/фамилии автора
                        $sql .= " AND (
                        books.title LIKE ? 
                        OR users.name LIKE ? 
                        OR users.surname LIKE ?
                     )";
                        $searchParam = '%' . $text . '%';
                        $params = [$searchParam, $searchParam, $searchParam];
                    }
                }

                // Подготавливаем и выполняем запрос
                $stmt = $PDO->prepare($sql);
                $stmt->execute($params);
                $products = $stmt->fetchAll();

                if ($products) {
                    foreach ($products as $product) {
                        $count_stmt = $PDO->prepare("SELECT COUNT(*) as count FROM chapter WHERE book_id = ?");
                        $count_stmt->execute([$product['id']]);
                        $chapter_count = $count_stmt->fetch();
                ?>
                        <div class="catalog-card">
                            <div class="cat_card_imgBox">
                                <img src="<?= htmlspecialchars($product['image']) ?>" alt="book">
                            </div>
                            <div class="cat_name_author_box">
                                <h3 class="cat_name"><?= htmlspecialchars($product['title']) ?></h3>
                                <p class="cat_author">
                                    <?= htmlspecialchars($product['author_name'] . ' ' . $product['author_surname']) ?>
                                </p>
                            </div>
                            <div class="kol_box">
                                <p class="kol_title">Количество глав:</p>
                                <p class="kol_desc"><?= $chapter_count['count'] ?></p>
                            </div>
                            <a href="<?= htmlspecialchars($product['link']) ?>" class="cat_btn">Читать</a>
                        </div>
                <?php
                    }
                } else {
                    echo '<p class="errorP">Книги не найдены.</p>';
                }
                ?>
            </div>

        </div>
    </div>
    <?}?>
    <script>
        function copyLink(link) {
            // Создаём временный элемент для копирования
            const tempInput = document.createElement('input');
            tempInput.value = link;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand('copy'); // Устаревший, но работает везде
            document.body.removeChild(tempInput);

            // Показываем уведомление
            alert('Ссылка скопирована: ' + link);
        }
    </script>
<? } else {
    include('error404.php');
} ?>
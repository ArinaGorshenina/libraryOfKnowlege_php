<?php
if ($_SESSION['USER']) {
    if ($USER['role'] == 3) { ?>

        <?php
        // Обработка подтверждения книги (OK)
        if (isset($_GET['OK'])) {
            $id = (int)$_GET['OK'];

            $sql = "UPDATE `books` SET `public` = ? WHERE `id` = ?";
            $stmt = $PDO->prepare($sql);
            $stmt->execute([2, $id]);
            header("Location: ?page=admin");
            exit;
        }

        // Обработка отклонения книги (NO)
        if (isset($_GET['NO'])) {
            $id = (int)$_GET['NO'];

            $sql = "UPDATE `books` SET `public` = ? WHERE `id` = ?";
            $stmt = $PDO->prepare($sql);
            $stmt->execute([0, $id]);
            header("Location: ?page=admin");
            exit;
        }
        ?>

        <div class="catalog my100 admin">
            <div class="container">
                <div class="search_box">
                    <h2>Административная панель</h2>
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
        WHERE books.public =1";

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
                            $id = $product['id'];

                    ?>
                            <div class="catalog-card">
                                <div class="cat_card_imgBox">
                                    <img src="<?= htmlspecialchars($product['image']) ?>" alt="book">
                                </div>
                                <div class="cat_name_author_box">
                                    <h3 class="cat_name"><?= htmlspecialchars($product['title']) ?></h3>
                                    <p class="cat_author"><?= htmlspecialchars($product['author_name'] . ' ' . $product['author_surname']) ?></p>
                                    <p class="cat_author"><?= htmlspecialchars($product['description']) ?></p>
                                </div>
                                <a href="<?= $product['link'] ?>" class="cat_btn">Читать</a>
                                <a href="?page=admin&OK=<?= $id ?>" class="admin_btn">Принять</a>
                                <a href="?page=admin&NO=<?= $id ?>" class="admin_btn no">Отклонить</a>
                            </div>

                    <?php
                        }
                    } else {
                        echo '<p  class="errorP">Книги не найдены.</p>';
                    }
                    ?>
                </div>
            </div>
        </div>
<? } else {
        include('error404.php');
    }
} else {
    include('error404.php');
} ?>
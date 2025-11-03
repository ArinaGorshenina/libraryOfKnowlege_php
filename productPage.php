<?php
if ($_SESSION['USER'] ) {


    if (isset($_GET['access'])) {
        $book_id = $_GET['access'];
        $insertSql = "INSERT INTO `access_app` (`user_id`, `book_id`, `status`) VALUES ($user_id, $book_id, 1)";
        $stmt = $PDO->query($insertSql);
        echo "<script>document.location.href = '?page=productPage&id=$book_id';</script>";
    }
    if (isset($_GET['id'])) {
        $id = $_GET['id'];
        $sql = "SELECT 
                books.*,
                users.name AS author_name, 
                users.surname AS author_surname 
            FROM `books` 
            JOIN `users` ON books.user_id = users.id 
            WHERE books.id = $id";
        $result = $PDO->query($sql)->fetch();


?>
        <div class="product my100">
            <div class="container">
                <div class="product_box">
                    <img src="<?= $result['image'] ?>" alt="book">
                    <div class="product_inner">
                        <h3 class="product_title">
                            <?= $result['title'] ?>
                        </h3>
                        <p class="cat_author">
                            <?= $result['author_name'] . ' ' . $result['author_surname'] ?>
                        </p>
                        <div class="product_desc">
                            <?= $result['description'] ?>
                        </div>

                        <?php
                        $stmt = $PDO->prepare("SELECT status FROM access_app WHERE book_id = ? AND user_id = ?");
                        $stmt->execute([$id, $user_id]);
                        $access = $stmt->fetch();

                        $stmt = $PDO->prepare("SELECT status FROM public_app WHERE book_id = ?");
                        $stmt->execute([$id]);
                        $public_app = $stmt->fetch();

                        if ($USER['role'] == 1 && !$access &&  ($public_app && $public_app['status'] == 2)) { ?>
                            <a href="?page=productPage&access=<?= $result['id'] ?>"
                                class="cat_btn btn_product">
                                Получить доступ к книге
                            </a>
                        <? } ?>

                        <?php  ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
        // --- Обработка удаления главы ---
        if ($_SESSION['USER'] && $USER['role'] == 2 && isset($_GET['delete_chapter'])) {
            $chapter_id = intval($_GET['delete_chapter']);
            $book_id = intval($_GET['id'] ?? 0);


            $PDO->beginTransaction();

            // Удаляем сначала все секции этой главы
            $delete_sections = $PDO->prepare("DELETE FROM section WHERE chapter_id = ?");
            $delete_sections->execute([$chapter_id]);

            // Удаляем главу
            $delete_chapter = $PDO->prepare("DELETE FROM chapter WHERE id = ?");
            $delete_chapter->execute([$chapter_id]);

            $PDO->commit();

            // Перенаправляем обратно на страницу книги
            header("Location: ?page=productPage&id=" . $book_id);
            exit;
        }
        ?>

        <?php
        // Проверяем, имеет ли текущий пользователь право видеть главы
        $can_view_chapters = false;

        // 1. Проверка: пользователь — автор книги (админ)
        if ($USER['role'] == 2 && $result['user_id'] == $user_id) {
            $can_view_chapters = true;
        } else {
            // 2. Проверка: пользователь — читатель со статусом 2 (принят)
            $stmt = $PDO->prepare("SELECT status FROM access_app WHERE book_id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            $access = $stmt->fetch();

            if ($access && $access['status'] == 2 ) {
                $can_view_chapters = true;
            }
            if ( $public_app && $public_app['status'] == 1){
                $can_view_chapters = true;
            }
        }

        ?>
        <?php if ($can_view_chapters) { ?>
            <div class="product_chapter my100">
                <div class="container">
                    <div class="mybooks_box">
                        <h2>Все главы</h2>
                        <?php if ($_SESSION['USER'] && $USER['role'] == 2 &&  $result['user_id'] == $user_id) { ?>
                            <a href="?page=addChapter&id=<?= $id ?>"><img src="assets/images/mybooks/add.png" alt="add"></a>
                        <? } ?>
                    </div>
                    <div class="product_chapters">
                        <? $sql = "SELECT * FROM `chapter` WHERE `book_id` = ? ORDER BY `serial_number`";
                        $stmt = $PDO->prepare($sql);
                        $stmt->execute([$id]);
                        $chapters = $stmt->fetchAll();
                        if ($chapters) {
                            foreach ($chapters as $chapter) {
                                $chapter_id = $chapter['id'];
                        ?>
                                <div class="chapter">
                                    <a href="?page=chapter&id=<?= $chapter_id ?>">
                                        <p class="chapter_num"><?= htmlspecialchars($chapter['serial_number']) ?></p>
                                        <div class="chapter_box">
                                            <p class="chapter_name"><?= htmlspecialchars($chapter['name']) ?></p>
                                            <p class="chapter_desc"><?= htmlspecialchars($chapter['description']) ?></p>
                                        </div>
                                    </a>
                                    <?php if ($_SESSION['USER'] && $USER['role'] == 2 &&  $result['user_id'] == $user_id) { ?>
                                        <div class="chapter_actions">
                                            <a href="?page=updateChapter&id=<?= $chapter_id ?>"><img src="assets/images/productPage/edit.png"
                                                    alt="Редактировать"></a>
                                            <!-- Кнопка удаления — открывает модальное окно -->
                                            <a href="#" onclick="openDeleteModal(<?= $chapter['id'] ?>, '<?= addslashes($chapter['name']) ?>')">
                                                <img src="assets/images/productPage/bin.png" alt="Удалить главу">
                                            </a>
                                        </div>
                                    <? }  ?>
                                </div>
                        <? }
                        } else {
                            echo '<p class="errorP">Книга пока что не содержит глав.</p>';
                        } ?>
                    </div>
                </div>
            </div>
        <? }   ?>
        <?php

        // --- Обработка действий с заявками (принять, отклонить, удалить) ---
        if ($_SESSION['USER'] && $USER['role'] == 2 && $result['user_id'] == $user_id) {
            $action = $_GET['action'] ?? null;
            $app_id = $_GET['app_id'] ?? null;
            $id = $_GET['id'] ?? null;

            if ($action && $app_id && $id) {
                $app_id = (int)$app_id;
                $id = (int)$id;

                // Проверяем, что заявка действительно относится к этой книге и пользователю
                $checkStmt = $PDO->prepare("
            SELECT id FROM access_app 
            WHERE id = ? AND book_id = ?
        ");
                $checkStmt->execute([$app_id, $id]);
                $app = $checkStmt->fetch();

                if ($app) {
                    if ($action === 'accept') {
                        $PDO->prepare("UPDATE access_app SET status = 2 WHERE id = ?")->execute([$app_id]);
                    } elseif ($action === 'reject') {
                        $PDO->prepare("UPDATE access_app SET status = 3 WHERE id = ?")->execute([$app_id]); // 3 = отклонён
                    } elseif ($action === 'delete') {
                        $PDO->prepare("DELETE FROM `access_app` WHERE id = ?")->execute([$app_id]);
                    }
                }

                header("Location: ?page=productPage&id=$id");
                exit;
            }
        }
        ?>

        <?php
        // --- Блок: Читатели (только для автора) ---
        if ($_SESSION['USER'] && $USER['role'] == 2 && $result['user_id'] == $user_id) {
            // Получаем заявки на доступ
            $sql = "SELECT 
                        users.id AS us_id,
                        users.name,
                        users.surname,
                        access_app.status,
                        access_app.id AS app_id
                    FROM `access_app`
                    JOIN `users` ON access_app.user_id = users.id
                    WHERE access_app.book_id = $id
                      AND access_app.status IN (1, 2)
                    ORDER BY access_app.status, access_app.id DESC";

            $readers = $PDO->query($sql)->fetchAll();
        ?>
            <div class="request my100">
                <div class="container">
                    <h2>Читатели</h2>
                    <div class="requests-list" id="requests-list">
                        <?php if (empty($readers)): ?>
                            <p style="padding: 30px;" class="errorP">Нет заявок на доступ к этой книге.</p>
                        <?php else: ?>
                            <?php foreach ($readers as $reader): ?>
                                <div class="request-item">
                                    <p class="reader-name">
                                        <?= htmlspecialchars($reader['name'] . ' ' . $reader['surname']) ?>
                                    </p>
                                    <div class="actions">
                                        <?php if ($reader['status'] == 1): ?>
                                            <!-- На рассмотрении -->
                                            <a href="?page=productPage&id=<?= $id ?>&action=accept&app_id=<?= $reader['app_id'] ?>"
                                                class="cat_btn">Принять</a>
                                            <a href="?page=productPage&id=<?= $id ?>&action=reject&app_id=<?= $reader['app_id'] ?>"
                                                class="cat_btn">Отклонить</a>
                                        <?php elseif ($reader['status'] == 2): ?>
                                            <!-- Принятый читатель -->
                                            <a href="?page=productPage&id=<?= $id ?>&action=delete&app_id=<?= $reader['app_id'] ?>"
                                                class="cat_btn no">Удалить</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php } ?>

        <?php
        // --- Блок: Комментарии ---
        // Обработка добавления комментария
        if ($_SESSION['USER'] && isset($_POST['action']) && $_POST['action'] === 'add_comment') {
            $text = trim($_POST['text']);
            $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;

            if (!empty($text)) {
                $insert = $PDO->prepare("INSERT INTO comments (book_id, user_id, parent_id, text) VALUES (?, ?, ?, ?)");
                $insert->execute([$id, $user_id, $parent_id, $text]);
            }

            header("Location: ?page=productPage&id=" . $id);
            exit;
        }

        // Загрузка комментариев
        $sql = "SELECT 
                    c.id, c.user_id, c.parent_id, c.text, c.created_at,
                    u.name, u.surname, u.role
                FROM comments c
                JOIN users u ON c.user_id = u.id
                WHERE c.book_id = ?
                ORDER BY c.created_at ASC";

        $stmt = $PDO->prepare($sql);
        $stmt->execute([$id]);
        $all_comments = $stmt->fetchAll();

        $replies = [];
        foreach ($all_comments as $comment) {
            $replies[$comment['parent_id']][] = $comment;
        }
        ?>

        <div class="feedback my100">
            <div class="container">
                <h2>Комментарии</h2>

                <?php
                // --- Объявляем функцию ОДИН раз, ВНЕ цикла ---
                function renderComment($comment, $replies, $level = 1, $maxLevel = 5)
                {
                    if ($level > $maxLevel) return;

                    $user_name = htmlspecialchars($comment['name'] . ' ' . $comment['surname']);
                    $is_author = $comment['role'] == 2;
                ?>
                    <div class="comment <?= $level > 1 ? 'reply' : '' ?>">
                        <div class="comment-content">
                            <div class="comment-header">
                                <strong class="comment-author">
                                    <?= $user_name ?> <?= $is_author ? '(автор)' : '' ?>
                                </strong>
                                <span class="comment-date">
                                    <?= date('d.m.Y, H:i', strtotime($comment['created_at'])) ?>
                                </span>
                            </div>
                            <p class="comment-text"><?= nl2br(htmlspecialchars($comment['text'])) ?></p>
                            <button class="comment-reply" onclick="toggleReply(this)">Ответить</button>

                            <div class="reply-form-container" style="display: none; margin-top: 10px;">
                                <textarea placeholder="Напишите ваш ответ..." rows="2"
                                    style="width: 100%; padding: 8px; border-radius: 6px; border: 1px solid #ddd; font-size: 14px;"></textarea>
                                <div style="margin-top: 8px;">
                                    <button class="btn-reply-submit"
                                        onclick="submitReply(this, <?= $comment['id'] ?>)">Отправить</button>
                                    <button class="btn-reply-cancel" onclick="toggleReply(this)">Отмена</button>
                                </div>
                            </div>

                            <?php if (!empty($replies[$comment['id']])): ?>
                                <div class="comment-reply-box">
                                    <?php foreach ($replies[$comment['id']] as $reply): ?>
                                        <?php renderComment($reply, $replies, $level + 1, $maxLevel); ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php
                }
                ?>

                <!-- Список комментариев -->
                <div class="comments-list">
                    <?php if (empty($replies[null])): ?>
                        <p class="errorP">Пока нет комментариев. Будьте первым!</p>
                    <?php else: ?>
                        <?php foreach ($replies[null] as $comment): ?>
                            <?php renderComment($comment, $replies); ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Форма добавления комментария -->
                <?php if ($_SESSION['USER']): ?>
                    <div class="comment-form">
                        <h3>Оставить комментарий</h3>
                        <form id="main-comment-form" onsubmit="submitMainComment(event)">
                            <textarea id="main-comment-text" placeholder="Напишите ваш комментарий..." rows="5"></textarea>
                            <button type="submit" class="btn-submit">Отправить</button>
                        </form>
                    </div>
                <?php else: ?>
                    <p class="comment-form">Чтобы оставить комментарий, <a href="?page=login">войдите</a> в аккаунт.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Модальное окно подтверждения удаления главы -->
        <div id="deleteModal" class="modal-overlay" style="display: none;">
            <div class="modal">
                <div class="modal-content">
                    <h3>Удалить главу?</h3>
                    <p>Вы уверены, что хотите удалить главу <br><strong id="modal-chapter-name"></strong>?<br>Это
                        действие нельзя отменить.</p>
                    <div class="modal-actions">
                        <a href="#" id="confirm-delete-btn" class="btn-danger">Удалить</a>
                        <button type="button" class="btn-secondary" onclick="closeDeleteModal()">Отмена</button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            // Открыть модальное окно
            function openDeleteModal(chapterId, chapterName) {
                document.getElementById('modal-chapter-name').textContent = chapterName;

                const currentUrl = new URL(window.location.href);
                const bookId = currentUrl.searchParams.get('id');
                document.getElementById('confirm-delete-btn').href =
                    `?page=productPage&id=${bookId}&delete_chapter=${chapterId}`;

                document.getElementById('deleteModal').style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }

            // Закрыть модальное окно
            function closeDeleteModal() {
                document.getElementById('deleteModal').style.display = 'none';
                document.body.style.overflow = '';
            }

            // Закрытие по клику на фон
            document.getElementById('deleteModal')?.addEventListener('click', function(e) {
                if (e.target === this) {
                    closeDeleteModal();
                }
            });

            // --- Комментарии: JS ---
            function toggleReply(button) {
                const form = button.closest('.comment-content').querySelector('.reply-form-container');
                form.style.display = form.style.display === 'none' ? 'block' : 'none';
            }

            function submitMainComment(e) {
                e.preventDefault();
                const text = document.getElementById('main-comment-text').value.trim();
                if (!text) return alert("Введите текст комментария!");
                sendComment(text, null);
            }

            function submitReply(button, parentId) {
                const textarea = button.closest('.reply-form-container').querySelector('textarea');
                const text = textarea.value.trim();
                if (!text) return alert("Введите текст ответа!");
                sendComment(text, parentId);
            }

            function sendComment(text, parent_id) {
                fetch('', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: new URLSearchParams({
                            action: 'add_comment',
                            book_id: <?= $id ?>,
                            text: text,
                            parent_id: parent_id || ''
                        })
                    })
                    .then(() => location.reload())
                    .catch(err => {
                        alert("Ошибка при отправке комментария.");
                        console.error(err);
                    });
            }
        </script>
<?php
    }
} else {
    include('error404.php');
}
?>
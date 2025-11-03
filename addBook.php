<?php
if ($_SESSION['USER']) {
    if ($USER['role'] == 2) { ?>

        <?php
        if (isset($_POST['addbook'])) {
            $name = $_POST['name'];
            $description = $_POST['description'];
            $public_status = $_POST['public_status'] ?? 2;

            // Обработка изображения
            if (empty($_FILES['image']['name'])) {
                $image = 'assets/images/add/none/none.svg';
            } else {
                $image = 'assets/images/add/' . time() . $_FILES['image']['name'];
                move_uploaded_file($_FILES['image']['tmp_name'], $image);
            }

            $flag = true;
            $errors = [
                '<p class="errorP">*Введите данные</p>',
                 '<p class="errorP">*Выберите тип доступа</p>'
            ];
        }
        ?>
        <div class="add">
            <div class="container">
                <h2>Создать книгу</h2>
                <form class="form add_form" name="addbook" method="post" enctype="multipart/form-data">
                    <input type="file" name="image">
                    <input type="text" name="name" placeholder="Введите название книги" class="input_background" maxlength="30">
                    <?php if (isset($_POST['addbook'])) {
                        if (empty($name)) {
                            $flag = false;
                            echo $errors[0];
                        }
                    } ?>
                    <textarea name="description" placeholder="Введите описание книги" class="add_textarea" maxlength="500"></textarea>
                    <?php if (isset($_POST['addbook'])) {
                        if (empty($description)) {
                            $flag = false;
                            echo $errors[0];
                        }
                    } ?>
                    <!-- Радиокнопки: публичная / непубличная -->
                    <div class="radio-group" style="margin: 5px 0;">
                        <label>
                            <input type="radio" name="public_status" value="1"
                                <?= (isset($_POST['public_status']) && $_POST['public_status'] == '1') ? 'checked' : '' ?>>
                            <p>Публичная книга</p>
                        </label>
                        <label>
                            <input type="radio" name="public_status" value="2"
                                <?= (isset($_POST['public_status']) && $_POST['public_status'] == '2') ? 'checked' : '' ?>>
                            <p> Непубличная книга</p>
                        </label>

                    </div>
                    <?php if (isset($_POST['addbook'])): ?>
                        <?php if (!isset($_POST['public_status']) || !in_array($_POST['public_status'], ['1', '2'])): 
                               $flag = false;
                            echo $errors[1];
                       endif; 
                 endif; ?>
                    <button name="addbook" class="btn_avtoreg_Hcolor" type="submit">Создать</button>
                </form>
            </div>
        </div>

<?php
        // === Обработка формы после валидации ===
        if (isset($_POST['addbook']) && $flag) {
            // Вставляем книгу
            $sql = "INSERT INTO `books` (`title`, `description`, `user_id`, `public`, `link`, `image`) 
                    VALUES (?, ?, ?, 0, ?, ?)";
            $stmt = $PDO->prepare($sql);
            $stmt->execute([$name, $description, $user_id, '', $image]);

            if ($stmt) {
                $book_id = $PDO->lastInsertId();

                // Генерируем ссылку
                $link = "http://libraryofknowlege/?page=productPage&id=" . $book_id;
                $updateSql = "UPDATE `books` SET `link` = ? WHERE `id` = ?";
                $updateStmt = $PDO->prepare($updateSql);
                $updateStmt->execute([$link, $book_id]);

                $insertPublic = "INSERT INTO `public_app` (`book_id`, `status`) VALUES (?, ?)";
                $stmtPublic = $PDO->prepare($insertPublic);
                $stmtPublic->execute([$book_id, $public_status]);

                // Перенаправление
                echo '<script>document.location.href="?page=catalog"</script>';
            }
        }
    } else {
        include('error404.php');
    }
} else {
    include('error404.php');
}
?>
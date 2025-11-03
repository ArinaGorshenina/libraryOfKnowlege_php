<?php
if ($_SESSION['USER']) {
    if ($USER['role'] == 2) { ?>


        <?php if (isset($_GET['id'])) {
            $id = $_GET['id'];
            $stmt = $PDO->prepare("SELECT * FROM `books` WHERE `id` = ?");
            $stmt->execute([$id]);
            $products = $stmt->fetch(PDO::FETCH_ASSOC);
            $old_image = $products['image'];
            $public = $products['public'];
            $link = $products['link'];

            $stmtStatus = $PDO->prepare("SELECT `status` FROM `public_app` WHERE `book_id` = ?");
            $stmtStatus->execute([$id]);
            $public_app = $stmtStatus->fetch(PDO::FETCH_ASSOC);
            $current_status = $public_app['status'] ?? 2;
        }
        if (isset($_POST['updatebook'])) {
            $name = $_POST['name'];
            $description = $_POST['description'];
            $public_status = $_POST['public_status'];

            if (empty($_FILES['image']['name'])) {
                $image = $old_image;
            } else {
                $image = 'assets/images/add/' . time() . $_FILES['image']['name'];
                move_uploaded_file($_FILES['image']['tmp_name'], $image);
            }

            $flag = true;
            $errors = [
                '<p class="errorP">*Введите данные</p>'
            ];
        }
        ?>
        <div class="add">
            <div class="container">
                <h2>Редактировать книгу</h2>
                <form class="form add_form" name="updatebook" method="post" enctype="multipart/form-data">
                    <input type="file" name="image">
                    <input type="text" name="name" placeholder="Введите название книги" class="input_background" maxlength="30"
                        value="<?= $products['title'] ?>">
                    <?php if (isset($_POST['updatebook'])) {
                        if (empty($name)) {
                            $flag = false;
                            echo $errors[0];
                        }
                    } ?>
                    <textarea name="description" placeholder="Введите описание книги" class="add_textarea" maxlength="500"><?= $products['description'] ?></textarea>
                    <?php if (isset($_POST['updatebook'])) {
                        if (empty($description)) {
                            $flag = false;
                            echo $errors[0];
                        }
                    } ?>
                    <!-- Радиокнопки: публичная / непубличная -->
                    <div class="radio-group" style="margin: 5px 0;">
                        <label>
                            <input type="radio" name="public_status" value="1"

                                <?= ($current_status == 1) ? 'checked' : '' ?>>
                            <p>Публичная книга</p>
                        </label>
                        <label>
                            <input type="radio" name="public_status" value="2"
                                <?= ($current_status == 2) ? 'checked' : '' ?>>
                            <p> Непубличная книга</p>
                        </label>

                    </div>
                    <?php if (isset($_POST['updatebook']) && !in_array($_POST['public_status'] ?? '', ['1', '2'])): ?>
                        <p class="errorP">*Выберите тип доступа</p>
                    <?php endif; ?>
                    <button name="updatebook" class="btn_avtoreg_Hcolor" type="submit">Редактировать</button>
                </form>
            </div>
        </div>

<?php
        if (isset($_POST['updatebook'])) {
            if ($flag) {
                $sql = "UPDATE `books` 
                        SET `title` = ?, `description` = ?, `user_id` = ?, `public` = ?, `link` = ?, `image` = ? 
                        WHERE `id` = ? AND `user_id` = ?";

                $stmt = $PDO->prepare($sql);
                $result = $stmt->execute([
                    $name,
                    $description,
                    $user_id,
                    $public,
                    $link,
                    $image,
                    $id,
                    $user_id
                ]);

                $stmtPublic = $PDO->prepare("UPDATE `public_app` SET `status` = ? WHERE `book_id` = ?");
                $stmtPublic->execute([(int)$public_status, $id]);


                echo '<script>document.location.href="?page=catalog"</script>';
                exit;
            }
        }
    } else {
        include('error404.php');
    }
} else {
    include('error404.php');
}
?>
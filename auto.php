<? if (!$_SESSION['USER']) {

    if (isset($_POST['auto'])) {
        $name = $_POST['name'];
        $surname = $_POST['surname'];
        $email =  $_POST['email'];
        $password =  $_POST['password'];
        $passwordR =  $_POST['passwordR'];
        $flag = true;
        $errors = [
            '<p class="error" style="
    color: #D8D0C3;
    font-size: 16px;
">*Введите данные</p>',
            '<p class="error" style="
    color: #D8D0C3;
    font-size: 16px;
">*Вы не зарегистрированы</p>',
            '<p class="error" style="
    color: #D8D0C3;
    font-size: 16px;
">*Неверный пароль или почта</p>'
        ];
    }
?>
    <div class="auto">
        <div class="container ">
            <h2 class="h2_white">Авторизация</h2>
            <form class="form" method="post" name="auto">
                <input maxlength="30" class="input_background" type="email" name="email" placeholder="Введите email">
                <?
                if (isset($_POST['auto'])) {
                    if (empty($email)) {
                        $flag = false;
                        echo $errors[0];
                    } else {
                        $sql = "SELECT * FROM `users` WHERE `email` = :email";
                        $stmt = $PDO->prepare($sql);
                        $stmt->execute([':email' => $email]);
                        $user = $stmt->fetch();

                        if (!$user) {
                            $flag = false;
                            echo $errors[1]; // Пользователь не найден
                        }
                    }
                }
                ?>
                <input type="password" name="password" placeholder="Введите пароль" class="input_background" maxlength="30">
                <?
                if (isset($_POST['auto'])) {
                    if (empty($password)) {
                        $flag = false;
                        echo $errors[0];
                    } else {
                        $sql = "SELECT * FROM `users` WHERE `email` = '$email'";
                        $res = $PDO->query($sql)->fetch();
                        if (!password_verify($password, $res['password'])) {
                            $flag = false;
                            echo $errors[2];
                        }
                    }
                }
                ?>
                <button name="auto" class="btn_avtoreg" type="submit">Войти</button>
            </form>
            <p class="auto_desc">Нет аккаунта? <a href="?page=reg" class="span_reg">Зарегистрируйтесь</a></p>
        </div>
    </div>

<?
    if (isset($_POST['auto'])) {
        if ($flag) {
            $_SESSION['USER'] = $res['id'];
             echo '<script>  document.location.href="?page=home"</script>';
        }
    }
} else {
    include('error404black.php');
} ?>
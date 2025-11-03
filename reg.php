<? if (!$_SESSION['USER']) {

    if (isset($_POST['reg'])) {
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
">*Вы уже зарегистрированы</p>',
            '<p class="error" style="
    color: #D8D0C3;
    font-size: 16px;
">*Неверный формат</p>',
            '<p class="error" style="
    color: #D8D0C3;
    font-size: 16px;
">*Не менее 8 символов</p>',
            '<p class="error" style="
    color: #D8D0C3;
    font-size: 16px;
">*Пароли не совпадают</p>'
        ];
    }
?>
    <div class="auto">
        <div class="container ">
            <h2 class="h2_white">Регистрация</h2>
            <form class="form" name="reg" method="post">
                <input maxlength="30" class="input_background" type="text" name="name" placeholder="Введите имя" pattern="[A-Za-zА-Яа-яЁё\s\-]+"
                    title="Имя должно состоять из кириллицы/латиницы, возможен пробел и '-'" value="<? if (isset($_POST['reg'])) {
                                                                                                        echo $name;
                                                                                                    } ?>">
                <? if (isset($_POST['reg'])) {
                    if (empty($name)) {
                        $flag = false;
                        echo  $errors[0];
                    }
                } ?>
                <input maxlength="30" class="input_background" type="text" name="surname" placeholder="Введите фамилию" pattern="[A-Za-zА-Яа-яЁё\s\-]+"
                    title="Фамилия должна состоять из кириллицы/латиницы, возможен пробел и '-'" value="<? if (isset($_POST['reg'])) {
                                                                                                            echo $surname;
                                                                                                        } ?>">
                <? if (isset($_POST['reg'])) {
                    if (empty($name)) {
                        $flag = false;
                        echo  $errors[0];
                    }
                } ?>
                <input maxlength="30" class="input_background" type="email" name="email" placeholder="Введите email" value="<? if (isset($_POST['reg'])) {
                                                                                                                                echo $email;
                                                                                                                            } ?>">
                <?
                if (isset($_POST['reg'])) {
                    if (empty($email)) {
                        $flag = false;
                        echo $errors[0];
                    } else if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $flag = false;
                        echo $errors[2];
                    } else {
                        $sql = "SELECT * FROM `users` WHERE `email` = '$email'";
                        $result = $PDO->query($sql)->fetchColumn();
                        if ($result != 0) {
                            $flag = false;
                            echo $errors[1];
                        }
                    }
                }
                ?>
                <input maxlength="30" class="input_background" type="password" name="password" placeholder="Введите пароль">
                <?
                if (isset($_POST['reg'])) {
                    if (empty($password)) {
                        $flag = false;
                        echo $errors[0];
                    } else if (strlen($password) < 8) {
                        $flag = false;
                        echo $errors[3];
                    }
                }
                ?>
                <input maxlength="30" class="input_background" type="password" name="passwordR" placeholder="Повторите пароль">
                <?
                if (isset($_POST['reg'])) {
                    if (empty($password)) {
                        $flag = false;
                        echo $errors[0];
                    } else if ($password != $passwordR) {
                        $flag = false;
                        echo $errors[4];
                    }
                }
                ?>
 <div class="reg_box_btns">
   <button name="reg" class="btn_avtoreg" type="submit" value="reader">Зарегистрироваться, как читатель</button>
<button name="reg" class="btn_avtoreg_autor" type="submit" value="author">Зарегистрироваться, как автор</button>
</div>
            
            </form>
            <p class="auto_desc">Уже есть аккаунт? <a href="?page=auto" class="span_reg">Войти</a></p>
        </div>
    </div>
    <?
if (isset($_POST['reg'])) {
   if ($flag) {
            $password = password_hash($password, PASSWORD_DEFAULT);
            $role = ($_POST['reg'] === 'author') ? 2 : 1;
            $stmt = $PDO->prepare("INSERT INTO `users` (`name`, `surname`, `email`, `password`, `role`) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $surname, $email, $password, $role]);
            echo '<script>document.location.href="?page=auto"</script>';
            exit();
        }
}
 } else {
     include('error404black.php');
} ?>
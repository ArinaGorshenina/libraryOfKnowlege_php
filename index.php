<?php
include('connect/connect.php');
include('connect/session.php');
?>
<!DOCTYPE html>
<html lang="en">

<?php
include('components/head.php');
?>

<body>
    <div class="wrapper">
        <?php
        include('components/header.php');
        ?>

        <main>
            <?php
            if (isset($_GET['page'])) {
                $page = $_GET['page'] . '.php';

                if (file_exists($page)) {
                    include($page);
                } else {
                    include('error404.php');
                }
            } else {
                include('home.php');
            }
            ?>
        </main>
           <? if ($_GET['page']=='auto'||$_GET['page']=='reg') { ?>
        <?php include('components/footerblack.php'); ?>
            <? } else { ?>
   <?php include('components/footer.php'); ?>
                      <? }
            ?>
       
    </div>
</body>

</html>
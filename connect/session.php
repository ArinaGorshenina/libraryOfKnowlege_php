<? session_start();
if (isset($_SESSION['USER'])) {
    $id = $_SESSION['USER'];
    $sql = "SELECT * FROM `users` WHERE `id` = ?";
    $stmt = $PDO->prepare($sql);
    $stmt->execute([(int)$id]);
    $USER = $stmt->fetch(PDO::FETCH_ASSOC);
    $user_id = $USER['id'];
}

if (isset($_GET['exit'])) {
    unset($_SESSION['USER']);
    echo '<script>  document.location.href="?page=auto"</script>';
}

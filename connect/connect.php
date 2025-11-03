<?php

try {
    $PDO = new PDO("mysql:host=localhost;dbname=libraryofknowlege","root","");
} catch (PDOException $e) {
    echo($e);
}
?>
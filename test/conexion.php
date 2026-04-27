<?php
try {
    $pdo = new PDO('mysql:host=localhost;dbname=u274804667_test', 'u274804667_develop_master', 'iJO[5|5g,4kr8(/Y5~&');
} catch (PDOException $e) {
    print "¡Error!: " . $e->getMessage() . "<br/>";
    die();
}
?>
<?php
try {
    $pdo = new PDO('mysql:host=localhost; dbname=u274804667_dbnatureamx', 'u274804667_dev_master', 'aPw7GhS7Y5&1');
} catch (PDOException $e) {
    print "¡Error!: " . $e->getMessage() . "<br/>";
    die();
}
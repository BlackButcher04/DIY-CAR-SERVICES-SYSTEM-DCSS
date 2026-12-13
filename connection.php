<?php
    $servername = "localhost";
    $userdb = "root";
    $passdb = "root";
    $namedb = "dcss";

    //create conn
    $conn = mysqli_connect($servername, $userdb, $passdb, $namedb);

    //check conn
    if(!$conn){
        die("Connection failed: " . mysqli_connect_error());
    }
?>
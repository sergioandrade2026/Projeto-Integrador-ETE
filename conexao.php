<?php
try {
 $host=getenv('DB_HOST') ?: 'db'; $port=getenv('DB_PORT') ?: '3306'; $name=getenv('DB_DATABASE') ?: 'ponto_de_escuta';
 $pdo=new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",getenv('DB_USERNAME') ?: 'ponto_app',getenv('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
 $pdo->exec("SET time_zone='-03:00'");
} catch(PDOException $e) {error_log($e->getMessage());http_response_code(503);exit('Serviço temporariamente indisponível.');}

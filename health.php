<?php
require __DIR__.'/conexao.php'; $pdo->query('SELECT 1'); header('Content-Type: application/json'); echo json_encode(['status'=>'ok','database'=>'ok','release'=>getenv('APP_RELEASE') ?: 'local']);

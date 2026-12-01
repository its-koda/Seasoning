<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($id) {
    // Garante que não existem receitas vinculadas antes de excluir
    $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM receitas WHERE chef_id = :id");
    $stmtCheck->execute([':id' => $id]);

    if ($stmtCheck->fetchColumn() == 0) {
        $del = $pdo->prepare("DELETE FROM chefs WHERE id = :id");
        $del->execute([':id' => $id]);
    }
}

header("Location: chefs.php");
exit;

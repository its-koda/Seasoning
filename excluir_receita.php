<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int) $_GET['id'];

    $stmt = $pdo->prepare("SELECT imagem FROM receitas WHERE id = :id");
    $stmt->execute([':id' => $id]);
    $receita = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($receita) {
        if (!empty($receita['imagem']) && file_exists($receita['imagem'])) {
            unlink($receita['imagem']);
        }

        $del = $pdo->prepare("DELETE FROM receitas WHERE id = :id");
        $del->execute([':id' => $id]);
    }
}

header("Location: home.php");
exit;

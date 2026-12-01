<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: chefs.php");
    exit;
}

$total_receitas = $pdo->query("SELECT COUNT(*) FROM receitas")->fetchColumn();
$total_chefs = $pdo->query("SELECT COUNT(*) FROM chefs")->fetchColumn();

$stmt = $pdo->prepare("SELECT * FROM chefs WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$chef = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$chef) {
    header("Location: chefs.php");
    exit;
}

$stmtRec = $pdo->prepare("SELECT * FROM receitas WHERE chef_id = :id ORDER BY titulo ASC");
$stmtRec->execute([':id' => $id]);
$receitas_chef = $stmtRec->fetchAll(PDO::FETCH_ASSOC);
$total_receitas_chef = count($receitas_chef);

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $especialidade = trim($_POST['especialidade'] ?? '');
    $descricao = trim($_POST['biografia'] ?? '');
    $nova_imagem = $chef['imagem'] ?? '';

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $permitidas = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($extensao, $permitidas)) {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            $nome_arquivo = 'uploads/chef_' . $id . '_' . time() . '.' . $extensao;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $nome_arquivo)) {
                $nova_imagem = $nome_arquivo;
            }
        } else {
            $erro = "Formato de imagem inválido. Use JPG, PNG ou WEBP.";
        }
    }

    if ($erro === '') {
        if ($nome === '' || $especialidade === '') {
            $erro = "Preencha Nome e Especialidade.";
        } else {
            try {
                $sqlUpdate = "UPDATE chefs SET 
                                nome = :nome,
                                especialidade = :especialidade,
                                descricao = :descricao,
                                imagem = :imagem
                              WHERE id = :id";
                $stmtUp = $pdo->prepare($sqlUpdate);
                $stmtUp->execute([
                    ':nome' => $nome,
                    ':especialidade' => $especialidade,
                    ':descricao' => $descricao,
                    ':imagem' => $nova_imagem,
                    ':id' => $id
                ]);

                echo "<script>window.location.href = 'chefs.php';</script>";
                exit;
            } catch (PDOException $e) {
                $erro = "Erro no banco: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar chef - Tempero</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 100 100%27><text y=%27.9em%27 font-size=%2790%27>🌮</text></svg>">
</head>

<body class="editar-chef-page">

    <div class="editar-chef-layout">

        <!-- MENU LATERAL -->
        <aside class="sidebar">
            <div class="sidebar-logo">
                <h1>tempero</h1>
                <small>GESTÃO DE CULINÁRIA</small>
            </div>

            <nav class="sidebar-menu">
                <p class="menu-label">BIBLIOTECA</p>

                <a href="home.php" class="sidebar-link">
                    <span>▣</span>
                    Receitas
                    <small><?= str_pad($total_receitas, 2, '0', STR_PAD_LEFT) ?></small>
                </a>

                <a href="chefs.php" class="sidebar-link active">
                    <span>♙</span>
                    Chefs
                    <small><?= str_pad($total_chefs, 2, '0', STR_PAD_LEFT) ?></small>
                </a>
            </nav>

            <div class="sidebar-bottom">
                <div class="sidebar-tip">
                    <strong>Uma boa receita</strong>
                    <p>Merece ser guardada.</p>
                    <p>Sabores e quem os cria em um só lugar.</p>
                </div>

                <a href="#" class="help-link">ⓘ &nbsp; Central de ajuda</a>
                <a href="logout.php" class="logout-link">Sair da conta →</a>
            </div>
        </aside>

        <!-- CONTEÚDO PRINCIPAL -->
        <main class="editar-chef-main">

            <header class="topbar">
                <div class="breadcrumb">
                    <a href="home.php">Biblioteca</a>
                    <span>/</span>
                    <a href="chefs.php">Chefs</a>
                    <span>/</span>
                    <strong>Editar</strong>
                </div>

                <div class="user-area">
                    <span class="status">● Sessão ativa</span>
                    <div class="user-info">
                        <strong><?= htmlspecialchars($_SESSION['usuario_nome'] ?? 'Equipe gestora') ?></strong>
                        <small>Administrador</small>
                    </div>
                    <span>⌄</span>
                </div>
            </header>

            <section class="editar-chef-content">

                <a href="chefs.php" class="back-chefs">← Voltar para chefs</a>

                <div class="editar-chef-header">
                    <div>
                        <h2>Editar chef</h2>
                        <p>Atualize o perfil e as receitas deste chef.</p>
                    </div>
                    <small>* Campos obrigatórios</small>
                </div>

                <?php if ($erro !== ''): ?>
                    <p style="color: #d9534f; font-weight: bold; margin-bottom: 16px;">
                        <?= htmlspecialchars($erro) ?>
                    </p>
                <?php endif; ?>

                <form action="editar_chef.php?id=<?= $id ?>" method="post" enctype="multipart/form-data" class="editar-chef-form">

                    <div class="editar-chef-columns">

                        <!-- COLUNA ESQUERDA -->
                        <div class="editar-chef-left">
                            <div class="editar-chef-panel">
                                <h3>01 &nbsp; Perfil do chef</h3>
                                <div class="editar-chef-divider"></div>

                                <div class="editar-chef-field">
                                    <label for="nome-chef">Nome do chef *</label>
                                    <input
                                        type="text"
                                        id="nome-chef"
                                        name="nome"
                                        value="<?= htmlspecialchars($chef['nome'] ?? '') ?>"
                                        required>
                                </div>

                                <div class="editar-chef-field">
                                    <label for="especialidade">Especialidade *</label>
                                    <input
                                        type="text"
                                        id="especialidade"
                                        name="especialidade"
                                        value="<?= htmlspecialchars($chef['especialidade'] ?? '') ?>"
                                        placeholder="Ex.: Cozinha brasileira, Confeitaria..."
                                        required>
                                </div>

                                <div class="editar-chef-field">
                                    <label for="biografia">Biografia / Descrição</label>
                                    <textarea
                                        id="biografia"
                                        name="biografia"
                                        placeholder="Conte um pouco sobre a trajetória do chef..."><?= htmlspecialchars($chef['descricao'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- COLUNA DIREITA -->
                        <div class="editar-chef-right">
                            <div class="editar-chef-panel">
                                <h3>02 &nbsp; Foto do chef</h3>

                                <?php if (!empty($chef['imagem'])): ?>
                                    <div style="margin-bottom: 12px; text-align: center;">
                                        <img id="preview-foto-chef" src="<?= htmlspecialchars($chef['imagem']) ?>" alt="<?= htmlspecialchars($chef['nome']) ?>" style="width: 100%; max-height: 180px; object-fit: cover; border-radius: 8px;">
                                    </div>
                                <?php else: ?>
                                    <div id="wrap-preview-chef" style="display: none; margin-bottom: 12px; text-align: center;">
                                        <img id="preview-foto-chef" src="" alt="Prévia" style="width: 100%; max-height: 180px; object-fit: cover; border-radius: 8px;">
                                    </div>
                                <?php endif; ?>

                                <label for="foto-chef" class="editar-chef-upload">
                                    <span class="editar-chef-upload-icon">♧</span>
                                    <strong id="texto-upload-chef">Arraste uma imagem para cá</strong>
                                    <small>JPG ou PNG • até 5 MB</small>
                                    <span class="editar-chef-upload-button">Selecionar imagem</span>
                                    <input
                                        type="file"
                                        id="foto-chef"
                                        name="foto"
                                        accept="image/png, image/jpeg, image/webp">
                                </label>
                            </div>

                            <div class="editar-chef-panel linked-recipes">
                                <h3>03 &nbsp; Receitas vinculadas</h3>
                                <p class="linked-recipes-description">
                                    <?= $total_receitas_chef ?> <?= $total_receitas_chef === 1 ? 'receita faz' : 'receitas fazem' ?> parte deste perfil.
                                </p>

                                <?php if ($total_receitas_chef === 0): ?>
                                    <small style="color: #888;">Nenhuma receita vinculada ainda.</small>
                                <?php else: ?>
                                    <?php foreach ($receitas_chef as $rec): ?>
                                        <div class="linked-recipe-item">
                                            <div>
                                                <strong><?= htmlspecialchars($rec['titulo']) ?></strong>
                                                <small><?= htmlspecialchars($rec['categoria']) ?></small>
                                            </div>
                                            <a href="editar_receita.php?id=<?= $rec['id'] ?>" title="Editar receita">↗</a>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>

                    <div class="editar-chef-bottom">
                        <p>Editando chef #<?= $id ?></p>
                        <div class="editar-chef-buttons">
                            <a href="chefs.php" class="editar-chef-cancel">Cancelar</a>
                            <button type="submit" class="editar-chef-save">Salvar alterações</button>
                        </div>
                    </div>

                </form>

            </section>

        </main>

    </div>

    <script>
        const inputFotoChef = document.getElementById('foto-chef');
        const previewFotoChef = document.getElementById('preview-foto-chef');
        const wrapPreviewChef = document.getElementById('wrap-preview-chef');
        const textoUploadChef = document.getElementById('texto-upload-chef');

        inputFotoChef.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                previewFotoChef.src = URL.createObjectURL(this.files[0]);
                if (wrapPreviewChef) wrapPreviewChef.style.display = 'block';
                textoUploadChef.textContent = this.files[0].name;
            }
        });
    </script>

</body>

</html>
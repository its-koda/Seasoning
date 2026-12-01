<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$total_receitas = $pdo->query("SELECT COUNT(*) FROM receitas")->fetchColumn();
$total_chefs = $pdo->query("SELECT COUNT(*) FROM chefs")->fetchColumn();

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim($_POST['nome'] ?? '');
    $especialidade = trim($_POST['especialidade'] ?? '');
    $descricao = trim($_POST['biografia'] ?? '');
    $imagem_final = '';

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $permitidas = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($extensao, $permitidas)) {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            $nome_arquivo = 'uploads/chef_' . time() . '_' . rand(100, 999) . '.' . $extensao;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $nome_arquivo)) {
                $imagem_final = $nome_arquivo;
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
                $sqlInsert = "INSERT INTO chefs (nome, especialidade, descricao, imagem) 
                              VALUES (:nome, :especialidade, :descricao, :imagem)";
                $stmtIns = $pdo->prepare($sqlInsert);
                $stmtIns->execute([
                    ':nome' => $nome,
                    ':especialidade' => $especialidade,
                    ':descricao' => $descricao,
                    ':imagem' => $imagem_final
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
    <title>Novo chef - Tempero</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 100 100%27><text y=%27.9em%27 font-size=%2790%27>🌮</text></svg>">
</head>

<body class="cadastro-chef-page">

    <div class="cadastro-chef-layout">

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
        <main class="cadastro-chef-main">

            <header class="topbar">
                <div class="breadcrumb">
                    <a href="home.php">Biblioteca</a>
                    <span>/</span>
                    <a href="chefs.php">Chefs</a>
                    <span>/</span>
                    <strong>Novo</strong>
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

            <section class="cadastro-chef-content">

                <a href="chefs.php" class="back-chef-register">← Voltar para chefs</a>

                <div class="cadastro-chef-header">
                    <div>
                        <h2>Novo chef</h2>
                        <p>Cadastre um chef e comece a conectar suas receitas.</p>
                    </div>
                    <small>* Campos obrigatórios</small>
                </div>

                <?php if ($erro !== ''): ?>
                    <p style="color: #d9534f; font-weight: bold; margin-bottom: 16px;">
                        <?= htmlspecialchars($erro) ?>
                    </p>
                <?php endif; ?>

                <form action="cadastro_chef.php" method="post" enctype="multipart/form-data" class="new-chef-form">

                    <div class="new-chef-columns">

                        <!-- COLUNA ESQUERDA -->
                        <div class="new-chef-left">
                            <div class="new-chef-panel">
                                <h3>01 &nbsp; Perfil do chef</h3>
                                <div class="new-chef-divider"></div>

                                <div class="new-chef-field">
                                    <label for="novo-nome-chef">Nome do chef *</label>
                                    <input
                                        type="text"
                                        id="novo-nome-chef"
                                        name="nome"
                                        placeholder="Ex.: Clara Nunes"
                                        value="<?= htmlspecialchars($_POST['nome'] ?? '') ?>"
                                        required>
                                </div>

                                <div class="new-chef-field">
                                    <label for="nova-especialidade">Especialidade *</label>
                                    <input
                                        type="text"
                                        id="nova-especialidade"
                                        name="especialidade"
                                        placeholder="Ex.: Cozinha brasileira, Confeitaria..."
                                        value="<?= htmlspecialchars($_POST['especialidade'] ?? '') ?>"
                                        required>
                                </div>

                                <div class="new-chef-field">
                                    <label for="nova-biografia">Biografia / Descrição</label>
                                    <textarea
                                        id="nova-biografia"
                                        name="biografia"
                                        placeholder="Conte um pouco sobre a trajetória do chef..."><?= htmlspecialchars($_POST['biografia'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- COLUNA DIREITA -->
                        <div class="new-chef-right">
                            <div class="new-chef-panel">
                                <h3>02 &nbsp; Foto do chef</h3>

                                <div id="wrap-preview-novo-chef" style="display: none; margin-bottom: 12px;">
                                    <img id="preview-foto-novo-chef" src="" alt="Prévia" style="width: 100%; max-height: 180px; object-fit: cover; border-radius: 8px;">
                                </div>

                                <label for="nova-foto-chef" class="new-chef-upload">
                                    <span class="new-chef-upload-icon">♧</span>
                                    <strong id="texto-upload-novo-chef">Arraste uma imagem para cá</strong>
                                    <small>JPG ou PNG • até 5 MB</small>
                                    <span class="new-chef-upload-button">Selecionar imagem</span>
                                    <input
                                        type="file"
                                        id="nova-foto-chef"
                                        name="foto"
                                        accept="image/png, image/jpeg, image/webp">
                                </label>
                            </div>

                            <div class="new-chef-panel new-chef-recipes">
                                <h3>03 &nbsp; Receitas vinculadas</h3>
                                <p class="new-chef-empty">Nenhuma receita vinculada ainda.</p>
                                <div class="new-chef-message">
                                    <strong>Uma cozinha, muitas histórias</strong>
                                    <p>Após salvar, cadastre uma receita e selecione este chef como autor.</p>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="new-chef-bottom">
                        <p>O chef ficará disponível para vincular receitas.</p>
                        <div class="new-chef-buttons">
                            <a href="chefs.php" class="new-chef-cancel">Cancelar</a>
                            <button type="submit" class="new-chef-submit">Cadastrar chef</button>
                        </div>
                    </div>

                </form>

            </section>

        </main>

    </div>

    <script>
        const inputNovaFotoChef = document.getElementById('nova-foto-chef');
        const previewNovoChef = document.getElementById('preview-foto-novo-chef');
        const wrapPreviewNovoChef = document.getElementById('wrap-preview-novo-chef');
        const textoUploadNovoChef = document.getElementById('texto-upload-novo-chef');

        inputNovaFotoChef.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                previewNovoChef.src = URL.createObjectURL(this.files[0]);
                wrapPreviewNovoChef.style.display = 'block';
                textoUploadNovoChef.textContent = this.files[0].name;
            }
        });
    </script>

</body>

</html>
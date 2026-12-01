<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$total_receitas = $pdo->query("SELECT COUNT(*) FROM receitas")->fetchColumn();
$total_chefs = $pdo->query("SELECT COUNT(*) FROM chefs")->fetchColumn();
$lista_chefs = $pdo->query("SELECT id, nome FROM chefs ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['nome_receita'] ?? '');
    $chef_id = filter_input(INPUT_POST, 'chef', FILTER_VALIDATE_INT);
    $categoria = trim($_POST['categoria'] ?? '');
    $ingredientes = trim($_POST['ingredientes'] ?? '');
    $modo_preparo = trim($_POST['modo_preparo'] ?? '');
    $link_video = trim($_POST['video'] ?? '');

    $imagem_final = 'https://images.unsplash.com/photo-1476224203421-9ac39bcb3327?auto=format&fit=crop&w=800&q=85';

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $permitidas = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($extensao, $permitidas)) {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            $nome_arquivo = 'uploads/receita_' . time() . '_' . rand(100, 999) . '.' . $extensao;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $nome_arquivo)) {
                $imagem_final = $nome_arquivo;
            }
        } else {
            $erro = "Formato de imagem inválido. Use JPG, PNG ou WEBP.";
        }
    }

    if ($erro === '') {
        if ($titulo === '' || !$chef_id || $categoria === '' || $ingredientes === '' || $modo_preparo === '') {
            $erro = "Preencha todos os campos obrigatórios.";
        } else {
            try {
                $sqlInsert = "INSERT INTO receitas (chef_id, titulo, ingredientes, modo_preparo, categoria, link_video, imagem) 
                              VALUES (:chef_id, :titulo, :ingredientes, :modo_preparo, :categoria, :link_video, :imagem)";
                $stmtIns = $pdo->prepare($sqlInsert);
                $stmtIns->execute([
                    ':chef_id' => $chef_id,
                    ':titulo' => $titulo,
                    ':ingredientes' => $ingredientes,
                    ':modo_preparo' => $modo_preparo,
                    ':categoria' => $categoria,
                    ':link_video' => $link_video !== '' ? $link_video : null,
                    ':imagem' => $imagem_final
                ]);

                echo "<script>window.location.href = 'home.php';</script>";
                exit;
            } catch (PDOException $e) {
                $erro = "Erro no banco ao cadastrar: " . $e->getMessage();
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
    <title>Nova receita - Tempero</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 100 100%27><text y=%27.9em%27 font-size=%2790%27>🌮</text></svg>">
</head>

<body class="cadastro-receitas-page">

    <div class="cadastro-layout">

        <!-- MENU LATERAL -->
        <aside class="sidebar">
            <div class="sidebar-logo">
                <h1>tempero</h1>
                <small>GESTÃO DE CULINÁRIA</small>
            </div>

            <nav class="sidebar-menu">
                <p class="menu-label">BIBLIOTECA</p>

                <a href="home.php" class="sidebar-link active">
                    <span>▣</span>
                    Receitas
                    <small><?= str_pad($total_receitas, 2, '0', STR_PAD_LEFT) ?></small>
                </a>

                <a href="chefs.php" class="sidebar-link">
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
        <main class="cadastro-main">

            <header class="topbar">
                <div class="breadcrumb">
                    <a href="home.php">Biblioteca</a>
                    <span>/</span>
                    <a href="home.php">Receitas</a>
                    <span>/</span>
                    <strong>Nova</strong>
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

            <section class="cadastro-content">

                <a href="home.php" class="back-recipes">← Voltar para receitas</a>

                <div class="cadastro-header">
                    <div>
                        <h2>Nova receita</h2>
                        <p>Guarde ingredientes, técnicas e o sabor de cada preparo.</p>
                    </div>
                    <small>* Campos obrigatórios</small>
                </div>

                <?php if ($erro !== ''): ?>
                    <p style="color: #d9534f; font-weight: bold; margin-bottom: 16px;">
                        <?= htmlspecialchars($erro) ?>
                    </p>
                <?php endif; ?>

                <form action="cadastro_receita.php" method="post" enctype="multipart/form-data" class="recipe-form">

                    <div class="cadastro-columns">

                        <!-- COLUNA ESQUERDA -->
                        <div class="recipe-form-main">
                            <div class="form-panel">
                                <h3>01 &nbsp; Informações da receita</h3>
                                <div class="form-divider"></div>

                                <div class="form-field">
                                    <label for="nome-receita">Nome da receita *</label>
                                    <input
                                        type="text"
                                        id="nome-receita"
                                        name="nome_receita"
                                        placeholder="Ex.: Risoto de cogumelos"
                                        value="<?= htmlspecialchars($_POST['nome_receita'] ?? '') ?>"
                                        required>
                                </div>

                                <div class="form-field">
                                    <label for="chef-responsavel">Chef responsável *</label>
                                    <div class="chef-select-row">
                                        <select id="chef-responsavel" name="chef" required>
                                            <option value="">Selecione um chef</option>
                                            <?php foreach ($lista_chefs as $c): ?>
                                                <option value="<?= $c['id'] ?>" <?= (($_POST['chef'] ?? '') == $c['id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($c['nome']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <a href="cadastro_chef.php" class="new-chef-link">＋ Novo chef</a>
                                    </div>
                                    <small>Toda receita deve estar vinculada a um chef.</small>
                                </div>

                                <div class="form-field">
                                    <label for="categoria-receita">Categoria *</label>
                                    <input
                                        type="text"
                                        id="categoria-receita"
                                        name="categoria"
                                        placeholder="Ex.: Prato principal, Sobremesa, Entrada..."
                                        value="<?= htmlspecialchars($_POST['categoria'] ?? '') ?>"
                                        required>
                                </div>

                                <div class="form-field">
                                    <label for="ingredientes">Ingredientes *</label>
                                    <textarea
                                        id="ingredientes"
                                        name="ingredientes"
                                        placeholder="Liste os ingredientes e suas quantidades, um por linha."
                                        required><?= htmlspecialchars($_POST['ingredientes'] ?? '') ?></textarea>
                                </div>

                                <div class="form-field">
                                    <label for="modo-preparo">Modo de preparo *</label>
                                    <textarea
                                        id="modo-preparo"
                                        name="modo_preparo"
                                        placeholder="Descreva o passo a passo do preparo."
                                        required><?= htmlspecialchars($_POST['modo_preparo'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- COLUNA DIREITA -->
                        <div class="recipe-form-side">
                            <div class="form-panel photo-panel">
                                <h3>02 &nbsp; Foto da receita</h3>

                                <div id="wrap-preview-nova" style="display: none; margin-bottom: 12px;">
                                    <img id="preview-foto-nova" src="" alt="Prévia da foto" style="width: 100%; max-height: 180px; object-fit: cover; border-radius: 8px;">
                                </div>

                                <label for="foto-receita" class="photo-upload">
                                    <span class="upload-icon">♧</span>
                                    <strong id="texto-upload-nova">Arraste uma imagem para cá</strong>
                                    <small>JPG ou PNG • até 5 MB</small>
                                    <span class="photo-button">Selecionar imagem</span>
                                    <input
                                        type="file"
                                        id="foto-receita"
                                        name="foto"
                                        accept="image/png, image/jpeg, image/webp">
                                </label>
                            </div>

                            <div class="form-panel video-panel">
                                <h3>03 &nbsp; Vídeo no YouTube</h3>
                                <p>Inclua um vídeo com o passo a passo.</p>

                                <div class="form-field">
                                    <label for="link-video">Link do vídeo</label>
                                    <input
                                        type="url"
                                        id="link-video"
                                        name="video"
                                        placeholder="https://www.youtube.com/watch?v=..."
                                        value="<?= htmlspecialchars($_POST['video'] ?? '') ?>">
                                    <small>Opcional • cole uma URL do YouTube.</small>
                                </div>
                            </div>

                            <div class="recipe-tips">
                                <h3>Uma receita fácil de seguir</h3>
                                <ul>
                                    <li>01 &nbsp; Informe medidas e quantidades.</li>
                                    <li>02 &nbsp; Organize o preparo em etapas.</li>
                                    <li>03 &nbsp; Use uma foto nítida do prato.</li>
                                    <li>04 &nbsp; Confira o chef e a categoria.</li>
                                </ul>
                            </div>
                        </div>

                    </div>

                    <div class="form-bottom">
                        <p>A receita será adicionada à biblioteca.</p>
                        <div class="form-buttons">
                            <a href="home.php" class="cancel-button">Cancelar</a>
                            <button type="submit" class="submit-recipe-button">Cadastrar receita</button>
                        </div>
                    </div>

                </form>

            </section>

        </main>

    </div>

    <script>
        const inputFotoNova = document.getElementById('foto-receita');
        const previewFotoNova = document.getElementById('preview-foto-nova');
        const wrapPreviewNova = document.getElementById('wrap-preview-nova');
        const textoUploadNova = document.getElementById('texto-upload-nova');

        inputFotoNova.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                previewFotoNova.src = URL.createObjectURL(this.files[0]);
                wrapPreviewNova.style.display = 'block';
                textoUploadNova.textContent = this.files[0].name;
            }
        });
    </script>

</body>

</html>
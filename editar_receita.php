<?php
session_start();
require 'conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header("Location: home.php");
    exit;
}

$total_receitas = $pdo->query("SELECT COUNT(*) FROM receitas")->fetchColumn();
$total_chefs = $pdo->query("SELECT COUNT(*) FROM chefs")->fetchColumn();
$lista_chefs = $pdo->query("SELECT id, nome FROM chefs ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM receitas WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $id]);
$receita = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$receita) {
    header("Location: home.php");
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titulo = trim($_POST['nome'] ?? '');
    $chef_id = filter_input(INPUT_POST, 'chef', FILTER_VALIDATE_INT);
    $categoria = trim($_POST['categoria'] ?? '');
    $ingredientes = trim($_POST['ingredientes'] ?? '');
    $modo_preparo = trim($_POST['preparo'] ?? '');
    $link_video = trim($_POST['video'] ?? '');
    $remover_foto = ($_POST['remover_foto'] ?? '0') === '1';

    $nova_imagem = $receita['imagem'] ?? '';

    if ($remover_foto) {
        $nova_imagem = '';
    }

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $extensao = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $permitidas = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($extensao, $permitidas)) {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            $nome_arquivo = 'uploads/receita_' . $id . '_' . time() . '.' . $extensao;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $nome_arquivo)) {
                $nova_imagem = $nome_arquivo;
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
                $sqlUpdate = "UPDATE receitas SET 
                                titulo = :titulo,
                                chef_id = :chef_id,
                                categoria = :categoria,
                                ingredientes = :ingredientes,
                                modo_preparo = :modo_preparo,
                                imagem = :imagem,
                                link_video = :link_video
                              WHERE id = :id";

                $stmtUp = $pdo->prepare($sqlUpdate);
                $stmtUp->execute([
                    ':titulo' => $titulo,
                    ':chef_id' => $chef_id,
                    ':categoria' => $categoria,
                    ':ingredientes' => $ingredientes,
                    ':modo_preparo' => $modo_preparo,
                    ':imagem' => $nova_imagem,
                    ':link_video' => $link_video !== '' ? $link_video : null,
                    ':id' => $id
                ]);

                echo "<script>window.location.href = 'home.php';</script>";
                exit;
            } catch (PDOException $e) {
                $erro = "Erro no banco ao salvar: " . $e->getMessage();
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
    <title>Editar receita - Tempero</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 100 100%27><text y=%27.9em%27 font-size=%2790%27>🌮</text></svg>">
</head>

<body class="editar-receita-page">

    <div class="editar-receita-layout">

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
        <main class="editar-receita-main">

            <header class="topbar">
                <div class="breadcrumb">
                    <a href="home.php">Biblioteca</a>
                    <span>/</span>
                    <a href="home.php">Receitas</a>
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

            <section class="editar-receita-content">

                <a href="home.php" class="back-edit-recipe">← Voltar para receitas</a>

                <div class="editar-receita-header">
                    <div>
                        <h2>Editar receita</h2>
                        <p>Guarde ingredientes, técnicas e o sabor de cada preparo.</p>
                    </div>
                    <small>* Campos obrigatórios</small>
                </div>

                <?php if ($erro !== ''): ?>
                    <p style="color: #d9534f; font-weight: bold; margin-bottom: 16px;">
                        <?= htmlspecialchars($erro) ?>
                    </p>
                <?php endif; ?>

                <form action="editar_receita.php?id=<?= $id ?>" method="post" enctype="multipart/form-data" class="edit-recipe-form">

                    <input type="hidden" name="remover_foto" id="remover-foto-input" value="0">

                    <div class="edit-recipe-columns">

                        <!-- COLUNA ESQUERDA -->
                        <div class="edit-recipe-left">
                            <div class="edit-recipe-panel">
                                <h3>01 &nbsp; Informações da receita</h3>
                                <div class="edit-recipe-divider"></div>

                                <div class="edit-recipe-field">
                                    <label for="nome-receita-edit">Nome da receita *</label>
                                    <input
                                        type="text"
                                        id="nome-receita-edit"
                                        name="nome"
                                        value="<?= htmlspecialchars($receita['titulo'] ?? '') ?>"
                                        required>
                                </div>

                                <div class="edit-recipe-field">
                                    <label for="chef-edit">Chef responsável *</label>
                                    <div class="edit-chef-select-row">
                                        <select id="chef-edit" name="chef" required>
                                            <?php foreach ($lista_chefs as $c): ?>
                                                <option value="<?= $c['id'] ?>" <?= (($receita['chef_id'] ?? '') == $c['id']) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($c['nome']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <a href="cadastro_chef.php" class="edit-new-chef">+ Novo chef</a>
                                    </div>
                                    <small>Toda receita deve estar vinculada a um chef.</small>
                                </div>

                                <div class="edit-recipe-field">
                                    <label for="categoria-edit">Categoria *</label>
                                    <input
                                        type="text"
                                        id="categoria-edit"
                                        name="categoria"
                                        value="<?= htmlspecialchars($receita['categoria'] ?? '') ?>"
                                        placeholder="Ex.: Prato principal, Sobremesa, Entrada..."
                                        required>
                                </div>

                                <div class="edit-recipe-field">
                                    <label for="ingredientes-edit">Ingredientes *</label>
                                    <textarea
                                        id="ingredientes-edit"
                                        name="ingredientes"
                                        required><?= htmlspecialchars($receita['ingredientes'] ?? '') ?></textarea>
                                </div>

                                <div class="edit-recipe-field">
                                    <label for="preparo-edit">Modo de preparo *</label>
                                    <textarea
                                        id="preparo-edit"
                                        name="preparo"
                                        required><?= htmlspecialchars($receita['modo_preparo'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- COLUNA DIREITA -->
                        <div class="edit-recipe-right">
                            <div class="edit-recipe-panel">
                                <h3>02 &nbsp; Foto da receita</h3>

                                <div class="edit-current-photo">
                                    <img
                                        id="preview-foto-receita"
                                        src="<?= htmlspecialchars(!empty($receita['imagem']) ? $receita['imagem'] : 'https://images.unsplash.com/photo-1476224203421-9ac39bcb3327?auto=format&fit=crop&w=800&q=85') ?>"
                                        alt="<?= htmlspecialchars($receita['titulo'] ?? '') ?>">
                                </div>

                                <div class="edit-photo-actions">
                                    <label for="foto-receita-edit" class="edit-change-photo">Trocar foto</label>
                                    <input
                                        type="file"
                                        id="foto-receita-edit"
                                        name="foto"
                                        accept="image/png, image/jpeg, image/webp">
                                    <button type="button" class="edit-remove-photo" onclick="removerFotoAtual()">Remover foto</button>
                                </div>
                            </div>

                            <div class="edit-recipe-panel edit-video-panel">
                                <h3>03 &nbsp; Vídeo no YouTube</h3>
                                <p>Inclua um vídeo com o passo a passo.</p>

                                <div class="edit-recipe-field">
                                    <label for="video-edit">Link do vídeo</label>
                                    <input
                                        type="url"
                                        id="video-edit"
                                        name="video"
                                        value="<?= htmlspecialchars($receita['link_video'] ?? '') ?>"
                                        placeholder="https://youtu.be/ID_DO_VIDEO">
                                    <small>Opcional • cole uma URL do YouTube.<br>Deixe em branco para remover.</small>
                                </div>
                            </div>

                            <div class="edit-recipe-tips">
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

                    <div class="edit-recipe-bottom">
                        <p>Editando receita #<?= $id ?></p>
                        <div class="edit-recipe-buttons">
                            <a href="home.php" class="edit-recipe-cancel">Cancelar</a>
                            <button type="submit" class="edit-recipe-save">Salvar alterações</button>
                        </div>
                    </div>

                </form>

            </section>

        </main>

    </div>

    <script>
        const inputFoto = document.getElementById('foto-receita-edit');
        const previewFoto = document.getElementById('preview-foto-receita');
        const removerFotoInput = document.getElementById('remover-foto-input');

        inputFoto.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                removerFotoInput.value = '0';
                previewFoto.src = URL.createObjectURL(this.files[0]);
                previewFoto.style.opacity = '1';
            }
        });

        function removerFotoAtual() {
            inputFoto.value = '';
            removerFotoInput.value = '1';
            previewFoto.style.opacity = '0.35';
        }
    </script>

</body>

</html>
<?php
session_start();
require 'conexao.php';

// Se NÃO estiver logado, manda para a tela de login
if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

// 1. INDICADORES DO TOPO E MENU LATERAL
$total_receitas = $pdo->query("SELECT COUNT(*) FROM receitas")->fetchColumn();
$total_categorias = $pdo->query("SELECT COUNT(DISTINCT categoria) FROM receitas")->fetchColumn();
$total_chefs = $pdo->query("SELECT COUNT(*) FROM chefs")->fetchColumn();
$sem_video = $pdo->query("SELECT COUNT(*) FROM receitas WHERE link_video IS NULL OR link_video = ''")->fetchColumn();

// Listas para preencher os selects dos filtros
$lista_chefs = $pdo->query("SELECT id, nome FROM chefs ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
$lista_categorias = $pdo->query("SELECT DISTINCT categoria FROM receitas ORDER BY categoria")->fetchAll(PDO::FETCH_COLUMN);

// 2. CAPTURA E APLICAÇÃO DOS FILTROS
$busca = trim($_GET['busca'] ?? '');
$chef_filtro = $_GET['chef'] ?? '';
$categoria_filtro = $_GET['categoria'] ?? '';

$sql = "SELECT r.*, c.nome AS chef_nome 
        FROM receitas r 
        INNER JOIN chefs c ON r.chef_id = c.id 
        WHERE 1=1";
$params = [];

if ($busca !== '') {
    $sql .= " AND (r.titulo LIKE :busca1 OR r.ingredientes LIKE :busca2)";
    $params[':busca1'] = "%$busca%";
    $params[':busca2'] = "%$busca%";
}

if ($chef_filtro !== '') {
    $sql .= " AND c.id = :chef_id";
    $params[':chef_id'] = $chef_filtro;
}

if ($categoria_filtro !== '') {
    $sql .= " AND r.categoria = :categoria";
    $params[':categoria'] = $categoria_filtro;
}

$sql .= " ORDER BY r.id ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$receitas = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_filtradas = count($receitas);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Biblioteca Culinária</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 100 100%27><text y=%27.9em%27 font-size=%2790%27>🌮</text></svg>">
    <style>
        .recipe-clickable {
            cursor: pointer;
        }

        .recipe-clickable:hover h3 {
            text-decoration: underline;
        }

        dialog#modal-visualizar-receita {
            border: none;
            border-radius: 16px;
            padding: 0;
            max-width: 680px;
            width: 92%;
            background: #fff;
            color: #1f1f1f;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
        }

        dialog#modal-visualizar-receita::backdrop {
            background: rgba(0, 0, 0, 0.55);
            backdrop-filter: blur(2px);
        }

        .modal-receita-header {
            position: relative;
        }

        .modal-receita-header img {
            width: 100%;
            height: 240px;
            object-fit: cover;
            display: block;
        }

        .modal-fechar-btn {
            position: absolute;
            top: 14px;
            right: 14px;
            background: rgba(255, 255, 255, 0.92);
            border: none;
            border-radius: 50%;
            width: 34px;
            height: 34px;
            font-size: 18px;
            cursor: pointer;
            font-weight: bold;
            color: #333;
        }

        .modal-receita-body {
            padding: 24px 28px 28px;
        }

        .modal-receita-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin: 12px 0 20px;
            font-size: 0.9rem;
            color: #555;
        }

        .modal-receita-meta span {
            background: #f5f3ef;
            padding: 6px 12px;
            border-radius: 8px;
        }

        .modal-receita-secao {
            margin-bottom: 18px;
        }

        .modal-receita-secao h4 {
            margin: 0 0 8px;
            font-size: 1rem;
            color: #8b3e22;
        }

        .modal-receita-texto {
            white-space: pre-line;
            line-height: 1.6;
            font-size: 0.95rem;
            color: #333;
            background: #faf9f6;
            padding: 14px;
            border-radius: 10px;
        }

        .modal-receita-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #eee;
        }
    </style>
</head>

<body class="receitas-page">

    <div class="container receitas-layout">

        <!-- MENU LATERAL -->
        <div class="sidebar">
            <div class="sidebar-logo">
                <h1>tempero</h1>
                <small>GESTÃO DE CULINÁRIA</small>
            </div>

            <div class="sidebar-menu">
                <p class="menu-label">BIBLIOTECA</p>

                <a href="home.php" class="sidebar-link active">
                    <span>▣</span>Receitas<small><?= str_pad($total_receitas, 2, '0', STR_PAD_LEFT) ?></small>
                </a>

                <a href="chefs.php" class="sidebar-link">
                    <span>♙</span> Chefs <small><?= str_pad($total_chefs, 2, '0', STR_PAD_LEFT) ?></small>
                </a>
            </div>

            <div class="sidebar-bottom">
                <div class="sidebar-tip">
                    <strong>Uma boa receita</strong>
                    <p>Merece ser guardada.</p>
                    <p>Sabores e quem os cria em um só lugar.</p>
                </div>

                <a href="#" class="help-link">ⓘ &nbsp; Central de ajuda</a>
                <a href="logout.php" class="logout-link">Sair da conta →</a>
            </div>
        </div>

        <!-- CONTEÚDO PRINCIPAL -->
        <div class="main-content">

            <div class="topbar">
                <div class="breadcrumb">
                    <span>Biblioteca</span>
                    <span>/</span>
                    <strong>Receitas</strong>
                </div>

                <div class="user-area">
                    <span class="status">● Sessão ativa</span>

                    <div class="user-info">
                        <strong><?= htmlspecialchars($_SESSION['usuario_nome'] ?? 'Equipe gestora') ?></strong>
                        <small>Administrador</small>
                    </div>

                    <span>⌄</span>
                </div>
            </div>

            <div class="content-area">

                <!-- TÍTULO -->
                <div class="page-header-bar" style="display: block;">
                    <div>
                        <p class="eyebrow">CULINÁRIA • SABORES COM AUTORIA</p>
                        <h2>Biblioteca culinária</h2>
                        <p class="page-description" style="margin-bottom: 18px;">Organize sabores, técnicas e as pessoas por trás de cada prato.</p>
                    </div>

                    <div class="header-actions" style="margin-top: 0;">
                        <a href="cadastro_receita.php" class="btn-primary" style="display: inline-flex; align-items: center; text-decoration: none;">＋ Nova receita</a>
                    </div>
                </div>

                <!-- INDICADORES -->
                <div class="stats-grid">

                    <div class="stat-card">
                        <p>Receitas cadastradas</p>
                        <div class="stat-number">
                            <?= str_pad($total_receitas, 2, '0', STR_PAD_LEFT) ?><small>Em <?= $total_categorias ?> categorias</small>
                        </div>
                    </div>

                    <div class="stat-card">
                        <p>Chefs no acervo</p>
                        <div class="stat-number">
                            <?= str_pad($total_chefs, 2, '0', STR_PAD_LEFT) ?><small>Autoria em cada preparo</small>
                        </div>
                    </div>

                    <div class="stat-card">
                        <p>Sem vídeo de preparo</p>
                        <div class="stat-number">
                            <?= str_pad($sem_video, 2, '0', STR_PAD_LEFT) ?><small>Complete as referências</small>
                        </div>
                    </div>

                </div>

                <!-- BUSCA E FILTROS -->
                <div class="filters recipe-filters">

                    <form action="home.php" method="get" class="filter-form">

                        <div class="filter-group">

                            <div class="filter-item search-item">
                                <input
                                    type="text"
                                    name="busca"
                                    id="busca"
                                    placeholder="Buscar receita ou ingrediente..."
                                    value="<?= htmlspecialchars($busca) ?>">
                            </div>

                            <div class="filter-item">
                                <select name="chef" id="chef" onchange="this.form.submit()">
                                    <option value="">Chef: todos</option>
                                    <?php foreach ($lista_chefs as $c): ?>
                                        <option value="<?= $c['id'] ?>" <?= ($chef_filtro == $c['id']) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c['nome']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="filter-item">
                                <select name="categoria" id="categoria" onchange="this.form.submit()">
                                    <option value="">Categoria: todas</option>
                                    <?php foreach ($lista_categorias as $cat): ?>
                                        <option value="<?= htmlspecialchars($cat) ?>" <?= ($categoria_filtro === $cat) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($cat) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="filter-actions">
                                <a href="home.php" class="btn-clear" style="display: flex; align-items: center; justify-content: center; text-decoration: none;">Limpar filtros</a>
                            </div>

                        </div>
                    </form>

                    <small class="filter-hint">Combine a busca com chef e categoria para refinar os resultados.</small>
                </div>

                <!-- LISTA DE RECEITAS -->
                <div class="recipe-section-header">
                    <h3>Todas as receitas</h3>
                    <small><?= $total_filtradas ?> <?= $total_filtradas === 1 ? 'resultado' : 'resultados' ?></small>
                </div>

                <div class="recipe-grid">

                    <?php if ($total_filtradas === 0): ?>
                        <p>Nenhuma receita encontrada com esses filtros.</p>
                    <?php else: ?>
                        <?php foreach ($receitas as $r): ?>
                            <div class="recipe-card">
                                <div class="recipe-image recipe-clickable" onclick='abrirReceita(<?= json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                    <img src="<?= htmlspecialchars($r['imagem']) ?>" alt="<?= htmlspecialchars($r['titulo']) ?>">
                                    <span class="recipe-tag"><?= htmlspecialchars($r['categoria']) ?></span>
                                </div>

                                <div class="recipe-info">
                                    <div class="recipe-clickable" onclick='abrirReceita(<?= json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                        <h3><?= htmlspecialchars($r['titulo']) ?></h3>
                                        <p>Por <?= htmlspecialchars($r['chef_nome']) ?></p>
                                        <small><?= htmlspecialchars($r['categoria']) ?></small>
                                    </div>

                                    <div class="recipe-actions">
                                        <a href="editar_receita.php?id=<?= $r['id'] ?>" class="btn-edit">Editar</a>

                                        <a href="#confirmar-exclusao"
                                            class="btn-delete"
                                            onclick="prepararExclusao(<?= $r['id'] ?>, '<?= htmlspecialchars(addslashes($r['titulo'])) ?>', '<?= htmlspecialchars(addslashes($r['chef_nome'])) ?>')">
                                            Excluir
                                        </a>

                                        <?php if (!empty($r['link_video'])): ?>
                                            <a href="<?= htmlspecialchars($r['link_video']) ?>" target="_blank" class="btn-video">Vídeo ↗</a>
                                        <?php else: ?>
                                            <a href="editar_receita.php?id=<?= $r['id'] ?>" class="btn-video">Adicionar link</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                </div>

                <div class="page-footer">
                    <span>Exibindo <?= $total_filtradas ?> de <?= $total_receitas ?> receitas</span>
                </div>

            </div>
        </div>
    </div>

    <!-- BALÃO (MODAL) PARA VER A RECEITA COMPLETA -->
    <dialog id="modal-visualizar-receita">
        <div class="modal-receita-header">
            <img id="view-img" src="" alt="">
            <button type="button" class="modal-fechar-btn" onclick="fecharReceita()">✕</button>
        </div>

        <div class="modal-receita-body">
            <small id="view-categoria" style="color: #8b3e22; font-weight: bold; text-transform: uppercase;"></small>
            <h2 id="view-titulo" style="margin: 4px 0 0;"></h2>

            <div class="modal-receita-meta">
                <span>👨‍🍳 Chef: <strong id="view-chef"></strong></span>
                <span id="view-tempo-wrap">⏱️ <span id="view-tempo"></span></span>
                <span id="view-rendimento-wrap">🍽️ <span id="view-rendimento"></span></span>
            </div>

            <div class="modal-receita-secao">
                <h4>Ingredientes</h4>
                <div id="view-ingredientes" class="modal-receita-texto"></div>
            </div>

            <div class="modal-receita-secao">
                <h4>Modo de preparo</h4>
                <div id="view-preparo" class="modal-receita-texto"></div>
            </div>

            <div class="modal-receita-footer">
                <a id="view-video-btn" href="#" target="_blank" class="btn-primary" style="text-decoration: none;">▶ Assistir vídeo no YouTube</a>
                <a id="view-editar-btn" href="#" class="btn-clear" style="text-decoration: none;">Editar receita</a>
            </div>
        </div>
    </dialog>

    <!-- MENSAGEM DE CONFIRMAÇÃO DE EXCLUSÃO -->
    <div id="confirmar-exclusao" class="modal-overlay">

        <div class="modal-exclusao">

            <div class="modal-icone">!</div>

            <h2>Excluir esta receita?</h2>

            <p>
                "<span id="modal-nome-receita">Receita</span>" será removido da biblioteca.
            </p>

            <p>
                A foto e o link do vídeo também serão excluídos.
                O cadastro de <span id="modal-nome-chef">Chef</span> será mantido.
            </p>

            <strong class="modal-aviso">
                Esta ação não pode ser desfeita.
            </strong>

            <div class="modal-botoes">

                <a href="#" class="modal-cancelar">Cancelar</a>

                <a href="#" id="modal-btn-confirmar" class="modal-excluir">
                    Excluir receita
                </a>

            </div>

        </div>

    </div>

    <script>
        function prepararExclusao(id, titulo, chef) {
            document.getElementById('modal-nome-receita').textContent = titulo;
            document.getElementById('modal-nome-chef').textContent = chef;
            document.getElementById('modal-btn-confirmar').href = 'excluir_receita.php?id=' + id;
        }

        const dialogReceita = document.getElementById('modal-visualizar-receita');

        function abrirReceita(receita) {
            document.getElementById('view-img').src = receita.imagem || '';
            document.getElementById('view-categoria').textContent = receita.categoria || '';
            document.getElementById('view-titulo').textContent = receita.titulo || '';
            document.getElementById('view-chef').textContent = receita.chef_nome || '';

            const tempo = receita.tempo_preparo || receita.tempo || '';
            document.getElementById('view-tempo').textContent = tempo;
            document.getElementById('view-tempo-wrap').style.display = tempo ? 'inline-block' : 'none';

            const rendimento = receita.rendimento || '';
            document.getElementById('view-rendimento').textContent = rendimento;
            document.getElementById('view-rendimento-wrap').style.display = rendimento ? 'inline-block' : 'none';

            document.getElementById('view-ingredientes').textContent = receita.ingredientes || 'Não informado.';
            document.getElementById('view-preparo').textContent = receita.modo_preparo || receita.preparo || 'Não informado.';

            const videoBtn = document.getElementById('view-video-btn');
            if (receita.link_video) {
                videoBtn.href = receita.link_video;
                videoBtn.style.display = 'inline-block';
            } else {
                videoBtn.style.display = 'none';
            }

            document.getElementById('view-editar-btn').href = 'editar_receita.php?id=' + receita.id;

            dialogReceita.showModal();
        }

        function fecharReceita() {
            dialogReceita.close();
        }

        dialogReceita.addEventListener('click', (e) => {
            if (e.target === dialogReceita) {
                fecharReceita();
            }
        });
    </script>
</body>

</html>
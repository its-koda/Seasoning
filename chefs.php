<?php
session_start();
require 'conexao.php';

// 1. PROTEÇÃO DE SESSÃO
if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

// 2. INDICADORES DO TOPO E MENU LATERAL
$total_receitas = $pdo->query("SELECT COUNT(*) FROM receitas")->fetchColumn();
$total_chefs = $pdo->query("SELECT COUNT(*) FROM chefs")->fetchColumn();

// Descobre dinamicamente as colunas da tabela chefs para evitar erros caso alguma não exista
$colunas_chef = $pdo->query("SHOW COLUMNS FROM chefs")->fetchAll(PDO::FETCH_COLUMN);
$tem_especialidade = in_array('especialidade', $colunas_chef);
$col_data = in_array('data_cadastro', $colunas_chef) ? 'data_cadastro' : (in_array('created_at', $colunas_chef) ? 'created_at' : null);

$total_especialidades = $tem_especialidade
    ? $pdo->query("SELECT COUNT(DISTINCT especialidade) FROM chefs WHERE especialidade IS NOT NULL AND especialidade != ''")->fetchColumn()
    : 0;

$lista_especialidades = $tem_especialidade
    ? $pdo->query("SELECT DISTINCT especialidade FROM chefs WHERE especialidade IS NOT NULL AND especialidade != '' ORDER BY especialidade")->fetchAll(PDO::FETCH_COLUMN)
    : [];

// 3. CAPTURA E APLICAÇÃO DOS FILTROS
$busca = trim($_GET['busca'] ?? '');
$especialidade_filtro = $_GET['especialidade'] ?? '';
$ordem = $_GET['ordem'] ?? 'recentes';

$sql = "SELECT c.*, COUNT(r.id) AS total_receitas_chef
        FROM chefs c
        LEFT JOIN receitas r ON r.chef_id = c.id
        WHERE 1=1";
$params = [];

if ($busca !== '') {
    if ($tem_especialidade) {
        $sql .= " AND (c.nome LIKE :busca1 OR c.especialidade LIKE :busca2)";
        $params[':busca1'] = "%$busca%";
        $params[':busca2'] = "%$busca%";
    } else {
        $sql .= " AND c.nome LIKE :busca1";
        $params[':busca1'] = "%$busca%";
    }
}

if ($especialidade_filtro !== '' && $tem_especialidade) {
    $sql .= " AND c.especialidade = :especialidade";
    $params[':especialidade'] = $especialidade_filtro;
}

$sql .= " GROUP BY c.id";

if ($ordem === 'antigos') {
    $sql .= " ORDER BY c.id ASC";
} elseif ($ordem === 'alfabetica') {
    $sql .= " ORDER BY c.nome ASC";
} else {
    $sql .= " ORDER BY c.id DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$chefs = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total_filtrados = count($chefs);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chefs - Tempero</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 100 100%27><text y=%27.9em%27 font-size=%2790%27>🌮</text></svg>">
</head>

<body class="chef-page">

    <div class="chef-layout">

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
        <main class="chef-main">

            <!-- BARRA SUPERIOR -->
            <header class="topbar">

                <div class="breadcrumb">
                    <a href="home.php">Biblioteca</a>
                    <span>/</span>
                    <strong>Chefs</strong>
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

            <!-- ÁREA DA PÁGINA -->
            <section class="chef-content">

                <!-- CABEÇALHO -->
                <div class="chef-header">

                    <div>
                        <p class="chef-eyebrow">
                            CULINÁRIA • SABORES COM AUTORIA
                        </p>

                        <h2>Chefs</h2>

                        <p class="chef-description">
                            Conheça e organize quem transforma ingredientes em histórias.
                        </p>
                    </div>

                    <a href="cadastro_chef.php" class="chef-new-button">＋ Novo chef</a>

                </div>

                <!-- INDICADORES -->
                <div class="chef-stats">

                    <div class="chef-stat-card">
                        <p>Chefs cadastrados</p>

                        <div class="chef-stat-number">
                            <?= str_pad($total_chefs, 2, '0', STR_PAD_LEFT) ?>
                            <small>Talentos da sua cozinha</small>
                        </div>
                    </div>

                    <div class="chef-stat-card">
                        <p>Receitas vinculadas</p>

                        <div class="chef-stat-number">
                            <?= str_pad($total_receitas, 2, '0', STR_PAD_LEFT) ?>
                            <small>Sabores com autoria</small>
                        </div>
                    </div>

                    <div class="chef-stat-card">
                        <p>Especialidades</p>

                        <div class="chef-stat-number">
                            <?= str_pad($total_especialidades, 2, '0', STR_PAD_LEFT) ?>
                            <small>Uma cozinha diversa</small>
                        </div>
                    </div>

                </div>

                <!-- BUSCA E FILTROS -->
                <div class="chef-filters">

                    <form action="chefs.php" method="get">

                        <div class="chef-filter-group">

                            <div class="chef-search">
                                <input
                                    type="text"
                                    name="busca"
                                    placeholder="Buscar por nome ou especialidade..."
                                    value="<?= htmlspecialchars($busca) ?>">
                            </div>

                            <div class="chef-select">
                                <select name="especialidade" onchange="this.form.submit()">
                                    <option value="">Especialidade: todas</option>
                                    <?php foreach ($lista_especialidades as $esp): ?>
                                        <option value="<?= htmlspecialchars($esp) ?>" <?= ($especialidade_filtro === $esp) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($esp) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="chef-order">
                                <select name="ordem" onchange="this.form.submit()">
                                    <option value="recentes" <?= ($ordem === 'recentes') ? 'selected' : '' ?>>Mais recentes</option>
                                    <option value="antigos" <?= ($ordem === 'antigos') ? 'selected' : '' ?>>Mais antigos</option>
                                    <option value="alfabetica" <?= ($ordem === 'alfabetica') ? 'selected' : '' ?>>Ordem alfabética</option>
                                </select>
                            </div>

                        </div>

                    </form>

                </div>

                <!-- TÍTULO DA LISTA -->
                <div class="chef-list-header">

                    <h3>Todos os chefs</h3>
                    <small><?= $total_filtrados ?> <?= $total_filtrados === 1 ? 'resultado' : 'resultados' ?></small>

                </div>

                <!-- TABELA DE CHEFS -->
                <div class="chef-table-container">

                    <table class="chef-table">

                        <thead>
                            <tr>
                                <th>NOME DO CHEF</th>
                                <th>ESPECIALIDADE</th>
                                <th>RECEITAS</th>
                                <th>CADASTRO</th>
                                <th>AÇÕES</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if ($total_filtrados === 0): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 20px;">
                                        Nenhum chef encontrado com esses filtros.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($chefs as $c): ?>
                                    <?php
                                    $qtd_rec = (int)$c['total_receitas_chef'];
                                    $data_exibir = '—';
                                    if ($col_data && !empty($c[$col_data])) {
                                        $timestamp = strtotime($c[$col_data]);
                                        if ($timestamp) {
                                            $data_exibir = date('d/m/Y', $timestamp);
                                        }
                                    }
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($c['nome']) ?></strong>
                                            <a href="editar_chef.php?id=<?= $c['id'] ?>">Ver perfil e receitas →</a>
                                        </td>

                                        <td><?= htmlspecialchars($c['especialidade'] ?? 'Não informada') ?></td>

                                        <td><?= $qtd_rec ?> <?= $qtd_rec === 1 ? 'receita' : 'receitas' ?></td>

                                        <td><?= $data_exibir ?></td>

                                        <td class="chef-actions">
                                            <a href="editar_chef.php?id=<?= $c['id'] ?>" class="chef-edit">Editar</a>

                                            <?php if ($qtd_rec > 0): ?>
                                                <a href="#"
                                                    class="chef-delete"
                                                    onclick="alert('Não é possível excluir <?= htmlspecialchars(addslashes($c['nome'])) ?> porque possui <?= $qtd_rec ?> receita(s) vinculada(s). Remova ou transfira as receitas primeiro.'); return false;"
                                                    style="opacity: 0.5;">
                                                    Excluir
                                                </a>
                                            <?php else: ?>
                                                <a href="excluir_chef.php?id=<?= $c['id'] ?>"
                                                    class="chef-delete"
                                                    onclick="return confirm('Tem certeza que deseja excluir o chef <?= htmlspecialchars(addslashes($c['nome'])) ?>? Esta ação não pode ser desfeita.');">
                                                    Excluir
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <!-- AVISO INFORMATIVO -->
                <div class="chef-notice">

                    <strong>Chefs e receitas, sempre conectados.</strong>

                    <p>
                        Para excluir um chef, remova ou transfira primeiro as receitas vinculadas.
                    </p>

                </div>

                <!-- RODAPÉ -->
                <footer class="chef-footer">
                    <span>Exibindo <?= $total_filtrados ?> de <?= $total_chefs ?> chefs</span>
                </footer>

            </section>

        </main>

    </div>

</body>

</html>
<?php
session_start();
require 'conexao.php';

$erro = '';

// Verifica se o formulário foi enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario']);
    $senha = $_POST['senha'];

    $stmt = $pdo->prepare("SELECT id, usuario, senha_hash FROM usuarios WHERE usuario = :usuario LIMIT 1");
    $stmt->execute([':usuario' => $usuario]);
    $dados = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($dados && $senha === $dados['senha_hash']) {
        $_SESSION['usuario_id'] = $dados['id'];
        $_SESSION['usuario_nome'] = $dados['usuario'];

        header("Location: home.php");
        exit;
    } else {
        // Diagnóstico exato do que está acontecendo:
        $todos = $pdo->query("SELECT usuario, senha_hash FROM usuarios")->fetchAll();
        $erro = "Digitado: user=['$usuario'] senha=['$senha'] | No banco: " . json_encode($todos);
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Tempero</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <main class="auth-layout">

        <!-- LADO ESQUERDO -->
        <section class="brand-panel">
            <div class="brand-content">
                <a href="index.php" class="logo">tempero</a>
                <span class="logo-caption">O SEU SITE DE CULINÁRIA</span>

                <div class="hero-copy">
                    <p class="eyebrow">BEM-VINDO AO TEMPERO</p>
                    <h1>Receitas que<br>merecem ficar.</h1>
                    <p class="hero-description">
                        Organize os sabores da sua cozinha e descubra
                        receitas que tornam todo preparo ainda mais especial.
                    </p>
                </div>

                <div class="features">
                    <p class="features-title">UM UNIVERSO PARA VOCÊ</p>
                    <div class="feature">
                        <span>01</span>
                        <div>
                            <strong>Chefs com autoria</strong>
                            <small>Um perfil para cada talento.</small>
                        </div>
                    </div>
                    <div class="feature">
                        <span>02</span>
                        <div>
                            <strong>Receitas completas</strong>
                            <small>Ingredientes, medidas e preparo.</small>
                        </div>
                    </div>
                    <div class="feature">
                        <span>03</span>
                        <div>
                            <strong>Referências à mão</strong>
                            <small>Salve e revisite suas receitas.</small>
                        </div>
                    </div>
                </div>

                <p class="panel-footer">Da cozinha para o seu acervo.</p>
            </div>
        </section>

        <!-- LADO DIREITO -->
        <section class="form-panel">
            <div class="form-container">
                <p class="eyebrow">ÁREA DE ACESSO RESTRITA</p>
                <h2>Bem-vindo à cozinha</h2>
                <p class="form-intro">Entre com seu usuário para continuar.</p>

                <!-- Exibe mensagem de erro caso falhe o login -->
                <?php if (!empty($erro)): ?>
                    <p style="color: #d9534f; font-weight: bold; margin-bottom: 15px;">
                        <?= htmlspecialchars($erro) ?>
                    </p>
                <?php endif; ?>

                <form action="" method="POST">
                    <label for="usuario">Usuário</label>
                    <input
                        type="text"
                        id="usuario"
                        name="usuario"
                        placeholder="Seu usuário ou e-mail"
                        required>

                    <label for="senha">Senha</label>
                    <input
                        type="password"
                        id="senha"
                        name="senha"
                        placeholder="Digite sua senha"
                        required>

                    <button type="submit" class="submit-button">Entrar no home</button>

                    <p class="form-note">Precisa de acesso? Entre em contato com a equipe.</p>

                    <div class="security-note">
                        <span class="lock-icon">♧</span>
                        <div>
                            <strong>Acesso restrito</strong>
                            <small>Todos os seus dados permanecem seguros.</small>
                        </div>
                    </div>
                </form>
            </div>
        </section>

    </main>

</body>

</html>
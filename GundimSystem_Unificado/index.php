<?php
// index.php
session_start();
require_once 'db.php';
// redireciona se já logado
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    if ($email === '' || $senha === '') {
        $message = 'Preencha e-mail e senha.';
    } else {
        $stmt = $conn->prepare("SELECT id, nome, senha FROM usuarios WHERE email = ? LIMIT 1");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            if (password_verify($senha, $row['senha'])) {
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['user_name'] = $row['nome'];
                header("Location: dashboard.php");
                exit;
            } else {
                $message = 'Credenciais inválidas.';
            }
        } else {
            $message = 'Usuário não encontrado.';
        }
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Locadora — Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
:root{
    --bg:#071026;
    --card:#0b1420;
    --accent:#6ee7b7;
    --text:#ffffff;
}
body{
    background:linear-gradient(180deg,#050914,#071026);
    color:var(--text);
    font-family:Inter,system-ui,Arial;
    margin:0;
    height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
}
.card-auth{
    width:100%;
    max-width:900px;
    border-radius:16px;
    background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
    box-shadow:0 15px 40px rgba(2,6,23,0.8);
    overflow:hidden;
    display:flex;
    flex-direction:row;
}
.left{
    flex:1;
    padding:0;
    background-image:url('casinha.png');
    background-size:contain;
    background-position:center;
    background-repeat:no-repeat;
    background-color:transparent;
    min-height:380px;
    display:flex;
    align-items:center;
    justify-content:center;
}
.right{
    flex:1.1;
    padding:40px;
    background:transparent;
    display:flex;
    flex-direction:column;
    justify-content:center;
    gap:16px;
}
h2{
    color:var(--text);
    margin:0 0 8px;
    font-size:1.8rem;
}
p{
    margin:0 0 16px;
    color:#b9c5cf;
    font-size:0.95rem;
}
.input{
    background:transparent;
    border:1px solid rgba(255,255,255,0.08);
    color:var(--text);
    border-radius:10px;
    padding:12px 14px;
    font-size:1rem;
    width:100%;
    transition:border 0.2s;
}
.input:focus{
    outline:none;
    border-color:var(--accent);
    box-shadow:0 0 0 3px rgba(110,231,183,0.2);
}
.btn-accent{
    background:linear-gradient(90deg,var(--accent),#3dd9a0);
    color:#012018;
    border:none;
    border-radius:10px;
    padding:12px 24px;
    font-weight:600;
    cursor:pointer;
    transition:transform 0.2s;
}
.btn-accent:hover{
    transform:translateY(-1px);
}
.message{
    background:rgba(255,0,0,0.08);
    color:#ffb5b5;
    padding:12px;
    border-radius:10px;
    font-size:0.9rem;
}
a.link{
    color:var(--accent);
    text-decoration:none;
    font-size:0.9rem;
}
a.link:hover{
    text-decoration:underline;
}
.form-footer{
    margin-top:20px;
    color:#8f9aa3;
    font-size:0.85rem;
}
@media(max-width:880px){
    .card-auth{
        flex-direction:column;
        max-width:420px;
    }
    .left{
        min-height:180px;
        background-size:80px;
    }
    .right{
        padding:30px 24px;
        text-align:center;
    }
    h2{
        font-size:1.6rem;
    }
}
</style>
</head>
<body>

<div class="card-auth">
  <!-- IMAGEM DE FUNDO CENTRALIZADA -->
  <div class="left"></div>

  <!-- FORMULÁRIO CENTRALIZADO -->
  <div class="right">
    <h2>Bem-vindo</h2>
    <p>Entre com seu e-mail e senha</p>

    <?php if($message): ?>
      <div class="message"><?=htmlspecialchars($message)?></div>
    <?php endif; ?>

    <form method="post" class="d-flex flex-column gap-3">
      <input class="input" type="email" name="email" placeholder="E-mail" required>
      <input class="input" type="password" name="senha" placeholder="Senha" required>
      
      <div class="d-flex justify-content-between align-items-center mt-2">
        <button class="btn btn-accent">Entrar</button>
        <a class="link" href="registro.php">Criar conta</a>
      </div>
    </form>

  
  </div>
</div>

</body>
</html>
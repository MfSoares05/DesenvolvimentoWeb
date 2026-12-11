<?php
// header.php - incluir no topo de páginas internas
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Locadora</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <style>
    :root{
      --bg:#061022; --panel:#071026; --card:#071428; --accent:#6ee7b7; --text:#ffffff; --muted:#9aa6b2;
    }
    *{box-sizing:border-box}
    body{margin:0;background:linear-gradient(180deg,#050814,#071026);color:var(--text);font-family:Inter,system-ui,Arial}
    .app-wrap{display:flex;min-height:100vh}
    
    /* SIDEBAR */
    .sidebar{
      width:72px;
      background:linear-gradient(180deg, rgba(255,255,255,0.02), rgba(255,255,255,0.01));
      border-right:1px solid rgba(255,255,255,0.02);
      transition:width .22s;
      overflow:visible;
      display:flex;
      flex-direction:column;
    }
    .sidebar:hover{width:220px}
    
    /* LOGO COM IMAGEM */
    .side-top{
      padding:18px;
      display:flex;
      align-items:center;
      gap:10px;
    }
    .brand-logo{
      width:40px;
      height:40px;
      border-radius:10px;
      object-fit:contain;
      background:#0f1a2a;
      padding:4px;
      box-shadow:0 4px 12px rgba(0,0,0,0.3);
      transition:transform 0.2s;
    }
    .sidebar:hover .brand-logo{
      transform:scale(1.08);
    }
    .brand-text{
      display:none;
      flex-direction:column;
    }
    .sidebar:hover .brand-text{
      display:flex;
    }
    .brand-text div:first-child{
      font-size:14px;
      font-weight:700;
      color:var(--text);
    }
    .brand-text .small{
      color:var(--accent);
      font-weight:600;
    }

    /* MENU */
    .nav{
      display:flex;
      flex-direction:column;
      gap:6px;
      padding:8px;
    }
    .nav a{
      display:flex;
      align-items:center;
      gap:12px;
      padding:10px;
      border-radius:8px;
      color:var(--text);
      text-decoration:none;
      transition:background 0.2s;
    }
    .nav a .label{
      display:none;
      font-weight:700;
      color:var(--text);
    }
    .sidebar:hover .nav a .label{
      display:inline;
    }
    .nav a:hover{
      background:rgba(255,255,255,0.02);
    }
    .nav a i{
      width:24px;
      text-align:center;
      font-size:1.1rem;
    }

    .footer-side{
      margin-top:auto;
      padding:12px;
      color:var(--muted);
    }

    .main-area{flex:1;display:flex;flex-direction:column}
    .topbar{
      display:flex;
      align-items:center;
      justify-content:space-between;
      padding:14px 18px;
      border-bottom:1px solid rgba(255,255,255,0.02);
    }
    .content{padding:20px}
    .card{
      background:linear-gradient(180deg, rgba(255,255,255,0.01), rgba(255,255,255,0.005));
      border-radius:12px;
      padding:16px;
      border:1px solid rgba(255,255,255,0.02);
    }
    .small{color:var(--muted);font-size:13px}
    .kpi{display:flex;gap:12px;flex-wrap:wrap}
    .kpi .item{min-width:180px;padding:14px;border-radius:10px;background:rgba(255,255,255,0.01)}
    .table{width:100%;border-collapse:collapse}
    .table th,.table td{padding:10px;border-bottom:1px solid rgba(255,255,255,0.02);text-align:left}
    .btn-accent{background:linear-gradient(90deg,var(--accent),#3dd9a0);color:#012018;border:none}
  </style>
</head>
<body>
<div class="app-wrap">
  <aside class="sidebar" aria-label="Menu lateral">
    <!-- LOGO COM IMAGEM logo.png -->
    <div class="side-top">
      <img src="logo.png" alt="Logo Locadora" class="brand-logo">
      <div class="brand-text">
        <div>GundimSystem</div>
        <div class="small">Gestão</div>
      </div>
    </div>

    <!-- MENU -->
    <nav class="nav" role="navigation">
      <a href="dashboard.php"><i class="fa-solid fa-chart-pie"></i><span class="label">Dashboard</span></a>
      <a href="clientes.php"><i class="fa-solid fa-users"></i><span class="label">Clientes</span></a>
      <a href="equipamentos.php"><i class="fa-solid fa-boxes-stacked"></i><span class="label">Equipamentos</span></a>
      <a href="locacao.php"><i class="fa-solid fa-truck-ramp-box"></i><span class="label">Locações</span></a>
      <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i><span class="label">Sair</span></a>
    </nav>

    <!-- RODAPÉ DO SIDEBAR -->
    <div class="footer-side">
      <div class="small">Logado como</div>
      <div style="margin-top:6px;font-weight:700"><?= htmlspecialchars($_SESSION['user_name'] ?? '') ?></div>
    </div>
  </aside>

  <main class="main-area">
    <header class="topbar">
      <div>
        <h4 style="margin:0">Painel</h4>
        <div class="small">Visão rápida</div>
      </div>
      <div class="d-flex align-items-center gap-3">
        <div class="small">Olá, <strong><?= htmlspecialchars($_SESSION['user_name'] ?? '') ?></strong></div>
      </div>
    </header>
    <div class="content">
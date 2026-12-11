<?php
require_once 'db.php';

// Obtém o ID da locação via GET
$id = intval($_GET['id'] ?? 0);
if (!$id) {
    echo "<p>Locação inválida.</p>";
    exit;
}

// Busca os dados da locação e do cliente
$loc = $conn->query("
    SELECT 
        l.*, 
        c.nome AS cliente_nome, 
        c.cpf, 
        c.telefone, 
        c.email
    FROM locacoes l
    LEFT JOIN clientes c ON l.cliente_id = c.id
    WHERE l.id = $id
")->fetch_assoc();

if (!$loc) {
    echo "<p>Locação não encontrada.</p>";
    exit;
}

// Busca os itens da locação (equipamentos)
$itens = $conn->query("
    SELECT 
        li.*, 
        e.nome AS equipamento_nome
    FROM locacao_itens li
    JOIN equipamentos e ON li.equipamento_id = e.id
    WHERE li.locacao_id = $id
");

// Calcula o número de dias entre data_inicio e data_fim
$dias = max(1, ceil((strtotime($loc['data_fim']) - strtotime($loc['data_inicio'])) / (60 * 60 * 24)));
?>

<div class="p-3">
    <!-- Dados do cliente -->
    <div class="mb-3 border-bottom border-secondary pb-2">
        <h5><i class="fa-solid fa-user me-2"></i>Cliente</h5>
        <p class="mb-1">
            <strong><?= htmlspecialchars($loc['cliente_nome']) ?></strong>
        </p>
        <small>
            CPF: <?= htmlspecialchars($loc['cpf']) ?> |
            Telefone: <?= htmlspecialchars($loc['telefone'] ?? '-') ?> |
            Email: <?= htmlspecialchars($loc['email'] ?? '-') ?>
        </small>
    </div>

    <!-- Período da locação -->
    <div class="mb-3 border-bottom border-secondary pb-2">
        <h5><i class="fa-solid fa-calendar-days me-2"></i>Período da Locação</h5>
        <p>
            <?= date('d/m/Y', strtotime($loc['data_inicio'])) ?> até 
            <?= date('d/m/Y', strtotime($loc['data_fim'])) ?> 
            (<?= $dias ?> dia<?= $dias > 1 ? 's' : '' ?>)
        </p>
        <p>
            <strong>Endereço:</strong> <?= htmlspecialchars($loc['endereco']) ?>
        </p>
    </div>

    <!-- Tabela de equipamentos -->
    <div class="mb-3">
        <h5><i class="fa-solid fa-toolbox me-2"></i>Equipamentos Locados</h5>
        <div class="table-responsive">
            <table class="table table-dark table-striped table-bordered align-middle text-center">
                <thead class="table-secondary text-dark">
                    <tr>
                        <th>Equipamento</th>
                        <th>Quantidade</th>
                        <th>Valor Diária (R$)</th>
                        <th>Total (R$)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $totalGeral = 0;
                    while ($i = $itens->fetch_assoc()) { 
                        // Calcula o total de cada item (quantidade * valor_unitário * dias)
                        $totalItem = $i['quantidade'] * $i['valor_unitario'] * $dias;
                        $totalGeral += $totalItem;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($i['equipamento_nome']) ?></td>
                        <td><?= $i['quantidade'] ?></td>
                        <td><?= number_format($i['valor_unitario'], 2, ',', '.') ?></td>
                        <td><?= number_format($totalItem, 2, ',', '.') ?></td>
                    </tr>
                    <?php } ?>
                    <tr class="table-secondary text-dark">
                        <th colspan="3" class="text-end">
                            Total Geral (<?= $dias ?> dia<?= $dias > 1 ? 's' : '' ?>)
                        </th>
                        <th><?= number_format($totalGeral, 2, ',', '.') ?></th>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Status da locação -->
    <div class="text-end">
        <span class="badge bg-<?= 
            $loc['status'] === 'ativa' ? 'warning' : 
            ($loc['status'] === 'concluida' ? 'success' : 'danger') 
        ?> fs-6 px-3 py-2">
            <?= ucfirst($loc['status']) ?>
        </span>
    </div>
</div>

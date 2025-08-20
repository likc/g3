<?php
require_once '../includes/auth.php';
require_once '../includes/email.php';

// Verificar se é admin
requireAdmin();

$auth = getAuth();
$user = $auth->getUser();
$db = getDB();
$emailSystem = getEmailSystem();

$action = $_GET['action'] ?? 'dashboard';
$message = '';
$error = '';

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    switch ($_POST['action']) {
        case 'send_newsletter':
            $subject = trim($_POST['subject'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $recipientType = $_POST['recipient_type'] ?? 'all';
            
            if (empty($subject) || empty($content)) {
                $error = 'Assunto e conteúdo são obrigatórios.';
            } else {
                try {
                    // Preparar lista de destinatários
                    $recipients = [];
                    
                    if ($recipientType === 'all') {
                        $recipients = $db->fetchAll(
                            "SELECT email, name FROM newsletter_subscribers WHERE status = 'active'"
                        );
                    } elseif ($recipientType === 'customers') {
                        $recipients = $db->fetchAll(
                            "SELECT email, name FROM users WHERE role = 'customer'"
                        );
                    } elseif ($recipientType === 'test') {
                        $recipients = [
                            ['email' => $user['email'], 'name' => $user['name']]
                        ];
                    }
                    
                    if (empty($recipients)) {
                        $error = 'Nenhum destinatário encontrado.';
                    } else {
                        // Enviar newsletter
                        $result = $emailSystem->sendNewsletter($subject, $content, $recipients);
                        
                        if ($result['success'] > 0) {
                            $message = "Newsletter enviada com sucesso! {$result['success']} emails enviados";
                            if ($result['failed'] > 0) {
                                $message .= ", {$result['failed']} falharam.";
                            }
                        } else {
                            $error = 'Falha ao enviar newsletter. Verifique as configurações de email.';
                        }
                    }
                } catch (Exception $e) {
                    $error = 'Erro ao enviar newsletter: ' . $e->getMessage();
                }
            }
            break;
            
        case 'export_subscribers':
            $subscribers = $db->fetchAll(
                "SELECT email, name, subscribed_at, status FROM newsletter_subscribers ORDER BY subscribed_at DESC"
            );
            
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="newsletter_subscribers_' . date('Y-m-d') . '.csv"');
            
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Email', 'Nome', 'Data de Inscrição', 'Status']);
            
            foreach ($subscribers as $subscriber) {
                fputcsv($output, [
                    $subscriber['email'],
                    $subscriber['name'],
                    date('d/m/Y H:i', strtotime($subscriber['subscribed_at'])),
                    $subscriber['status']
                ]);
            }
            
            fclose($output);
            exit;
            
        case 'remove_subscriber':
            $email = trim($_POST['email'] ?? '');
            if ($email) {
                try {
                    $db->update('newsletter_subscribers', ['status' => 'unsubscribed'], 'email = ?', [$email]);
                    $message = 'Assinante removido da newsletter.';
                } catch (Exception $e) {
                    $error = 'Erro ao remover assinante.';
                }
            }
            break;
    }
}

// Buscar estatísticas
$stats = $emailSystem->getEmailStats();

$newsletterStats = [
    'total_subscribers' => $db->fetch("SELECT COUNT(*) as count FROM newsletter_subscribers WHERE status = 'active'")['count'],
    'total_unsubscribed' => $db->fetch("SELECT COUNT(*) as count FROM newsletter_subscribers WHERE status = 'unsubscribed'")['count'],
    'new_today' => $db->fetch("SELECT COUNT(*) as count FROM newsletter_subscribers WHERE DATE(subscribed_at) = CURDATE() AND status = 'active'")['count'],
    'new_week' => $db->fetch("SELECT COUNT(*) as count FROM newsletter_subscribers WHERE subscribed_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND status = 'active'")['count']
];

// Buscar assinantes recentes
$recentSubscribers = $db->fetchAll(
    "SELECT * FROM newsletter_subscribers ORDER BY subscribed_at DESC LIMIT 10"
);

// Buscar histórico de emails
$emailHistory = $db->fetchAll(
    "SELECT * FROM email_logs WHERE template = 'newsletter' ORDER BY sent_at DESC LIMIT 20"
);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Newsletter - Gourmeria.jp</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f8f9fa;
        }
        
        .admin-layout {
            display: grid;
            grid-template-columns: 250px 1fr;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar {
            background: linear-gradient(180deg, #2c1810 0%, #1a0e08 100%);
            color: white;
            padding: 2rem 0;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 0 2rem 2rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .admin-logo {
            font-size: 1.5rem;
            font-weight: bold;
            color: #d4af37;
            margin-bottom: 0.5rem;
        }
        
        .nav-menu {
            list-style: none;
            padding: 2rem 0;
        }
        
        .nav-menu li {
            margin-bottom: 0.25rem;
        }
        
        .nav-menu a {
            display: block;
            padding: 1rem 2rem;
            color: white;
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .nav-menu a:hover,
        .nav-menu a.active {
            background: rgba(212, 175, 55, 0.1);
            border-left-color: #d4af37;
            color: #d4af37;
        }
        
        .nav-menu i {
            width: 20px;
            margin-right: 0.5rem;
        }
        
        /* Main Content */
        .main-content {
            background: #f8f9fa;
            overflow-y: auto;
        }
        
        .top-bar {
            background: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title {
            color: #2c1810;
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .top-actions {
            display: flex;
            gap: 1rem;
        }
        
        .content-area {
            padding: 2rem;
        }
        
        /* Tabs */
        .tabs {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }
        
        .tab-headers {
            display: flex;
            background: #f8f9fa;
            border-bottom: 1px solid #e1e1e1;
        }
        
        .tab-header {
            flex: 1;
            padding: 1rem 2rem;
            text-align: center;
            background: none;
            border: none;
            cursor: pointer;
            color: #666;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        .tab-header:hover,
        .tab-header.active {
            background: #d4af37;
            color: white;
        }
        
        .tab-content {
            padding: 2rem;
        }
        
        .tab-pane {
            display: none;
        }
        
        .tab-pane.active {
            display: block;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            text-align: center;
            border-left: 4px solid #d4af37;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2c1810;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        /* Forms */
        .form-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.8rem;
            border: 2px solid #e1e1e1;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .form-group textarea {
            min-height: 200px;
            resize: vertical;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #d4af37;
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }
        
        .btn {
            display: inline-block;
            padding: 0.8rem 1.5rem;
            background: #d4af37;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .btn:hover {
            background: #b8941f;
            color: white;
            text-decoration: none;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #545b62;
        }
        
        .btn-danger {
            background: #e74c3c;
        }
        
        .btn-danger:hover {
            background: #c0392b;
        }
        
        .btn-success {
            background: #27ae60;
        }
        
        .btn-success:hover {
            background: #229954;
        }
        
        /* Tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .data-table th,
        .data-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .data-table th {
            background: #f8f9fa;
            color: #2c1810;
            font-weight: bold;
            font-size: 0.9rem;
        }
        
        .data-table tr:hover {
            background: #f8f9fa;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-unsubscribed {
            background: #f8d7da;
            color: #721c24;
        }
        
        .status-sent {
            background: #d4edda;
            color: #155724;
        }
        
        .status-failed {
            background: #f8d7da;
            color: #721c24;
        }
        
        /* Newsletter Editor */
        .newsletter-editor {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .editor-toolbar {
            margin-bottom: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .editor-btn {
            background: #d4af37;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        
        .editor-btn:hover {
            background: #b8941f;
        }
        
        .template-section {
            margin-bottom: 2rem;
        }
        
        .template-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
        }
        
        .template-card {
            background: #f8f9fa;
            border: 2px solid #e1e1e1;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .template-card:hover,
        .template-card.selected {
            border-color: #d4af37;
            background: #fef9e7;
        }
        
        .preview-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 2rem;
            margin-top: 2rem;
        }
        
        .preview-title {
            color: #2c1810;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .preview-content {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            border: 1px solid #e1e1e1;
            min-height: 200px;
        }
        
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .help-text {
            font-size: 0.9rem;
            color: #666;
            margin-top: 0.25rem;
        }
        
        .required {
            color: #e74c3c;
        }
        
        @media (max-width: 1024px) {
            .admin-layout {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                display: none;
            }
            
            .tab-headers {
                flex-wrap: wrap;
            }
            
            .tab-header {
                flex: none;
                min-width: 150px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="admin-logo">Gourmeria</div>
            </div>
            
            <nav>
                <ul class="nav-menu">
                    <li><a href="/admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="/admin/orders.php"><i class="fas fa-box"></i> Pedidos</a></li>
                    <li><a href="/admin/products.php"><i class="fas fa-shopping-bag"></i> Produtos</a></li>
                    <li><a href="/admin/customers.php"><i class="fas fa-users"></i> Clientes</a></li>
                    <li><a href="/admin/coupons.php"><i class="fas fa-ticket-alt"></i> Cupons</a></li>
                    <li><a href="/admin/newsletter.php" class="active"><i class="fas fa-envelope"></i> Newsletter</a></li>
                    <li><a href="/admin/settings.php"><i class="fas fa-cog"></i> Configurações</a></li>
                </ul>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <div class="top-bar">
                <h1 class="page-title">
                    <i class="fas fa-envelope"></i> Gestão de Newsletter
                </h1>
                <div class="top-actions">
                    <a href="/admin/settings.php?tab=email" class="btn btn-secondary">
                        <i class="fas fa-cog"></i> Configurações Email
                    </a>
                </div>
            </div>

            <div class="content-area">
                <!-- Alerts -->
                <?php if ($message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <!-- Tabs -->
                <div class="tabs">
                    <div class="tab-headers">
                        <a href="?action=dashboard" class="tab-header <?= $action === 'dashboard' ? 'active' : '' ?>">
                            <i class="fas fa-chart-line"></i> Dashboard
                        </a>
                        <a href="?action=send" class="tab-header <?= $action === 'send' ? 'active' : '' ?>">
                            <i class="fas fa-paper-plane"></i> Enviar Newsletter
                        </a>
                        <a href="?action=subscribers" class="tab-header <?= $action === 'subscribers' ? 'active' : '' ?>">
                            <i class="fas fa-users"></i> Assinantes
                        </a>
                        <a href="?action=history" class="tab-header <?= $action === 'history' ? 'active' : '' ?>">
                            <i class="fas fa-history"></i> Histórico
                        </a>
                    </div>

                    <div class="tab-content">
                        <!-- Dashboard -->
                        <div class="tab-pane <?= $action === 'dashboard' ? 'active' : '' ?>">
                            <!-- Stats -->
                            <div class="stats-grid">
                                <div class="stat-card">
                                    <div class="stat-number"><?= $newsletterStats['total_subscribers'] ?></div>
                                    <div class="stat-label">Total de Assinantes</div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-number"><?= $newsletterStats['new_today'] ?></div>
                                    <div class="stat-label">Novos Hoje</div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-number"><?= $newsletterStats['new_week'] ?></div>
                                    <div class="stat-label">Novos esta Semana</div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-number"><?= $stats['today'] ?></div>
                                    <div class="stat-label">Emails Enviados Hoje</div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-number"><?= $stats['month'] ?></div>
                                    <div class="stat-label">Emails Enviados este Mês</div>
                                </div>
                                <div class="stat-card">
                                    <div class="stat-number"><?= number_format($stats['failure_rate'], 1) ?>%</div>
                                    <div class="stat-label">Taxa de Falha (30 dias)</div>
                                </div>
                            </div>

                            <!-- Recent Subscribers -->
                            <div class="form-section">
                                <h3 style="margin-bottom: 1rem; color: #2c1810;">
                                    <i class="fas fa-user-plus"></i> Assinantes Recentes
                                </h3>
                                
                                <?php if (!empty($recentSubscribers)): ?>
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Email</th>
                                                <th>Nome</th>
                                                <th>Data</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentSubscribers as $subscriber): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($subscriber['email']) ?></td>
                                                <td><?= htmlspecialchars($subscriber['name'] ?: 'N/A') ?></td>
                                                <td><?= date('d/m/Y H:i', strtotime($subscriber['subscribed_at'])) ?></td>
                                                <td>
                                                    <span class="status-badge status-<?= $subscriber['status'] ?>">
                                                        <?= ucfirst($subscriber['status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else: ?>
                                    <p style="text-align: center; color: #666; padding: 2rem;">
                                        Nenhum assinante ainda.
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Send Newsletter -->
                        <div class="tab-pane <?= $action === 'send' ? 'active' : '' ?>">
                            <div class="newsletter-editor">
                                <h3 style="margin-bottom: 1rem; color: #2c1810;">
                                    <i class="fas fa-edit"></i> Criar Nova Newsletter
                                </h3>
                                
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="send_newsletter">
                                    
                                    <div class="form-group">
                                        <label for="subject">Assunto <span class="required">*</span></label>
                                        <input type="text" id="subject" name="subject" required
                                               placeholder="Digite o assunto da newsletter">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="recipient_type">Destinatários</label>
                                        <select id="recipient_type" name="recipient_type">
                                            <option value="all">Todos os Assinantes da Newsletter</option>
                                            <option value="customers">Todos os Clientes Cadastrados</option>
                                            <option value="test">Apenas Email de Teste (meu email)</option>
                                        </select>
                                        <div class="help-text">Escolha quem receberá a newsletter</div>
                                    </div>
                                    
                                    <!-- Template Selection -->
                                    <div class="template-section">
                                        <label>Templates Disponíveis</label>
                                        <div class="template-grid">
                                            <div class="template-card" onclick="selectTemplate('promotional')">
                                                <i class="fas fa-percentage" style="font-size: 2rem; color: #d4af37; margin-bottom: 0.5rem;"></i>
                                                <h4>Promocional</h4>
                                                <p>Para ofertas e descontos</p>
                                            </div>
                                            <div class="template-card" onclick="selectTemplate('product')">
                                                <i class="fas fa-shopping-bag" style="font-size: 2rem; color: #d4af37; margin-bottom: 0.5rem;"></i>
                                                <h4>Novo Produto</h4>
                                                <p>Lançamento de produtos</p>
                                            </div>
                                            <div class="template-card" onclick="selectTemplate('news')">
                                                <i class="fas fa-newspaper" style="font-size: 2rem; color: #d4af37; margin-bottom: 0.5rem;"></i>
                                                <h4>Notícias</h4>
                                                <p>Atualizações da empresa</p>
                                            </div>
                                            <div class="template-card selected" onclick="selectTemplate('custom')">
                                                <i class="fas fa-paint-brush" style="font-size: 2rem; color: #d4af37; margin-bottom: 0.5rem;"></i>
                                                <h4>Personalizado</h4>
                                                <p>Criar do zero</p>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Editor Toolbar -->
                                    <div class="editor-toolbar">
                                        <button type="button" class="editor-btn" onclick="insertText('<h2>', '</h2>')">
                                            <i class="fas fa-heading"></i> Título
                                        </button>
                                        <button type="button" class="editor-btn" onclick="insertText('<strong>', '</strong>')">
                                            <i class="fas fa-bold"></i> Negrito
                                        </button>
                                        <button type="button" class="editor-btn" onclick="insertText('<p>', '</p>')">
                                            <i class="fas fa-paragraph"></i> Parágrafo
                                        </button>
                                        <button type="button" class="editor-btn" onclick="insertText('<a href=\'#\'>', '</a>')">
                                            <i class="fas fa-link"></i> Link
                                        </button>
                                        <button type="button" class="editor-btn" onclick="insertVariable('{{name}}')">
                                            <i class="fas fa-user"></i> Nome
                                        </button>
                                        <button type="button" class="editor-btn" onclick="insertVariable('{{email}}')">
                                            <i class="fas fa-envelope"></i> Email
                                        </button>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="content">Conteúdo da Newsletter <span class="required">*</span></label>
                                        <textarea id="content" name="content" rows="15" required
                                                  placeholder="Digite o conteúdo da newsletter aqui. Use HTML para formatação."></textarea>
                                        <div class="help-text">
                                            Use {{name}} para inserir o nome do destinatário e {{email}} para o email.
                                            HTML é suportado para formatação.
                                        </div>
                                    </div>
                                    
                                    <!-- Preview -->
                                    <div class="preview-section">
                                        <h4 class="preview-title">
                                            <i class="fas fa-eye"></i> Prévia da Newsletter
                                        </h4>
                                        <div class="preview-content" id="preview-content">
                                            <p style="color: #666;">Digite o conteúdo acima para ver a prévia...</p>
                                        </div>
                                    </div>
                                    
                                    <div style="margin-top: 2rem; display: flex; gap: 1rem;">
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-paper-plane"></i> Enviar Newsletter
                                        </button>
                                        <button type="submit" name="recipient_type" value="test" class="btn btn-secondary">
                                            <i class="fas fa-vial"></i> Enviar Teste
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Subscribers -->
                        <div class="tab-pane <?= $action === 'subscribers' ? 'active' : '' ?>">
                            <div class="form-section">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
                                    <h3 style="color: #2c1810;">
                                        <i class="fas fa-users"></i> Lista de Assinantes
                                    </h3>
                                    <div>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="action" value="export_subscribers">
                                            <button type="submit" class="btn btn-secondary">
                                                <i class="fas fa-download"></i> Exportar CSV
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                
                                <?php 
                                $allSubscribers = $db->fetchAll(
                                    "SELECT * FROM newsletter_subscribers ORDER BY subscribed_at DESC LIMIT 50"
                                );
                                ?>
                                
                                <?php if (!empty($allSubscribers)): ?>
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Email</th>
                                                <th>Nome</th>
                                                <th>Data de Inscrição</th>
                                                <th>Status</th>
                                                <th>Ações</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($allSubscribers as $subscriber): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($subscriber['email']) ?></td>
                                                <td><?= htmlspecialchars($subscriber['name'] ?: 'N/A') ?></td>
                                                <td><?= date('d/m/Y H:i', strtotime($subscriber['subscribed_at'])) ?></td>
                                                <td>
                                                    <span class="status-badge status-<?= $subscriber['status'] ?>">
                                                        <?= ucfirst($subscriber['status']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($subscriber['status'] === 'active'): ?>
                                                        <form method="POST" action="" style="display: inline;" 
                                                              onsubmit="return confirm('Tem certeza que deseja remover este assinante?')">
                                                            <input type="hidden" name="action" value="remove_subscriber">
                                                            <input type="hidden" name="email" value="<?= htmlspecialchars($subscriber['email']) ?>">
                                                            <button type="submit" class="btn btn-danger" style="padding: 0.3rem 0.8rem; font-size: 0.8rem;">
                                                                <i class="fas fa-trash"></i> Remover
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else: ?>
                                    <p style="text-align: center; color: #666; padding: 3rem;">
                                        <i class="fas fa-inbox" style="font-size: 3rem; display: block; margin-bottom: 1rem; color: #ddd;"></i>
                                        Nenhum assinante na newsletter ainda.
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- History -->
                        <div class="tab-pane <?= $action === 'history' ? 'active' : '' ?>">
                            <div class="form-section">
                                <h3 style="margin-bottom: 2rem; color: #2c1810;">
                                    <i class="fas fa-history"></i> Histórico de Emails
                                </h3>
                                
                                <?php if (!empty($emailHistory)): ?>
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Destinatário</th>
                                                <th>Assunto</th>
                                                <th>Data de Envio</th>
                                                <th>Status</th>
                                                <th>Erro</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($emailHistory as $email): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($email['recipient_email']) ?></td>
                                                <td><?= htmlspecialchars($email['subject']) ?></td>
                                                <td><?= date('d/m/Y H:i', strtotime($email['sent_at'])) ?></td>
                                                <td>
                                                    <span class="status-badge status-<?= $email['status'] ?>">
                                                        <?= ucfirst($email['status']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($email['error_message']): ?>
                                                        <small style="color: #e74c3c;">
                                                            <?= htmlspecialchars(substr($email['error_message'], 0, 50)) ?>...
                                                        </small>
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else: ?>
                                    <p style="text-align: center; color: #666; padding: 3rem;">
                                        Nenhum email enviado ainda.
                                    </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Template selection
        function selectTemplate(type) {
            document.querySelectorAll('.template-card').forEach(card => {
                card.classList.remove('selected');
            });
            event.target.closest('.template-card').classList.add('selected');
            
            const contentArea = document.getElementById('content');
            
            const templates = {
                promotional: `<h2>🎉 Oferta Especial!</h2>
<p>Olá {{name}},</p>
<p>Temos uma oferta imperdível para você! Aproveite <strong>20% de desconto</strong> em todos os nossos chocolates artesanais.</p>
<p>Use o cupom: <strong>CHOCOLATE20</strong></p>
<p><a href="https://gourmeria.jp/products.php">Ver Produtos</a></p>
<p>Oferta válida até o final do mês!</p>`,
                
                product: `<h2>🍫 Novo Produto Disponível!</h2>
<p>Olá {{name}},</p>
<p>Estamos felizes em apresentar nosso mais novo chocolate artesanal!</p>
<p>Feito com ingredientes premium importados diretamente do Japão.</p>
<p><a href="https://gourmeria.jp/products.php">Conhecer o Produto</a></p>
<p>Seja um dos primeiros a experimentar!</p>`,
                
                news: `<h2>📰 Novidades da Gourmeria</h2>
<p>Olá {{name}},</p>
<p>Queremos compartilhar algumas novidades importantes com você:</p>
<ul>
<li>Nova linha de chocolates premium</li>
<li>Frete grátis para pedidos acima de ¥10.000</li>
<li>Novo ponto de retirada disponível</li>
</ul>
<p><a href="https://gourmeria.jp">Visitar Site</a></p>`,
                
                custom: ''
            };
            
            contentArea.value = templates[type];
            updatePreview();
        }
        
        // Editor functions
        function insertText(openTag, closeTag) {
            const textarea = document.getElementById('content');
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const selectedText = textarea.value.substring(start, end);
            
            const replacement = openTag + selectedText + closeTag;
            textarea.value = textarea.value.substring(0, start) + replacement + textarea.value.substring(end);
            
            // Set cursor position
            const newCursorPos = start + openTag.length + selectedText.length + closeTag.length;
            textarea.setSelectionRange(newCursorPos, newCursorPos);
            textarea.focus();
            
            updatePreview();
        }
        
        function insertVariable(variable) {
            const textarea = document.getElementById('content');
            const start = textarea.selectionStart;
            
            textarea.value = textarea.value.substring(0, start) + variable + textarea.value.substring(start);
            
            // Set cursor position
            const newCursorPos = start + variable.length;
            textarea.setSelectionRange(newCursorPos, newCursorPos);
            textarea.focus();
            
            updatePreview();
        }
        
        // Preview update
        function updatePreview() {
            const content = document.getElementById('content').value;
            const previewContent = document.getElementById('preview-content');
            
            if (content.trim()) {
                // Replace variables with sample data
                let previewHtml = content
                    .replace(/\{\{name\}\}/g, 'João Silva')
                    .replace(/\{\{email\}\}/g, 'joao@email.com');
                
                previewContent.innerHTML = previewHtml;
            } else {
                previewContent.innerHTML = '<p style="color: #666;">Digite o conteúdo acima para ver a prévia...</p>';
            }
        }
        
        // Auto-update preview when typing
        document.getElementById('content')?.addEventListener('input', updatePreview);
        
        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Set initial template
            selectTemplate('custom');
            
            // Prevent form submission on editor buttons
            document.querySelectorAll('.editor-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                });
            });
        });
        
        // Confirm newsletter send
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const recipientType = document.getElementById('recipient_type').value;
            
            if (recipientType !== 'test') {
                const confirmed = confirm(
                    'Tem certeza que deseja enviar esta newsletter? Esta ação não pode ser desfeita.'
                );
                
                if (!confirmed) {
                    e.preventDefault();
                }
            }
        });
    </script>
</body>
</html>
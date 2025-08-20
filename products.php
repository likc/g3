<?php
require_once 'includes/auth.php';
require_once 'includes/cart.php';

$db = getDB();
$cart = getCart();

// Parâmetros de busca e filtros
$search = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? '';
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

// Buscar categorias para o filtro
$categories = $db->fetchAll(
    "SELECT * FROM categories WHERE status = 'active' ORDER BY sort_order, name"
);

// Construir query de produtos
$sql = "SELECT p.*, c.name as category_name,
               (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.status = 'active'";
$params = [];

// Aplicar filtros
if ($search) {
    $sql .= " AND (p.name LIKE ? OR p.description LIKE ? OR p.short_description LIKE ?)";
    $searchParam = "%{$search}%";
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if ($category) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category;
}

// Construir query de contagem separadamente
$countSql = "SELECT COUNT(*) as total
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.status = 'active'";
$countParams = [];

if ($search) {
    $countSql .= " AND (p.name LIKE ? OR p.description LIKE ? OR p.short_description LIKE ?)";
    $searchParam = "%{$search}%";
    $countParams[] = $searchParam;
    $countParams[] = $searchParam;
    $countParams[] = $searchParam;
}

if ($category) {
    $countSql .= " AND p.category_id = ?";
    $countParams[] = $category;
}

// Contar total de produtos para paginação
$totalResult = $db->fetch($countSql, $countParams);
$totalProducts = $totalResult ? $totalResult['total'] : 0;
$totalPages = ceil($totalProducts / $limit);

// Aplicar ordenação
switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY COALESCE(p.sale_price, p.price) ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY COALESCE(p.sale_price, p.price) DESC";
        break;
    case 'name':
        $sql .= " ORDER BY p.name ASC";
        break;
    case 'featured':
        $sql .= " ORDER BY p.featured DESC, p.created_at DESC";
        break;
    default: // newest
        $sql .= " ORDER BY p.created_at DESC";
        break;
}

// Buscar produtos da página atual
$sql .= " LIMIT {$limit} OFFSET {$offset}";
$products = $db->fetchAll($sql, $params);

// Buscar produtos em destaque para a seção especial
$featuredProducts = $db->fetchAll(
    "SELECT p.*, 
            (SELECT image_url FROM product_images WHERE product_id = p.id AND is_primary = 1 LIMIT 1) as image
     FROM products p 
     WHERE p.featured = 1 AND p.status = 'active' 
     ORDER BY p.created_at DESC 
     LIMIT 4"
);

// Buscar categoria atual para breadcrumb
$currentCategory = null;
if ($category) {
    $currentCategory = $db->fetch("SELECT * FROM categories WHERE id = ?", [$category]);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $search ? 'Busca: ' . htmlspecialchars($search) : ($currentCategory ? htmlspecialchars($currentCategory['name']) : 'Todos os Produtos') ?> - Gourmeria.jp</title>
    <meta name="description" content="<?= $currentCategory ? htmlspecialchars($currentCategory['description']) : 'Explore nossa coleção completa de chocolates artesanais japoneses de alta qualidade.' ?>">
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
            background-color: #faf9f6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        /* Header */
        header {
            background: linear-gradient(135deg, #2c1810 0%, #5d3a2b 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: #d4af37;
            text-decoration: none;
        }
        
        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .header-actions a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .header-actions a:hover {
            background: rgba(255,255,255,0.1);
        }
        
        .cart-icon {
            position: relative;
        }
        
        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #e74c3c;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 0.8rem;
            min-width: 18px;
            text-align: center;
        }
        
        /* Navigation */
        nav {
            background: rgba(0,0,0,0.1);
            padding: 0.5rem 0;
            border-radius: 8px;
        }
        
        nav ul {
            list-style: none;
            display: flex;
            justify-content: center;
            gap: 2rem;
            flex-wrap: wrap;
        }
        
        nav a {
            color: white;
            text-decoration: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        nav a:hover,
        nav a.active {
            background: #d4af37;
            color: #2c1810;
        }
        
        /* Main Content */
        main {
            padding: 2rem 0;
            min-height: 70vh;
        }
        
        .breadcrumb {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .breadcrumb a {
            color: #d4af37;
            text-decoration: none;
        }
        
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .page-title {
            color: #2c1810;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .page-subtitle {
            color: #666;
            font-size: 1.1rem;
        }
        
        /* Filters and Search */
        .filters-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .filters-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto;
            gap: 1rem;
            align-items: end;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box input {
            width: 100%;
            padding: 1rem 3rem 1rem 1rem;
            border: 2px solid #e1e1e1;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #d4af37;
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }
        
        .search-box button {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: #d4af37;
            color: white;
            border: none;
            padding: 0.5rem;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .search-box button:hover {
            background: #b8941f;
        }
        
        .filter-select {
            padding: 1rem;
            border: 2px solid #e1e1e1;
            border-radius: 10px;
            font-size: 1rem;
            background: white;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .filter-select:focus {
            outline: none;
            border-color: #d4af37;
            box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        }
        
        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            background: #d4af37;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: bold;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }
        
        .btn:hover {
            background: #b8941f;
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
        }
        
        /* Results Info */
        .results-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .results-count {
            color: #666;
        }
        
        .clear-filters {
            color: #e74c3c;
            text-decoration: none;
            font-weight: 500;
        }
        
        .clear-filters:hover {
            text-decoration: underline;
        }
        
        /* Featured Products */
        .featured-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .section-title {
            color: #2c1810;
            font-size: 1.8rem;
            margin-bottom: 1.5rem;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        
        /* Products Grid */
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .product-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s;
            position: relative;
        }
        
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }
        
        .product-image {
            width: 100%;
            height: 250px;
            background: linear-gradient(45deg, #d4af37, #b8941f);
            position: relative;
            overflow: hidden;
        }
        
        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }
        
        .product-card:hover .product-image img {
            transform: scale(1.05);
        }
        
        .product-badges {
            position: absolute;
            top: 10px;
            left: 10px;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .badge {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }
        
        .badge-featured {
            background: #e74c3c;
            color: white;
        }
        
        .badge-sale {
            background: #27ae60;
            color: white;
        }
        
        .badge-new {
            background: #3498db;
            color: white;
        }
        
        .product-info {
            padding: 1.5rem;
        }
        
        .product-category {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .product-name {
            font-size: 1.2rem;
            font-weight: bold;
            color: #2c1810;
            margin-bottom: 0.5rem;
            line-height: 1.3;
        }
        
        .product-description {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            line-height: 1.4;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .product-price {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .current-price {
            font-size: 1.4rem;
            font-weight: bold;
            color: #d4af37;
        }
        
        .old-price {
            font-size: 1rem;
            color: #999;
            text-decoration: line-through;
        }
        
        .discount-percentage {
            background: #e74c3c;
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .product-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .add-to-cart {
            flex: 1;
            background: #2c1810;
            color: white;
            border: none;
            padding: 0.8rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: bold;
        }
        
        .add-to-cart:hover {
            background: #1a0e08;
        }
        
        .quick-view {
            background: #d4af37;
            color: white;
            border: none;
            padding: 0.8rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            min-width: 50px;
        }
        
        .quick-view:hover {
            background: #b8941f;
        }
        
        /* Stock Status */
        .stock-status {
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .in-stock {
            color: #27ae60;
        }
        
        .low-stock {
            color: #f39c12;
        }
        
        .out-of-stock {
            color: #e74c3c;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 3rem;
        }
        
        .pagination a,
        .pagination span {
            padding: 0.8rem 1.2rem;
            background: white;
            border: 2px solid #e1e1e1;
            border-radius: 10px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
            font-weight: 500;
        }
        
        .pagination a:hover {
            background: #d4af37;
            color: white;
            border-color: #d4af37;
            text-decoration: none;
        }
        
        .pagination .current {
            background: #d4af37;
            color: white;
            border-color: #d4af37;
        }
        
        .pagination .disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }
        
        .empty-state h3 {
            color: #666;
            margin-bottom: 1rem;
        }
        
        .empty-state p {
            color: #999;
            margin-bottom: 2rem;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }
            
            nav ul {
                justify-content: center;
                gap: 1rem;
            }
            
            .filters-row {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .results-info {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 1.5rem;
            }
            
            .page-title {
                font-size: 2rem;
            }
        }
        
        /* Alerts */
        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
            max-width: 300px;
            opacity: 0;
            transform: translateX(100%);
            transition: all 0.3s;
        }
        
        .alert.show {
            opacity: 1;
            transform: translateX(0);
        }
        
        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <a href="/" class="logo">Gourmeria.jp</a>
                <div class="header-actions">
                    <?php if (isLoggedIn()): ?>
                        <span>Olá, <?= htmlspecialchars(getUser()['name']) ?>!</span>
                        <a href="/account/dashboard.php"><i class="fas fa-user"></i> Minha Conta</a>
                        <?php if (isAdmin()): ?>
                            <a href="/admin/dashboard.php"><i class="fas fa-cogs"></i> Admin</a>
                        <?php endif; ?>
                        <a href="/logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
                    <?php else: ?>
                        <a href="/login.php"><i class="fas fa-sign-in-alt"></i> Entrar</a>
                        <a href="/register.php"><i class="fas fa-user-plus"></i> Cadastrar</a>
                    <?php endif; ?>
                    <a href="/cart.php" class="cart-icon">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="cart-count"><?= $cart->getCount() ?></span>
                    </a>
                </div>
            </div>
            <nav>
                <ul>
                    <li><a href="/"><i class="fas fa-home"></i> Início</a></li>
                    <li><a href="/products.php" class="<?= !$category ? 'active' : '' ?>">Todos os Produtos</a></li>
                    <?php foreach ($categories as $cat): ?>
                        <li><a href="/products.php?category=<?= $cat['id'] ?>" 
                               class="<?= $category == $cat['id'] ? 'active' : '' ?>">
                            <?= htmlspecialchars($cat['name']) ?>
                        </a></li>
                    <?php endforeach; ?>
                    <li><a href="/about.php">Sobre</a></li>
                    <li><a href="/contact.php">Contato</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <div class="container">
            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <i class="fas fa-home"></i>
                <a href="/">Início</a> /
                <?php if ($currentCategory): ?>
                    <a href="/products.php">Produtos</a> /
                    <span><?= htmlspecialchars($currentCategory['name']) ?></span>
                <?php elseif ($search): ?>
                    <a href="/products.php">Produtos</a> /
                    <span>Busca: "<?= htmlspecialchars($search) ?>"</span>
                <?php else: ?>
                    <span>Produtos</span>
                <?php endif; ?>
            </div>

            <!-- Page Header -->
            <div class="page-header">
                <h1 class="page-title">
                    <?php if ($search): ?>
                        Resultados para "<?= htmlspecialchars($search) ?>"
                    <?php elseif ($currentCategory): ?>
                        <?= htmlspecialchars($currentCategory['name']) ?>
                    <?php else: ?>
                        Todos os Produtos
                    <?php endif; ?>
                </h1>
                <p class="page-subtitle">
                    <?php if ($currentCategory && $currentCategory['description']): ?>
                        <?= htmlspecialchars($currentCategory['description']) ?>
                    <?php else: ?>
                        Descubra nossa coleção completa de chocolates artesanais japoneses
                    <?php endif; ?>
                </p>
            </div>

            <!-- Filters and Search -->
            <div class="filters-section">
                <form method="GET" action="/products.php">
                    <div class="filters-row">
                        <div class="search-box">
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                                   placeholder="Buscar produtos...">
                            <button type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </div>
                        
                        <select name="category" class="filter-select" onchange="this.form.submit()">
                            <option value="">Todas as categorias</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        
                        <select name="sort" class="filter-select" onchange="this.form.submit()">
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mais Recentes</option>
                            <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Em Destaque</option>
                            <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Nome A-Z</option>
                            <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Menor Preço</option>
                            <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Maior Preço</option>
                        </select>
                        
                        <?php if ($search || $category): ?>
                            <a href="/products.php" class="btn">
                                <i class="fas fa-times"></i> Limpar
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Featured Products (only show on main products page) -->
            <?php if (!$search && !$category && !empty($featuredProducts)): ?>
                <div class="featured-section">
                    <h2 class="section-title">
                        <i class="fas fa-star"></i> Produtos em Destaque
                    </h2>
                    <div class="products-grid">
                        <?php foreach ($featuredProducts as $product): ?>
                        <div class="product-card">
                            <div class="product-image">
                                <?php if ($product['image']): ?>
                                    <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                                <?php endif; ?>
                                <div class="product-badges">
                                    <span class="badge badge-featured">Destaque</span>
                                    <?php if ($product['sale_price']): ?>
                                        <?php $discount = round((($product['price'] - $product['sale_price']) / $product['price']) * 100); ?>
                                        <span class="badge badge-sale">-<?= $discount ?>%</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="product-info">
                                <div class="product-category"><?= htmlspecialchars($product['category_name'] ?? 'Chocolate') ?></div>
                                <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                                <p class="product-description"><?= htmlspecialchars($product['short_description'] ?? '') ?></p>
                                
                                <div class="product-price">
                                    <span class="current-price">¥<?= number_format($product['sale_price'] ?: $product['price'], 0) ?></span>
                                    <?php if ($product['sale_price']): ?>
                                        <span class="old-price">¥<?= number_format($product['price'], 0) ?></span>
                                        <?php $discount = round((($product['price'] - $product['sale_price']) / $product['price']) * 100); ?>
                                        <span class="discount-percentage">-<?= $discount ?>%</span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($product['manage_stock']): ?>
                                    <div class="stock-status">
                                        <?php if ($product['stock_quantity'] > 10): ?>
                                            <span class="in-stock"><i class="fas fa-check-circle"></i> Em estoque</span>
                                        <?php elseif ($product['stock_quantity'] > 0): ?>
                                            <span class="low-stock"><i class="fas fa-exclamation-triangle"></i> Últimas unidades</span>
                                        <?php else: ?>
                                            <span class="out-of-stock"><i class="fas fa-times-circle"></i> Fora de estoque</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="product-actions">
                                    <button class="add-to-cart" onclick="addToCart(<?= $product['id'] ?>)"
                                            <?= ($product['manage_stock'] && $product['stock_quantity'] <= 0) ? 'disabled' : '' ?>>
                                        <i class="fas fa-cart-plus"></i> 
                                        <?= ($product['manage_stock'] && $product['stock_quantity'] <= 0) ? 'Indisponível' : 'Adicionar' ?>
                                    </button>
                                    <button class="quick-view" onclick="quickView(<?= $product['id'] ?>)">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Results Info -->
            <?php if (!empty($products) || $search || $category): ?>
                <div class="results-info">
                    <div class="results-count">
                        Mostrando <?= count($products) ?> de <?= $totalProducts ?> produto<?= $totalProducts != 1 ? 's' : '' ?>
                        <?php if ($search || $category): ?>
                            <?php if ($search && $category): ?>
                                em "<?= htmlspecialchars($currentCategory['name'] ?? '') ?>" para "<?= htmlspecialchars($search) ?>"
                            <?php elseif ($search): ?>
                                para "<?= htmlspecialchars($search) ?>"
                            <?php elseif ($category): ?>
                                em "<?= htmlspecialchars($currentCategory['name'] ?? '') ?>"
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <?php if ($search || $category): ?>
                        <a href="/products.php" class="clear-filters">
                            <i class="fas fa-times"></i> Limpar filtros
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Products Grid -->
            <?php if (!empty($products)): ?>
                <div class="products-grid">
                    <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <?php if ($product['image']): ?>
                                <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                            <?php endif; ?>
                            <div class="product-badges">
                                <?php if ($product['featured']): ?>
                                    <span class="badge badge-featured">Destaque</span>
                                <?php endif; ?>
                                <?php if ($product['sale_price']): ?>
                                    <?php $discount = round((($product['price'] - $product['sale_price']) / $product['price']) * 100); ?>
                                    <span class="badge badge-sale">-<?= $discount ?>%</span>
                                <?php endif; ?>
                                <?php 
                                $isNew = strtotime($product['created_at']) > strtotime('-30 days');
                                if ($isNew): ?>
                                    <span class="badge badge-new">Novo</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="product-info">
                            <div class="product-category"><?= htmlspecialchars($product['category_name'] ?? 'Chocolate') ?></div>
                            <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                            <p class="product-description"><?= htmlspecialchars($product['short_description'] ?? '') ?></p>
                            
                            <div class="product-price">
                                <span class="current-price">¥<?= number_format($product['sale_price'] ?: $product['price'], 0) ?></span>
                                <?php if ($product['sale_price']): ?>
                                    <span class="old-price">¥<?= number_format($product['price'], 0) ?></span>
                                    <?php $discount = round((($product['price'] - $product['sale_price']) / $product['price']) * 100); ?>
                                    <span class="discount-percentage">-<?= $discount ?>%</span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($product['manage_stock']): ?>
                                <div class="stock-status">
                                    <?php if ($product['stock_quantity'] > 10): ?>
                                        <span class="in-stock"><i class="fas fa-check-circle"></i> Em estoque</span>
                                    <?php elseif ($product['stock_quantity'] > 0): ?>
                                        <span class="low-stock"><i class="fas fa-exclamation-triangle"></i> Últimas unidades</span>
                                    <?php else: ?>
                                        <span class="out-of-stock"><i class="fas fa-times-circle"></i> Fora de estoque</span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="product-actions">
                                <button class="add-to-cart" onclick="addToCart(<?= $product['id'] ?>)"
                                        <?= ($product['manage_stock'] && $product['stock_quantity'] <= 0) ? 'disabled' : '' ?>>
                                    <i class="fas fa-cart-plus"></i> 
                                    <?= ($product['manage_stock'] && $product['stock_quantity'] <= 0) ? 'Indisponível' : 'Adicionar' ?>
                                </button>
                                <button class="quick-view" onclick="quickView(<?= $product['id'] ?>)">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                <i class="fas fa-chevron-left"></i> Anterior
                            </a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <?php if ($i == $page): ?>
                                <span class="current"><?= $i ?></span>
                            <?php else: ?>
                                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($page < $totalPages): ?>
                            <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                Próxima <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <i class="fas fa-search"></i>
                    <h3>Nenhum produto encontrado</h3>
                    <p>
                        <?php if ($search): ?>
                            Não encontramos produtos para "<?= htmlspecialchars($search) ?>". 
                            Tente buscar por outros termos.
                        <?php elseif ($category): ?>
                            Não há produtos disponíveis nesta categoria no momento.
                        <?php else: ?>
                            Não há produtos disponíveis no momento.
                        <?php endif; ?>
                    </p>
                    <a href="/products.php" class="btn">
                        <i class="fas fa-shopping-bag"></i> Ver Todos os Produtos
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Scripts -->
    <script>
        // Adicionar ao carrinho
        async function addToCart(productId, quantity = 1) {
            try {
                const response = await fetch('/api/cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'add',
                        product_id: productId,
                        quantity: quantity
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showAlert('Produto adicionado ao carrinho!', 'success');
                    updateCartCount();
                } else {
                    showAlert(result.message, 'error');
                }
            } catch (error) {
                showAlert('Erro ao adicionar produto ao carrinho', 'error');
            }
        }
        
        // Visualização rápida
        function quickView(productId) {
            // Implementar modal de visualização rápida se necessário
            alert('Funcionalidade de visualização rápida em desenvolvimento');
        }
        
        // Atualizar contador do carrinho
        async function updateCartCount() {
            try {
                const response = await fetch('/api/cart.php?action=count');
                const result = await response.json();
                
                document.querySelector('.cart-count').textContent = result.count;
            } catch (error) {
                console.error('Erro ao atualizar contador do carrinho');
            }
        }
        
        // Mostrar alertas
        function showAlert(message, type = 'success') {
            const alert = document.createElement('div');
            alert.className = `alert ${type}`;
            alert.innerHTML = `
                ${message}
                <button onclick="this.parentElement.remove()" style="float: right; background: none; border: none; font-size: 1.2rem; cursor: pointer;">&times;</button>
            `;
            
            document.body.appendChild(alert);
            
            setTimeout(() => alert.classList.add('show'), 100);
            setTimeout(() => {
                alert.classList.remove('show');
                setTimeout(() => alert.remove(), 300);
            }, 3000);
        }
        
        // Inicialização
        document.addEventListener('DOMContentLoaded', function() {
            updateCartCount();
            
            // Adicionar animações aos cards
            const cards = document.querySelectorAll('.product-card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    card.style.transition = 'all 0.5s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>
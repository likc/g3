<?php
require_once 'includes/auth.php';
require_once 'includes/cart.php';

$cart = getCart();
$cartItems = $cart->getItems();
$subtotal = $cart->getTotal();
$discount = $cart->getCouponDiscount();
$total = $cart->getFinalTotal();

// Verificar se há cupom aplicado
$appliedCoupon = isset($_SESSION['coupon']) ? $_SESSION['coupon'] : null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carrinho de Compras - Gourmeria.jp</title>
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
        }
        
        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: #d4af37;
            text-decoration: none;
        }
        
        .header-actions a {
            color: white;
            text-decoration: none;
            margin-left: 1rem;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .header-actions a:hover {
            background: rgba(255,255,255,0.1);
        }
        
        /* Main Content */
        main {
            padding: 2rem 0;
            min-height: 70vh;
        }
        
        .page-title {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .page-title h1 {
            color: #2c1810;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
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
        
        .cart-content {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
        }
        
        .cart-items {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto auto auto;
            gap: 1rem;
            align-items: center;
            padding: 1.5rem 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 100px;
            height: 100px;
            background: linear-gradient(45deg, #d4af37, #b8941f);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .item-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .item-info h3 {
            color: #2c1810;
            margin-bottom: 0.5rem;
        }
        
        .item-price {
            color: #d4af37;
            font-weight: bold;
            font-size: 1.1rem;
        }
        
        .item-price .old-price {
            color: #999;
            text-decoration: line-through;
            font-size: 0.9rem;
            margin-left: 0.5rem;
        }
        
        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: #f8f9fa;
            border-radius: 10px;
            padding: 0.5rem;
        }
        
        .quantity-btn {
            background: #d4af37;
            color: white;
            border: none;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .quantity-btn:hover {
            background: #b8941f;
        }
        
        .quantity-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
        }
        
        .quantity-input {
            width: 50px;
            text-align: center;
            border: none;
            background: transparent;
            font-weight: bold;
        }
        
        .item-total {
            font-weight: bold;
            color: #2c1810;
            font-size: 1.2rem;
        }
        
        .remove-item {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 0.5rem;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .remove-item:hover {
            background: #c0392b;
        }
        
        .cart-summary {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 20px;
        }
        
        .summary-title {
            color: #2c1810;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
        }
        
        .summary-row.total {
            border-top: 2px solid #f0f0f0;
            padding-top: 1rem;
            font-weight: bold;
            font-size: 1.2rem;
            color: #2c1810;
        }
        
        .coupon-section {
            margin: 1.5rem 0;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .coupon-form {
            display: flex;
            gap: 0.5rem;
        }
        
        .coupon-form input {
            flex: 1;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 0.9rem;
        }
        
        .coupon-form button {
            background: #d4af37;
            color: white;
            border: none;
            padding: 0.8rem 1rem;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .coupon-form button:hover {
            background: #b8941f;
        }
        
        .applied-coupon {
            background: #d4edda;
            color: #155724;
            padding: 0.8rem;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .remove-coupon {
            background: none;
            border: none;
            color: #dc3545;
            cursor: pointer;
            font-size: 1.2rem;
        }
        
        .checkout-btn {
            width: 100%;
            background: linear-gradient(135deg, #d4af37, #b8941f);
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 1rem;
        }
        
        .checkout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(212, 175, 55, 0.3);
        }
        
        .checkout-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .continue-shopping {
            display: inline-block;
            color: #d4af37;
            text-decoration: none;
            margin-top: 1rem;
            font-weight: 500;
        }
        
        .continue-shopping:hover {
            text-decoration: underline;
        }
        
        .empty-cart {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .empty-cart i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 1rem;
        }
        
        .empty-cart h2 {
            color: #666;
            margin-bottom: 1rem;
        }
        
        .empty-cart p {
            color: #999;
            margin-bottom: 2rem;
        }
        
        .btn {
            display: inline-block;
            padding: 1rem 2rem;
            background: #d4af37;
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: bold;
            transition: all 0.3s;
        }
        
        .btn:hover {
            background: #b8941f;
            transform: translateY(-2px);
            color: white;
            text-decoration: none;
        }
        
        .shipping-info {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 10px;
            margin-top: 1rem;
            font-size: 0.9rem;
            color: #666;
        }
        
        .shipping-info i {
            color: #d4af37;
            margin-right: 0.5rem;
        }
        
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
        
        @media (max-width: 768px) {
            .cart-content {
                grid-template-columns: 1fr;
            }
            
            .cart-item {
                grid-template-columns: 80px 1fr;
                gap: 1rem;
            }
            
            .item-controls {
                grid-column: 1 / -1;
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-top: 1rem;
                padding-top: 1rem;
                border-top: 1px solid #f0f0f0;
            }
            
            .quantity-controls {
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container">
            <div class="header-content">
                <a href="/" class="logo">Gourmeria.jp</a>
                <div class="header-actions">
                    <a href="/products.php"><i class="fas fa-shopping-bag"></i> Produtos</a>
                    <?php if (isLoggedIn()): ?>
                        <a href="/account/dashboard.php"><i class="fas fa-user"></i> Minha Conta</a>
                        <a href="/logout.php"><i class="fas fa-sign-out-alt"></i> Sair</a>
                    <?php else: ?>
                        <a href="/login.php"><i class="fas fa-sign-in-alt"></i> Entrar</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <main>
        <div class="container">
            <div class="breadcrumb">
                <i class="fas fa-home"></i>
                <a href="/">Início</a> /
                <a href="/products.php">Produtos</a> /
                <span>Carrinho</span>
            </div>

            <div class="page-title">
                <h1><i class="fas fa-shopping-cart"></i> Carrinho de Compras</h1>
                <p>Revise seus itens antes de finalizar a compra</p>
            </div>

            <?php if (empty($cartItems)): ?>
                <div class="empty-cart">
                    <i class="fas fa-shopping-cart"></i>
                    <h2>Seu carrinho está vazio</h2>
                    <p>Que tal explorar nossos deliciosos chocolates artesanais?</p>
                    <a href="/products.php" class="btn">
                        <i class="fas fa-shopping-bag"></i> Explorar Produtos
                    </a>
                </div>
            <?php else: ?>
                <div class="cart-content">
                    <div class="cart-items">
                        <h2><i class="fas fa-list"></i> Itens no Carrinho (<?= count($cartItems) ?>)</h2>
                        
                        <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item" data-product-id="<?= $item['product_id'] ?>">
                            <div class="item-image">
                                <?php if ($item['image']): ?>
                                    <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                <?php endif; ?>
                            </div>
                            
                            <div class="item-info">
                                <h3><?= htmlspecialchars($item['name']) ?></h3>
                                <div class="item-price">
                                    ¥<?= number_format($item['price'], 0) ?>
                                    <?php if ($item['original_price'] != $item['price']): ?>
                                        <span class="old-price">¥<?= number_format($item['original_price'], 0) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($item['manage_stock']): ?>
                                    <small class="stock-info">
                                        <i class="fas fa-box"></i> <?= $item['stock_quantity'] ?> em estoque
                                    </small>
                                <?php endif; ?>
                            </div>
                            
                            <div class="quantity-controls">
                                <button class="quantity-btn" onclick="updateQuantity(<?= $item['product_id'] ?>, <?= $item['quantity'] - 1 ?>)">-</button>
                                <input type="number" class="quantity-input" value="<?= $item['quantity'] ?>" 
                                       min="1" max="<?= $item['manage_stock'] ? $item['stock_quantity'] : 99 ?>"
                                       onchange="updateQuantity(<?= $item['product_id'] ?>, this.value)">
                                <button class="quantity-btn" onclick="updateQuantity(<?= $item['product_id'] ?>, <?= $item['quantity'] + 1 ?>)"
                                        <?= ($item['manage_stock'] && $item['quantity'] >= $item['stock_quantity']) ? 'disabled' : '' ?>>+</button>
                            </div>
                            
                            <div class="item-total">
                                ¥<span class="item-total-value"><?= number_format($item['total'], 0) ?></span>
                            </div>
                            
                            <button class="remove-item" onclick="removeItem(<?= $item['product_id'] ?>)" title="Remover item">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>

                        <div style="text-align: center; margin-top: 2rem;">
                            <button onclick="clearCart()" class="continue-shopping" style="color: #e74c3c;">
                                <i class="fas fa-trash"></i> Limpar Carrinho
                            </button>
                        </div>
                    </div>

                    <div class="cart-summary">
                        <h3 class="summary-title">Resumo do Pedido</h3>
                        
                        <div class="summary-row">
                            <span>Subtotal (<?= count($cartItems) ?> <?= count($cartItems) == 1 ? 'item' : 'itens' ?>):</span>
                            <span id="subtotal">¥<?= number_format($subtotal, 0) ?></span>
                        </div>
                        
                        <?php if ($discount > 0): ?>
                        <div class="summary-row" style="color: #27ae60;">
                            <span>Desconto:</span>
                            <span id="discount">-¥<?= number_format($discount, 0) ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="summary-row">
                            <span>Frete:</span>
                            <span>Calculado no checkout</span>
                        </div>
                        
                        <div class="summary-row total">
                            <span>Total:</span>
                            <span id="total">¥<?= number_format($total, 0) ?></span>
                        </div>
                        
                        <!-- Cupom de Desconto -->
                        <div class="coupon-section">
                            <?php if ($appliedCoupon): ?>
                                <div class="applied-coupon">
                                    <div>
                                        <i class="fas fa-ticket-alt"></i>
                                        <strong><?= htmlspecialchars($appliedCoupon['code']) ?></strong>
                                        <br><small>Desconto aplicado</small>
                                    </div>
                                    <button class="remove-coupon" onclick="removeCoupon()" title="Remover cupom">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            <?php else: ?>
                                <form class="coupon-form" onsubmit="applyCoupon(event)">
                                    <input type="text" name="coupon_code" placeholder="Código do cupom" required>
                                    <button type="submit">Aplicar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        
                        <button class="checkout-btn" onclick="window.location.href='/checkout.php'">
                            <i class="fas fa-credit-card"></i> Finalizar Compra
                        </button>
                        
                        <div class="shipping-info">
                            <div><i class="fas fa-truck"></i> Frete calculado no checkout</div>
                            <div><i class="fas fa-store"></i> Retirada gratuita disponível</div>
                            <div><i class="fas fa-shield-alt"></i> Compra 100% segura</div>
                        </div>
                        
                        <a href="/products.php" class="continue-shopping">
                            <i class="fas fa-arrow-left"></i> Continuar Comprando
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        // Atualizar quantidade do item
        async function updateQuantity(productId, quantity) {
            if (quantity < 1) {
                removeItem(productId);
                return;
            }
            
            try {
                const response = await fetch('/api/cart.php', {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        product_id: productId,
                        quantity: parseInt(quantity)
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Atualizar valores na página
                    updateCartDisplay();
                } else {
                    showAlert(result.message, 'error');
                }
            } catch (error) {
                showAlert('Erro ao atualizar carrinho', 'error');
            }
        }
        
        // Remover item do carrinho
        async function removeItem(productId) {
            if (!confirm('Tem certeza que deseja remover este item?')) {
                return;
            }
            
            try {
                const response = await fetch('/api/cart.php', {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'remove_item',
                        product_id: productId
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    // Remover item da página
                    const itemElement = document.querySelector(`[data-product-id="${productId}"]`);
                    itemElement.remove();
                    
                    // Atualizar totais
                    updateCartDisplay();
                    
                    // Verificar se carrinho está vazio
                    const remainingItems = document.querySelectorAll('.cart-item').length;
                    if (remainingItems === 0) {
                        location.reload();
                    }
                    
                    showAlert('Item removido do carrinho', 'success');
                } else {
                    showAlert(result.message, 'error');
                }
            } catch (error) {
                showAlert('Erro ao remover item', 'error');
            }
        }
        
        // Limpar carrinho
        async function clearCart() {
            if (!confirm('Tem certeza que deseja limpar todo o carrinho?')) {
                return;
            }
            
            try {
                const response = await fetch('/api/cart.php', {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'clear'
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    location.reload();
                } else {
                    showAlert(result.message, 'error');
                }
            } catch (error) {
                showAlert('Erro ao limpar carrinho', 'error');
            }
        }
        
        // Aplicar cupom
        async function applyCoupon(event) {
            event.preventDefault();
            const formData = new FormData(event.target);
            const couponCode = formData.get('coupon_code');
            
            try {
                const response = await fetch('/api/cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'apply_coupon',
                        coupon_code: couponCode
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showAlert('Cupom aplicado com sucesso!', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert(result.message, 'error');
                }
            } catch (error) {
                showAlert('Erro ao aplicar cupom', 'error');
            }
        }
        
        // Remover cupom
        async function removeCoupon() {
            try {
                const response = await fetch('/api/cart.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'remove_coupon'
                    })
                });
                
                const result = await response.json();
                
                if (result.success) {
                    showAlert('Cupom removido', 'success');
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showAlert(result.message, 'error');
                }
            } catch (error) {
                showAlert('Erro ao remover cupom', 'error');
            }
        }
        
        // Atualizar exibição do carrinho
        async function updateCartDisplay() {
            try {
                const response = await fetch('/api/cart.php?action=total');
                const result = await response.json();
                
                if (result.success) {
                    document.getElementById('subtotal').textContent = '¥' + result.subtotal.toLocaleString();
                    document.getElementById('total').textContent = '¥' + result.total.toLocaleString();
                    
                    if (result.discount > 0) {
                        const discountElement = document.getElementById('discount');
                        if (discountElement) {
                            discountElement.textContent = '-¥' + result.discount.toLocaleString();
                        }
                    }
                }
            } catch (error) {
                console.error('Erro ao atualizar totais');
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
    </script>
</body>
</html>
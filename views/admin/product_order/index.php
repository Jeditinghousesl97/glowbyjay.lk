<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Product Order Manager') ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/admin.css">
    <style>
        .po-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }
        .po-title {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            color: #111827;
        }
        .po-subtitle {
            margin: 4px 0 0;
            font-size: 13px;
            color: #6b7280;
        }
        .po-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }
        .po-btn {
            border: 0;
            border-radius: 10px;
            padding: 10px 16px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.15s ease, opacity 0.15s ease, background-color 0.15s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .po-btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }
        .po-btn-save {
            background: #111827;
            color: #ffffff;
        }
        .po-btn-save.has-changes {
            background: #007aff;
            box-shadow: 0 6px 18px rgba(0, 122, 255, 0.25);
        }
        .po-btn-reset {
            background: #fff1f2;
            color: #be123c;
            border: 1px solid #fecdd3;
        }
        .po-alert {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 13px;
            font-weight: 600;
        }
        .po-alert-success {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
        }
        .po-alert-warn {
            background: #fffbeb;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        .po-alert-error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .po-tabs {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }
        .po-tab {
            text-decoration: none;
            padding: 10px 14px;
            border-radius: 10px;
            background: #ffffff;
            color: #374151;
            font-size: 13px;
            font-weight: 700;
            border: 1px solid #e5e7eb;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.15s ease;
        }
        .po-tab:hover {
            border-color: #cbd5e1;
            background: #f9fafb;
        }
        .po-tab.active {
            background: #111827;
            color: #ffffff;
            border-color: #111827;
        }
        .po-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: #22c55e;
            display: inline-block;
        }
        .po-toolbar {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 14px 16px;
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .po-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }
        .po-status-custom {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
        }
        .po-status-organic {
            background: #f3f4f6;
            color: #4b5563;
            border: 1px solid #e5e7eb;
        }
        .po-cat-select-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .po-cat-select {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid #d1d5db;
            font-size: 13px;
            font-weight: 600;
            background: #fff;
            min-width: 220px;
        }
        .po-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding-bottom: 90px;
        }
        .po-item {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 10px 14px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            cursor: grab;
            user-select: none;
            transition: box-shadow 0.15s ease, border-color 0.15s ease, opacity 0.15s ease;
        }
        .po-item:hover {
            border-color: #cbd5e1;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
        }
        .po-item.dragging {
            opacity: 0.45;
            border-color: #007aff;
            background: #f8fafc;
        }
        .po-drag-handle {
            font-size: 18px;
            color: #9ca3af;
            padding: 4px 6px;
            cursor: grab;
            line-height: 1;
        }
        .po-rank {
            min-width: 38px;
            height: 28px;
            border-radius: 8px;
            background: #f3f4f6;
            color: #111827;
            font-size: 12px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .po-thumb {
            width: 52px;
            height: 52px;
            border-radius: 8px;
            object-fit: cover;
            background: #f3f4f6;
            flex-shrink: 0;
            border: 1px solid #e5e7eb;
        }
        .po-info {
            flex: 1;
            min-width: 0;
        }
        .po-name {
            font-size: 14px;
            font-weight: 700;
            color: #111827;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .po-meta {
            font-size: 12px;
            color: #6b7280;
            margin-top: 2px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .po-row-controls {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }
        .po-mini-btn {
            border: 1px solid #e5e7eb;
            background: #f9fafb;
            color: #374151;
            border-radius: 8px;
            padding: 6px 9px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }
        .po-mini-btn:hover {
            background: #eef2ff;
            border-color: #c7d2fe;
            color: #1d4ed8;
        }
        .po-empty {
            background: #ffffff;
            border: 1px dashed #d1d5db;
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
            color: #6b7280;
            font-size: 14px;
        }
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }
        .modal-box {
            background: #fff;
            border-radius: 14px;
            padding: 22px;
            max-width: 400px;
            width: 100%;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }
        .modal-box h3 {
            margin: 0 0 8px;
            font-size: 18px;
        }
        .modal-btn-row {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 18px;
        }
        @media (max-width: 640px) {
            .po-item {
                padding: 10px;
                gap: 8px;
            }
            .po-thumb {
                width: 44px;
                height: 44px;
            }
            .po-mini-btn {
                padding: 5px 7px;
            }
        }
    </style>
</head>

<body>
    <?php include 'views/admin/partials/loader.php'; ?>
    <div class="container">
        <div class="po-header">
            <div>
                <h1 class="po-title">Product Order Manager</h1>
                <p class="po-subtitle">Drag and drop products to customize display order per section without editing products.</p>
            </div>
            <div class="po-actions">
                <button type="button" id="resetOrderBtn" class="po-btn po-btn-reset" onclick="openResetModal()" <?= (!$has_custom_order || !$table_exists) ? 'disabled' : '' ?>>
                    ↺ Reset to Organic Order
                </button>
                <button type="button" id="saveOrderBtn" class="po-btn po-btn-save" onclick="submitProductOrder()" <?= (empty($products) || !$table_exists) ? 'disabled' : '' ?>>
                    Save Order
                </button>
            </div>
        </div>

        <?php if (!$table_exists): ?>
            <div class="po-alert po-alert-warn">
                Database table <code>product_display_orders</code> is not created yet. Please import <code>database/product_display_orders.sql</code> in phpMyAdmin / MySQL first.
            </div>
        <?php endif; ?>

        <?php if ($status === 'saved'): ?>
            <div class="po-alert po-alert-success">Custom product order saved successfully.</div>
        <?php elseif ($status === 'reset'): ?>
            <div class="po-alert po-alert-success">Order has been reset to organic (newest first) order.</div>
        <?php elseif ($status === 'error'): ?>
            <div class="po-alert po-alert-error">Could not update order. Please check that the database migration is applied.</div>
        <?php elseif ($status === 'empty'): ?>
            <div class="po-alert po-alert-warn">No products found to save order for.</div>
        <?php endif; ?>

        <div class="po-tabs">
            <?php foreach ($contexts as $ctxKey => $ctxLabel): ?>
                <?php
                $isActive = ($active_context === $ctxKey);
                $hasAnyCustom = false;
                if ($ctxKey === 'category') {
                    foreach ($order_counts as $k => $cnt) {
                        if (strpos($k, 'category:') === 0 && $cnt > 0) {
                            $hasAnyCustom = true;
                            break;
                        }
                    }
                } else {
                    $hasAnyCustom = !empty($order_counts[$ctxKey . ':0']);
                }
                $tabUrl = BASE_URL . 'productOrder/index?context=' . urlencode($ctxKey);
                if ($ctxKey === 'category' && $selected_category_id > 0) {
                    $tabUrl .= '&category_id=' . (int) $selected_category_id;
                }
                ?>
                <a href="<?= htmlspecialchars($tabUrl) ?>" class="po-tab <?= $isActive ? 'active' : '' ?>" onclick="showGlobalLoader()">
                    <span><?= htmlspecialchars($ctxLabel) ?></span>
                    <?php if ($hasAnyCustom): ?>
                        <span class="po-dot" title="Custom order active"></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="po-toolbar">
            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <?php if ($has_custom_order): ?>
                    <span class="po-status-badge po-status-custom">● Custom Order Active</span>
                <?php else: ?>
                    <span class="po-status-badge po-status-organic">○ Organic Order (Newest First)</span>
                <?php endif; ?>
                <span style="font-size:12px; color:#6b7280;"><?= count($products) ?> product(s)</span>
            </div>

            <?php if ($active_context === 'category'): ?>
                <form method="GET" action="<?= BASE_URL ?>productOrder/index" class="po-cat-select-wrap" onsubmit="showGlobalLoader()">
                    <input type="hidden" name="context" value="category">
                    <label for="categorySelect" style="font-size:13px; font-weight:700; color:#374151;">Category:</label>
                    <select id="categorySelect" name="category_id" class="po-cat-select" onchange="showGlobalLoader(); this.form.submit();">
                        <?php foreach ($categories as $cat): ?>
                            <?php
                            $catId = (int) ($cat['id'] ?? 0);
                            $catCustom = !empty($order_counts['category:' . $catId]);
                            $prefix = !empty($cat['parent_id']) ? '↳ ' : '';
                            ?>
                            <option value="<?= $catId ?>" <?= $catId === (int) $selected_category_id ? 'selected' : '' ?>>
                                <?= htmlspecialchars($prefix . ($cat['name'] ?? 'Category')) ?><?= $catCustom ? ' ★' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php endif; ?>
        </div>

        <form id="productOrderForm" action="<?= BASE_URL ?>productOrder/save" method="POST">
            <?= csrf_input() ?>
            <input type="hidden" name="context" value="<?= htmlspecialchars($active_context) ?>">
            <input type="hidden" name="category_id" value="<?= (int) $selected_category_id ?>">
            <input type="hidden" name="product_order" id="productOrderInput" value="">
        </form>

        <form id="resetOrderForm" action="<?= BASE_URL ?>productOrder/reset" method="POST">
            <?= csrf_input() ?>
            <input type="hidden" name="context" value="<?= htmlspecialchars($active_context) ?>">
            <input type="hidden" name="category_id" value="<?= (int) $selected_category_id ?>">
        </form>

        <?php if (empty($products)): ?>
            <div class="po-empty">
                No active products found for this section.
            </div>
        <?php else: ?>
            <div class="po-list" id="productOrderList">
                <?php foreach ($products as $idx => $product): ?>
                    <?php
                    $pid = (int) ($product['id'] ?? 0);
                    $thumb = ImageHelper::uploadUrl($product['main_image'] ?? '', 'https://via.placeholder.com/120?text=Product');
                    $price = (float) ($product['price'] ?? 0);
                    $salePrice = (float) ($product['sale_price'] ?? 0);
                    $displayPrice = ($salePrice > 0 && $salePrice < $price) ? $salePrice : $price;
                    ?>
                    <div class="po-item" draggable="true" data-product-id="<?= $pid ?>">
                        <span class="po-drag-handle" title="Drag to reorder">⋮⋮</span>
                        <span class="po-rank" data-rank-badge>#<?= $idx + 1 ?></span>
                        <img src="<?= htmlspecialchars($thumb) ?>" alt="<?= htmlspecialchars((string) ($product['title'] ?? 'Product')) ?>" class="po-thumb" loading="lazy">
                        <div class="po-info">
                            <div class="po-name"><?= htmlspecialchars((string) ($product['title'] ?? 'Product')) ?></div>
                            <div class="po-meta">
                                <?php if (!empty($product['sku'])): ?>
                                    <span>SKU: <?= htmlspecialchars((string) $product['sku']) ?></span>
                                <?php endif; ?>
                                <span>LKR <?= number_format($displayPrice, 0) ?></span>
                                <?php if (!empty($product['category_name'])): ?>
                                    <span><?= htmlspecialchars((string) $product['category_name']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="po-row-controls">
                            <button type="button" class="po-mini-btn" title="Move to Top" onclick="moveItemToTop(this)">Top</button>
                            <button type="button" class="po-mini-btn" title="Move Up" onclick="moveItem(this, -1)">↑</button>
                            <button type="button" class="po-mini-btn" title="Move Down" onclick="moveItem(this, 1)">↓</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="modal-overlay" id="resetModal">
        <div class="modal-box">
            <h3>Reset to Organic Order?</h3>
            <p style="color:#4b5563; font-size:13px; line-height:1.5;">
                This will remove the custom order for <strong><?= htmlspecialchars($contexts[$active_context] ?? 'this section') ?></strong> and restore the default newest-first order.
            </p>
            <div class="modal-btn-row">
                <button type="button" class="po-btn" style="background:#f3f4f6; color:#111827;" onclick="closeResetModal()">Cancel</button>
                <button type="button" class="po-btn po-btn-reset" onclick="confirmResetOrder()">Yes, Reset</button>
            </div>
        </div>
    </div>

    <script>
        const orderList = document.getElementById('productOrderList');
        const saveBtn = document.getElementById('saveOrderBtn');
        let draggingEl = null;

        function refreshRanks(markDirty = true) {
            if (!orderList) return;
            const items = orderList.querySelectorAll('.po-item');
            items.forEach((item, index) => {
                const badge = item.querySelector('[data-rank-badge]');
                if (badge) {
                    badge.textContent = '#' + (index + 1);
                }
            });
            if (markDirty && saveBtn) {
                saveBtn.classList.add('has-changes');
            }
        }

        if (orderList) {
            orderList.querySelectorAll('.po-item').forEach(item => {
                item.addEventListener('dragstart', (e) => {
                    draggingEl = item;
                    item.classList.add('dragging');
                    if (e.dataTransfer) {
                        e.dataTransfer.effectAllowed = 'move';
                    }
                });
                item.addEventListener('dragend', () => {
                    item.classList.remove('dragging');
                    draggingEl = null;
                    refreshRanks(true);
                });
            });

            orderList.addEventListener('dragover', (e) => {
                e.preventDefault();
                if (!draggingEl) return;
                const afterEl = getDragAfterElement(orderList, e.clientY);
                if (afterEl == null) {
                    orderList.appendChild(draggingEl);
                } else {
                    orderList.insertBefore(draggingEl, afterEl);
                }
                refreshRanks(true);
            });
        }

        function getDragAfterElement(container, y) {
            const elements = [...container.querySelectorAll('.po-item:not(.dragging)')];
            let closest = { offset: Number.NEGATIVE_INFINITY, element: null };
            elements.forEach(child => {
                const box = child.getBoundingClientRect();
                const offset = y - box.top - box.height / 2;
                if (offset < 0 && offset > closest.offset) {
                    closest = { offset: offset, element: child };
                }
            });
            return closest.element;
        }

        function moveItem(btn, direction) {
            if (!orderList) return;
            const item = btn.closest('.po-item');
            if (!item) return;
            if (direction < 0 && item.previousElementSibling) {
                orderList.insertBefore(item, item.previousElementSibling);
                refreshRanks(true);
            } else if (direction > 0 && item.nextElementSibling) {
                orderList.insertBefore(item.nextElementSibling, item);
                refreshRanks(true);
            }
        }

        function moveItemToTop(btn) {
            if (!orderList) return;
            const item = btn.closest('.po-item');
            if (!item || !orderList.firstElementChild || item === orderList.firstElementChild) return;
            orderList.insertBefore(item, orderList.firstElementChild);
            refreshRanks(true);
        }

        function submitProductOrder() {
            if (!orderList) return;
            const ids = [...orderList.querySelectorAll('.po-item')]
                .map(el => el.getAttribute('data-product-id'))
                .filter(Boolean);
            if (!ids.length) return;
            document.getElementById('productOrderInput').value = ids.join(',');
            showGlobalLoader();
            document.getElementById('productOrderForm').submit();
        }

        function openResetModal() {
            document.getElementById('resetModal').style.display = 'flex';
        }

        function closeResetModal() {
            document.getElementById('resetModal').style.display = 'none';
        }

        function confirmResetOrder() {
            showGlobalLoader();
            document.getElementById('resetOrderForm').submit();
        }
    </script>

    <?php $current_page = 'product_order';
    include 'views/layouts/bottom_nav.php'; ?>
</body>

</html>

<?php
require_once ROOT_PATH . 'helpers/ImageHelper.php';
require_once ROOT_PATH . 'helpers/SeoHelper.php';
require_once ROOT_PATH . 'helpers/KokoPricingHelper.php';
require_once ROOT_PATH . 'helpers/KokoGateway.php';
require_once ROOT_PATH . 'helpers/MintpayGateway.php';
require_once ROOT_PATH . 'helpers/MintpayPricingHelper.php';
require_once ROOT_PATH . 'helpers/RecaptchaHelper.php';
require_once ROOT_PATH . 'helpers/TextFormatterHelper.php';

$baseUrl = defined('BASE_URL') ? BASE_URL : '/';
$currency = $settings['currency_symbol'] ?? 'LKR';
$productUnitPrice = (!empty($product['sale_price']) && (float) $product['sale_price'] < (float) $product['price'])
    ? (float) $product['sale_price']
    : (float) $product['price'];
$productRegularPrice = (float) ($product['price'] ?? 0);
$productSalePrice = (!empty($product['sale_price']) && (float) $product['sale_price'] < $productRegularPrice)
    ? (float) $product['sale_price']
    : null;
$productDiscountPercent = ($productSalePrice !== null && $productRegularPrice > 0)
    ? (int) round((1 - ($productSalePrice / $productRegularPrice)) * 100)
    : 0;
$kokoTeaserData = KokoPricingHelper::isEnabled($settings ?? [])
    ? KokoPricingHelper::getInstallmentData($productUnitPrice, $settings ?? [])
    : null;
$mintpayTeaserData = MintpayPricingHelper::isEnabled($settings ?? [])
    ? MintpayPricingHelper::getInstallmentData($productUnitPrice, $settings ?? [])
    : null;

$shopWhatsappTarget = preg_replace('/[^0-9]/', '', (string) ($settings['shop_whatsapp'] ?? ''));
if ($shopWhatsappTarget === '') {
    $shopWhatsappTarget = preg_replace('/[^0-9]/', '', (string) ($settings['social_whatsapp'] ?? ''));
}
$whatsappEnabled = !empty($settings['whatsapp_ordering_enabled']) && $shopWhatsappTarget !== '';
$codEnabled = !empty($settings['cod_enabled']);
$bankTransferEnabled = !empty($settings['bank_transfer_enabled']) && trim((string) ($settings['bank_transfer_details'] ?? '')) !== '';
$payhereEnabled = !empty($settings['payhere_enabled']);
$payhereReady = $payhereEnabled && trim((string) ($settings['payhere_merchant_id'] ?? '')) !== '' && trim((string) ($settings['payhere_merchant_secret'] ?? '')) !== '';
$kokoEnabled = !empty($settings['koko_enabled']);
$kokoReady = class_exists('KokoGateway') && KokoGateway::isConfigured($settings);
$mintpayEnabled = !empty($settings['mintpay_enabled']);
$mintpayReady = $mintpayEnabled && trim((string) ($settings['mintpay_merchant_id'] ?? '')) !== '' && trim((string) ($settings['mintpay_api_token'] ?? '')) !== '';
$recaptchaCheckoutEnabled = RecaptchaHelper::shouldProtectCheckout($settings);
$recaptchaSiteKey = $recaptchaCheckoutEnabled ? RecaptchaHelper::siteKey($settings) : '';

$kokoLogoUrl = $baseUrl . 'assets/icons/payment-gateways/koko-home.png?v=' . (@filemtime(ROOT_PATH . 'assets/icons/payment-gateways/koko-home.png') ?: time());
$mintpayLogoUrl = $baseUrl . 'assets/icons/payment-gateways/mintpay.png?v=' . (@filemtime(ROOT_PATH . 'assets/icons/payment-gateways/mintpay.png') ?: time());
$mainImageUrl = ImageHelper::uploadUrl(
    $product['main_image'] ?? '',
    'https://via.placeholder.com/960x1200?text=' . urlencode($product['title'] ?? 'Product')
);
$sizeGuideImage = ImageHelper::uploadUrl($product['size_guide_image'] ?? '', '');
$hasSizeGuide = !empty($product['size_guide_id']) || trim((string) $sizeGuideImage) !== '';
$shortDescription = trim((string) ($product['short_description'] ?? ''));
$longDescription = trim((string) ($product['description'] ?? ''));
$formattedLongDescription = TextFormatterHelper::renderSimpleMarkup($longDescription);
$categoryName = trim((string) ($product['category_name'] ?? ''));
$parentCategoryName = trim((string) ($product['parent_category_name'] ?? ''));
$categoryMap = [];
if (!empty($categories) && is_array($categories)) {
    foreach ($categories as $categoryRow) {
        $categoryMap[(int) ($categoryRow['id'] ?? 0)] = $categoryRow;
    }
}
$productCategoryId = (int) ($product['category_id'] ?? 0);
$productCategory = $productCategoryId > 0 && isset($categoryMap[$productCategoryId]) ? $categoryMap[$productCategoryId] : null;
$parentCategoryId = $productCategory && !empty($productCategory['parent_id']) ? (int) $productCategory['parent_id'] : 0;
$parentCategoryLink = $parentCategoryId > 0 && isset($categoryMap[$parentCategoryId])
    ? ['id' => $parentCategoryId, 'name' => (string) ($categoryMap[$parentCategoryId]['name'] ?? '')]
    : null;
$currentCategoryLink = $productCategoryId > 0 ? ['id' => $productCategoryId, 'name' => $categoryName !== '' ? $categoryName : (string) ($productCategory['name'] ?? '')] : null;
$stockSnapshot = $stock_snapshot ?? [];
$stockStatus = (string) ($stockSnapshot['status'] ?? 'in_stock');
$stockStatusLabels = [
    'in_stock' => 'In Stock',
    'low_stock' => 'Low Stock',
    'out_of_stock' => 'Out of Stock'
];
$stockStatusLabel = $stockStatusLabels[$stockStatus] ?? 'In Stock';
$stockStatusQty = array_key_exists('available_qty', $stockSnapshot) ? $stockSnapshot['available_qty'] : null;
$hasVariations = !empty($variations) && is_array($variations);
$initialPurchaseDisabled = $hasVariations || $stockStatus === 'out_of_stock' || ($stockStatus === 'track_stock' && (int) ($stockStatusQty ?? 0) <= 0);
$paymentModeLogos = [];
if ($whatsappEnabled) {
    $paymentModeLogos[] = ['mode' => 'whatsapp', 'label' => 'WhatsApp', 'src' => $baseUrl . 'assets/icons/payment-gateways/whatsapp-order.png', 'alt' => 'WhatsApp order'];
}
if ($codEnabled) {
    $paymentModeLogos[] = ['mode' => 'cod', 'label' => 'COD', 'src' => $baseUrl . 'assets/icons/payment-gateways/cod.png', 'alt' => 'Cash on delivery'];
}
if ($payhereReady) {
    $paymentModeLogos[] = ['mode' => 'payhere', 'label' => 'Card Payments', 'src' => $baseUrl . 'assets/icons/payment-gateways/payhere2.png', 'alt' => 'Card Payments'];
}
if ($kokoEnabled) {
    $paymentModeLogos[] = ['mode' => 'koko', 'label' => 'KOKO Payments', 'src' => $baseUrl . 'assets/icons/payment-gateways/koko.png', 'alt' => 'KOKO Payments'];
}
if ($mintpayEnabled) {
    $paymentModeLogos[] = ['mode' => 'mintpay', 'label' => 'Mintpay', 'src' => $baseUrl . 'assets/icons/payment-gateways/mintpay.png', 'alt' => 'Mintpay'];
}
if ($bankTransferEnabled) {
    $paymentModeLogos[] = ['mode' => 'bank_transfer', 'label' => 'Bank Transfer', 'src' => $baseUrl . 'assets/icons/payment-gateways/bank.png', 'alt' => 'Bank transfer'];
}
$gallerySlides = [
    [
        'path' => (string) ($product['main_image'] ?? ''),
        'url' => $mainImageUrl,
        'alt' => (string) ($product['title'] ?? 'Product image')
    ]
];
if (!empty($gallery) && is_array($gallery)) {
    foreach ($gallery as $galleryIndex => $gImg) {
        $gUrl = ImageHelper::uploadUrl($gImg, '');
        if ($gUrl === '') {
            continue;
        }
        $gallerySlides[] = [
            'path' => (string) $gImg,
            'url' => $gUrl,
            'alt' => (string) ($product['title'] ?? 'Product') . ' gallery image ' . ((int) $galleryIndex + 1)
        ];
    }
}
$galleryCount = count($gallerySlides);
$hasGalleryCarousel = $galleryCount > 1;
$deliveryApplyAllDistricts = !empty($settings['delivery_apply_all_districts']);
$deliveryAllFirstKg = (float) ($settings['delivery_all_first_kg'] ?? 0);
$deliveryAllAdditionalKg = (float) ($settings['delivery_all_additional_kg'] ?? 0);
$operationalWhatsappIcon = $baseUrl . 'assets/icons/operational/whatsapp-inquiry.png';
$operationalHeartIcon = $baseUrl . 'assets/icons/operational/' . rawurlencode('like product.png');
$operationalHeartIconActive = $baseUrl . 'assets/icons/operational/' . rawurlencode('active like product.png');
$operationalShareIcon = $baseUrl . 'assets/icons/operational/' . rawurlencode('share product.png');
$inquiryWhatsappUrl = '';
if ($shopWhatsappTarget !== '') {
    $inquiryPrice = $productSalePrice !== null ? $productSalePrice : $productRegularPrice;
    $productLink = SeoHelper::absoluteUrl($baseUrl . 'shop/product/' . (int) ($product['id'] ?? 0));
    $inquiryMessage = "Hi, I’m interested in this product and would like to know more details. Could you please assist me?\n \n"
        . '• Product: ' . (string) ($product['title'] ?? 'Product') . "\n"
        . '• Price: ' . (string) $currency . ' ' . number_format((float) $inquiryPrice, 0) . "\n"
        . '• Link: ' . $productLink;
    $inquiryWhatsappUrl = 'https://wa.me/' . $shopWhatsappTarget . '?text=' . rawurlencode($inquiryMessage);
}
?>
<?php
require_once 'views/layouts/customer_layout.php';
customer_layout_start([
    'seo_title' => $seo_title ?? ($product['title'] ?? ''),
    'seo_description' => $seo_description ?? ($product['description'] ?? $shortDescription ?? ''),
    'seo_image' => $seo_image ?? ($product['main_image'] ?? ''),
    'seo_canonical' => $seo_canonical ?? '',
    'seo_type' => $seo_type ?? 'product',
    'seo_robots' => $seo_robots ?? '',
    'seo_json_ld' => $seo_json_ld ?? []
]);
?>
<?php if ($recaptchaCheckoutEnabled && $recaptchaSiteKey !== ''): ?>
    <script src="https://www.google.com/recaptcha/api.js?render=<?= htmlspecialchars($recaptchaSiteKey) ?>"></script>
<?php endif; ?>
<style>
        :root{--primary:var(--accent, #b68a2d);--primary-strong:var(--accent-red, #d4af37);--surface-low:var(--surface-soft, #fafafa);--surface-mid:var(--surface-soft, #fafafa);--ink:#1c1b1b;--muted:#6d6665;--shadow:0 24px 60px rgba(28,27,27,.08);--shadow-soft:0 14px 30px rgba(28,27,27,.06)}
        *{box-sizing:border-box} html{scroll-behavior:smooth;background:var(--surface)} body{margin:0;font-family:"Manrope",sans-serif;background:var(--surface);color:var(--ink)}
        *,*::before,*::after{border-radius:0 !important}
        h1,h2,h3,h4,h5{font-family:"Noto Serif",serif;font-weight:400;margin:0}
        a{color:inherit;text-decoration:none} img{display:block;max-width:100%}
        .page{overflow:hidden}
        .container{width:min(1600px,calc(100% - 96px));margin:0 auto}
        .main{padding-top:0}
        .product-hero{padding:34px 0 58px}
        .product-shell{display:grid;grid-template-columns:minmax(0,1.18fr) minmax(320px,.82fr);gap:28px;align-items:start}
        .visual-card,.summary-card,.product-card{box-shadow:var(--shadow);background:var(--surface)}
        .visual-card{overflow:hidden;position:relative}.back-chip{position:absolute;top:16px;left:16px;z-index:4;width:42px;height:42px;border-radius:0;display:flex;align-items:center;justify-content:center;background:var(--surface);box-shadow:0 8px 18px rgba(0,0,0,.08);font-size:18px;color:var(--ink)}
        .gallery-slider{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scroll-behavior:smooth;scrollbar-width:none;-ms-overflow-style:none}.gallery-slider::-webkit-scrollbar{display:none}
        .gallery-slide{min-width:100%;scroll-snap-align:start;padding:16px;background:var(--surface);display:flex;align-items:center;justify-content:center;min-height:700px}
        .gallery-slide picture,.gallery-slide img{display:block;width:100%;height:auto}
        .gallery-slide img{max-height:100%;object-fit:contain;object-position:center}
        .gallery-open-btn{all:unset;display:block;width:100%;height:100%;cursor:zoom-in}
        .gallery-open-btn picture,.gallery-open-btn img{display:block;width:100%;height:100%}
        .gallery-open-btn img{object-fit:contain;object-position:center}
        .gallery-dots{display:flex;gap:8px;justify-content:center;padding:14px 18px 14px;background:var(--surface)}.dot{width:9px;height:9px;border-radius:0;border:0;background:rgba(28,27,27,.16)}.dot.active{background:var(--primary)}
        .gallery-thumbs{display:grid;grid-template-columns:repeat(auto-fit,minmax(78px,1fr));gap:10px;padding:0 18px 18px;background:var(--surface)}
        .gallery-thumb{appearance:none;border:1px solid transparent;background:var(--surface);border-radius:0;overflow:hidden;padding:0;aspect-ratio:1/1;cursor:pointer;transition:border-color .2s ease,transform .2s ease,box-shadow .2s ease}
        .gallery-thumb:hover{transform:translateY(-1px)}
        .gallery-thumb.active{border-color:var(--primary);box-shadow:0 0 0 2px rgba(182,138,45,.16)}
        .gallery-thumb picture,.gallery-thumb img{display:block;width:100%;height:100%}
        .gallery-thumb img{object-fit:cover;object-position:center}
        .visual-copy{padding:22px 24px 24px}.visual-copy .section-title{font-family:"Noto Serif",serif;font-size:32px;letter-spacing:-.04em;line-height:1.02}.visual-copy p{margin:12px 0 0;color:var(--muted);line-height:1.8}
        .summary-card{padding:28px;position:sticky;top:104px}.summary-topline{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:16px}.chip{display:inline-flex;align-items:center;gap:8px;padding:8px 12px;border-radius:0;background:var(--surface);font-size:10px;letter-spacing:.2em;text-transform:uppercase;color:rgba(28,27,27,.68)}
        .pd-breadcrumb{font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:rgba(28,27,27,.46);line-height:1.5}.pd-title{font-family:"Noto Serif",serif;font-size:clamp(28px,3.2vw,44px);line-height:1.05;margin-top:10px}
        .price-row{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;margin:18px 0 8px}.price-stack{display:grid;gap:10px}.pd-prices{display:flex;align-items:baseline;gap:12px;flex-wrap:wrap;font-size:18px}.pd-old-price{text-decoration:line-through;color:rgba(28,27,27,.4);font-size:14px}.pd-sale-price{font-size:28px;font-weight:800;color:var(--ink)}
        .koko-installment-teaser{display:inline-flex;align-items:center;gap:12px;padding:12px 16px;border-radius:0;background:var(--surface);color:#166534;font-size:13px;font-weight:800;line-height:1.2;flex-wrap:nowrap;white-space:nowrap;overflow:hidden}.koko-installment-logo{height:18px;width:auto}
        .koko-installment-teaser-single{font-size:15px !important;gap:12px !important;padding:12px 16px !important}
        .koko-installment-teaser-single .koko-installment-logo{height:20px !important;width:auto !important}
        .mintpay-installment-teaser{display:inline-flex;align-items:center;gap:12px;padding:12px 16px;border-radius:0;background:var(--surface);color:#166534;font-size:13px;font-weight:800;line-height:1.2;flex-wrap:nowrap;white-space:nowrap;overflow:hidden}
        .mintpay-installment-teaser-single{font-size:15px !important;gap:12px !important;padding:12px 16px !important}
        .mintpay-installment-logo{height:20px;width:auto;flex-shrink:0;display:block;object-fit:contain}
        .btn-size-guide{display:inline-flex;align-items:center;gap:8px;min-height:42px;height:42px;border:1px solid var(--ink);background:var(--surface);color:var(--ink);font-weight:800;letter-spacing:.18em;text-transform:uppercase;font-size:10px;padding:0 14px;cursor:pointer;white-space:nowrap;width:max-content;border-radius:0;box-shadow:none}
        .btn-size-guide i{font-size:14px;line-height:1}
        .size-guide-lightbox .modal-content{position:relative;padding:0;max-width:min(92vw,760px);background:var(--surface);box-shadow:0 22px 50px rgba(0,0,0,.22)}
        .size-guide-lightbox .size-guide-close{position:absolute;top:12px;right:12px;cursor:pointer;z-index:100;background:rgba(255,255,255,0.92);border-radius:50%;padding:5px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 10px rgba(0,0,0,.12)}
        .size-guide-lightbox .size-guide-close i{color:#111;font-size:15px}
        .size-guide-lightbox picture,.size-guide-lightbox img{display:block;width:100%;height:auto;max-width:100%;border-radius:0 !important;object-fit:contain}
        .summary-short-desc{margin:18px 0 0;color:var(--muted);line-height:1.8;font-size:14px}
        .summary-desc{margin:20px 0 22px;color:var(--muted);line-height:1.85}
        .var-section{margin-bottom:18px}.var-label{display:block;margin-bottom:10px;font-size:11px;letter-spacing:.22em;text-transform:uppercase;color:rgba(28,27,27,.55)}.var-pills{display:flex;flex-wrap:wrap;gap:10px}
        .var-pill{padding:10px 14px;border:1px solid rgba(28,27,27,.12);border-radius:0;cursor:pointer;background:var(--surface);font-size:13px}.var-pill.active{border-color:var(--accent-red, var(--primary));background:color-mix(in srgb, var(--accent-red, var(--primary)) 8%, #ffffff);color:var(--accent-red, var(--primary));font-weight:700}.var-pill.is-disabled{opacity:.35;cursor:not-allowed;pointer-events:none;filter:grayscale(.15)}
        .stock-filter-actions{display:flex;justify-content:flex-end;margin:8px 0 18px}.stock-clear-btn{border:1px solid #f2b26b;background:#ff9f43;color:#fff;border-radius:0;padding:8px 14px;font-size:12px;font-weight:700;cursor:pointer}
        #productStockNotice{margin:0 0 18px;padding:12px 14px;border-radius:0;font-size:13px;font-weight:700}
        .qty-row{display:flex;align-items:center;justify-content:flex-start;gap:16px;flex-wrap:wrap;margin:20px 0 10px}
        .qty-box{display:flex;align-items:center;border:1px solid var(--ink);border-radius:0;background:var(--surface);height:42px;overflow:hidden}.qty-box button{border:none;background:transparent;width:40px;height:100%;font-size:18px;cursor:pointer;color:var(--ink);display:flex;align-items:center;justify-content:center}.qty-box button:first-child{border-right:1px solid var(--ink)}.qty-box button:last-child{border-left:1px solid var(--ink)}.qty-box input{width:48px;height:100%;text-align:center;border:none;font-weight:700;font-size:14px;outline:none;color:var(--ink);padding:0}
        .summary-inline-action{margin:0}
        .pd-bottom-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin-top:22px}
        .btn-action{
            min-height:54px;
            border:0;
            border-radius:0;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:10px;
            padding:0 18px;
            font-size:14px;
            font-weight:800;
            letter-spacing:0;
            text-transform:uppercase;
            cursor:pointer;
            transition:transform .2s ease, box-shadow .2s ease, opacity .2s ease;
        }
        .btn-action:hover{transform:translateY(-1px)}
        .btn-order-now{background:var(--btn-ordernow-bg, var(--primary));color:var(--btn-ordernow-text, #fff);box-shadow:0 12px 24px rgba(182,138,45,.18)}
        .btn-cart{background:var(--btn-addcart-bg, var(--ink));color:var(--btn-addcart-text, #fff);box-shadow:0 12px 24px rgba(28,27,27,.14)}
        .action-note{margin-top:14px;font-size:12px;line-height:1.7;color:var(--muted)}
        .detail-card{background:var(--surface);box-shadow:var(--shadow-soft);padding:24px}.detail-card h3{font-size:26px;margin-bottom:14px;font-family:"Noto Serif",serif}.detail-card p{margin:0;color:var(--muted);line-height:1.9}.features-list{display:grid;gap:10px;margin-top:16px}.feature-line{display:flex;gap:10px;align-items:flex-start;color:var(--ink);font-size:13px;line-height:1.7}.feature-line i{color:var(--accent-red, var(--primary));margin-top:3px}
        .section{padding:72px 0}.section-surface-low{background:var(--surface-low)}.section-head{display:flex;align-items:end;justify-content:space-between;gap:24px;margin-bottom:28px}.section-head-left{max-width:720px}.label{display:block;margin-bottom:6px;font-size:11px;letter-spacing:.26em;text-transform:uppercase;color:rgba(28,27,27,.55)}.section-title{font-family:"Noto Serif",serif;font-size:clamp(34px,4vw,54px);letter-spacing:-.04em;line-height:1.02}.section-link{font-size:11px;font-weight:800;letter-spacing:.22em;text-transform:uppercase;color:inherit;display:inline-flex;align-items:center;gap:10px}.section-link::after{content:"";width:44px;height:1px;background:currentColor;opacity:.35}
        .related-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:22px}.product-media{aspect-ratio:3/4;overflow:hidden;background:var(--surface);display:flex;align-items:center;justify-content:center}.product-media img{width:100%;height:100%;object-fit:contain;object-position:center;transition:transform .7s ease}.product-card:hover .product-media img{transform:scale(1.03)}.product-body{padding:18px 16px 20px}.product-top{display:flex;align-items:start;justify-content:space-between;gap:18px;margin-bottom:10px}.product-name{font-family:"Noto Serif",serif;font-size:18px;line-height:1.22}.product-price{font-size:12px;font-weight:800;white-space:nowrap}.product-desc{color:var(--muted);font-size:13px;line-height:1.65;margin:0 0 16px}.product-btn{width:100%;min-height:48px;border:0;border-radius:0;background:transparent;color:var(--ink);font-size:11px;font-weight:800;letter-spacing:.22em;text-transform:uppercase;box-shadow:inset 0 0 0 1px rgba(28,27,27,.12)}
        .empty-state{padding:56px 24px;text-align:center;background:var(--surface);box-shadow:var(--shadow-soft)}.empty-state h3{font-size:24px;margin-bottom:10px}.empty-state p{margin:0;color:var(--muted);line-height:1.8}
        .lightbox-slider{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;width:min(92vw,720px);max-height:82vh;border-radius:18px;scrollbar-width:none;-ms-overflow-style:none;-webkit-overflow-scrolling:touch;touch-action:pan-x pinch-zoom;background:var(--surface)}.lightbox-slider::-webkit-scrollbar{display:none}.lightbox-slide{min-width:100%;width:100%;scroll-snap-align:center;display:flex;align-items:center;justify-content:center;background:var(--surface)}.lightbox-slide img{width:100%;max-height:82vh;object-fit:contain;display:block;border-radius:18px;user-select:none;-webkit-user-drag:none}
        .hide-scrollbar{-ms-overflow-style:none;scrollbar-width:none}.hide-scrollbar::-webkit-scrollbar{display:none}
        @media (max-width:1180px){.container{width:min(100% - 48px,1600px)}.product-shell{grid-template-columns:1fr}.summary-card{position:relative;top:0}.related-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.gallery-slide{min-height:620px}}
        @media (max-width:760px){.container{width:100%}.product-ui .container,.product-hero .container,.related-section .container{padding-left:14px !important;padding-right:14px !important}.main{padding-top:0}.product-hero{padding:18px 0 48px}.gallery-slide{min-height:420px;padding:10px}.gallery-thumbs{grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;padding:0 14px 14px}.visual-copy{padding:18px}.summary-card{padding:20px}.pd-bottom-actions{grid-template-columns:1fr}.related-grid{grid-template-columns:1fr}.section{padding:64px 0}}
    </style>
    <style>
        .product-ui{padding:24px 0 72px;background:var(--surface)}
        .product-breadcrumbs{margin:0 0 18px;font-size:11px;letter-spacing:.24em;text-transform:uppercase;color:rgba(28,27,27,.48);line-height:1.6}
        .product-showcase{display:grid;grid-template-columns:minmax(0,1.34fr) minmax(360px,.76fr);gap:32px;align-items:start}
        .gallery-rail{display:grid;grid-template-columns:92px minmax(0,1fr);gap:16px;align-items:start;min-width:0}
        .gallery-rail.single-image{grid-template-columns:minmax(0,1fr)}
        .gallery-thumb-rail{display:flex;flex-direction:column;gap:12px;position:sticky;top:108px;max-height:calc(100vh - 136px);overflow:auto;padding-right:4px}
        .gallery-thumb-btn{width:100%;border:1px solid rgba(28,27,27,.12);background:var(--surface);padding:0;overflow:hidden;cursor:pointer;aspect-ratio:1/1;box-shadow:var(--shadow-soft);transition:border-color .2s ease,transform .2s ease,box-shadow .2s ease}
        .gallery-thumb-btn:hover{transform:translateY(-1px)}
        .gallery-thumb-btn.active{border-color:var(--ink);box-shadow:0 0 0 2px rgba(28,27,27,.08)}
        .gallery-thumb-btn picture,.gallery-thumb-btn img{display:block;width:100%;height:100%}
        .gallery-thumb-btn img{object-fit:contain;object-position:center}
        .gallery-main{position:relative;background:var(--surface);border:1px solid rgba(28,27,27,.12);box-shadow:var(--shadow-soft);overflow:hidden;aspect-ratio:1 / 1;border-radius:0 !important;max-width:760px;margin:0 auto}
        .gallery-discount-badge{
            position:absolute;
            top:12px;
            right:12px;
            z-index:5;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            min-height:34px;
            padding:8px 12px;
            background:#d4af37;
            color:#fff;
            font-size:11px;
            font-weight:800;
            letter-spacing:.14em;
            text-transform:uppercase;
            box-shadow:var(--shadow-soft);
        }
        .gallery-slider{height:100%;border-radius:0 !important;background:var(--surface) !important;min-height:0 !important}
        .gallery-slide{min-width:100%;scroll-snap-align:start;padding:0;background:var(--surface);display:flex;align-items:center;justify-content:center;height:100%}
        .gallery-slide picture,.gallery-slide img{display:block;width:100%;height:100%;max-width:100%;max-height:100%}
        .gallery-slide picture{border-radius:0 !important;overflow:visible !important}
        .gallery-slide img{aspect-ratio:auto !important;object-fit:contain !important;object-position:center !important;border-radius:0 !important;width:100% !important;height:100% !important;max-height:100% !important}
        .gallery-open-btn{all:unset;display:flex;align-items:center;justify-content:center;width:100%;height:100%;cursor:zoom-in}
        .gallery-open-btn picture,.gallery-open-btn img{display:block;width:100%;height:100%;max-width:100%;max-height:100%}
        .gallery-open-btn picture{border-radius:0 !important;overflow:visible !important}
        .gallery-nav{position:absolute;bottom:18px;z-index:3;width:40px;height:40px;border:0;background:var(--surface);color:var(--ink);display:flex;align-items:center;justify-content:center;box-shadow:0 8px 18px rgba(0,0,0,.08);cursor:pointer}
        .gallery-nav.prev{left:18px}.gallery-nav.next{right:18px}
        .product-summary{position:sticky;top:108px;display:grid;gap:18px;padding:0 4px 0 0}
        .summary-kicker{display:inline-flex;align-items:center;gap:8px;padding:7px 10px;background:var(--surface);border:1px solid rgba(28,27,27,.12);font-size:10px;letter-spacing:.2em;text-transform:uppercase;width:fit-content}
        .summary-chips{display:flex;flex-wrap:wrap;gap:8px}
        .summary-chip{display:inline-flex;align-items:center;gap:8px;padding:8px 10px;border:1px solid rgba(28,27,27,.12);background:var(--surface);font-size:10px;letter-spacing:.18em;text-transform:uppercase;color:rgba(28,27,27,.72);transition:border-color .2s ease, transform .2s ease, box-shadow .2s ease}
        .summary-chip:hover{border-color:var(--accent-red, var(--primary));transform:translateY(-1px);box-shadow:0 8px 18px rgba(31,31,31,.06)}
        .summary-operational-icons{display:none;align-items:center;gap:4px;margin-left:auto}
        .summary-operational-icon{display:inline-flex;align-items:center;justify-content:center}
        .summary-operational-icon-link{display:inline-flex;align-items:center;justify-content:center}
        .summary-operational-icon-btn{border:0;background:transparent;padding:0;cursor:pointer}
        .summary-operational-icon img{display:block;width:24px;height:24px;object-fit:contain}
        .summary-title{font-family:sans-serif !important;font-size:clamp(24px,2.2vw,32px);line-height:1.12;letter-spacing:0;text-transform:none !important;margin:0}
        .summary-price-stack{display:grid;gap:10px}
        .summary-prices{display:flex;align-items:baseline;gap:12px;flex-wrap:wrap}
        .summary-sale-price{font-size:28px;font-weight:800;color:var(--accent-red, var(--primary))}
        .summary-old-price{font-size:14px;color:rgba(28,27,27,.42);text-decoration:line-through;font-weight:600}
        .summary-subline{margin-top:2px;font-size:13px;line-height:1.7;color:var(--muted)}
        .summary-installment{display:inline-flex;align-items:center;gap:10px;padding:10px 14px;background:var(--surface);border:1px solid rgba(28,27,27,.12);color:#166534;font-size:13px;font-weight:800;line-height:1.2;width:fit-content}
        .summary-installment .koko-installment-logo{height:18px;width:auto;flex-shrink:0;display:block}
        .summary-panel{display:grid;gap:18px;padding-top:4px}
        .summary-section{display:grid;gap:10px}
        .summary-label{font-size:11px;letter-spacing:.24em;text-transform:uppercase;color:rgba(28,27,27,.6)}
        .variant-pills{display:flex;flex-wrap:wrap;gap:8px}
        .variant-pill{padding:9px 12px;border:1px solid rgba(28,27,27,.14);background:var(--surface);font-size:11px;letter-spacing:.16em;text-transform:uppercase;cursor:pointer;-webkit-appearance:none;appearance:none;font:inherit;line-height:1.2}
        .variant-pill.active{background:var(--accent-red, var(--primary));color:#fff;border-color:var(--accent-red, var(--primary))}
        .product-toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%) translateY(18px);min-width:240px;max-width:min(92vw,420px);padding:14px 18px;border-radius:0;background:var(--ink);color:#fff;box-shadow:var(--shadow-soft);opacity:0;pointer-events:none;transition:opacity .2s ease,transform .2s ease;z-index:10020;display:flex;align-items:center;justify-content:space-between;gap:14px}
        .product-toast.show{opacity:1;transform:translateX(-50%) translateY(0);pointer-events:auto}
        .product-toast.success{background:var(--btn-cart-whatsapp-bg, #17663b)}
        .product-toast.error{background:#a43838}
        .product-toast .toast-text{font-size:13px;line-height:1.5;font-weight:600;letter-spacing:.02em}
        .cart-confirm-overlay{position:fixed;inset:0;display:none;align-items:center;justify-content:center;padding:18px;background:rgba(0,0,0,.58);z-index:10030}
        .cart-confirm{width:min(92vw,420px);background:var(--surface);border:1px solid rgba(31,31,31,.10);box-shadow:none;padding:24px 22px 22px;display:grid;gap:18px}
        .cart-confirm-head{display:grid;gap:8px;justify-items:center;text-align:center}
        .cart-confirm-head h3{margin:0;font-size:24px;line-height:1.1;font-weight:700;color:#111;letter-spacing:-.03em;font-family:sans-serif}
        .cart-confirm-head p{margin:0;color:#777;font-size:13px;line-height:1.7}
        .cart-confirm-actions{display:flex;justify-content:center;gap:10px;flex-wrap:wrap}
        .cart-confirm-actions button{min-width:128px;min-height:46px;border:1px solid var(--ink);background:var(--ink);color:#fff;font-size:12px;font-weight:900;letter-spacing:.14em;text-transform:uppercase;cursor:pointer;padding:0 14px}
        .cart-confirm-actions .btn-view-cart{background:var(--btn-ordernow-bg, var(--primary));border-color:var(--btn-ordernow-bg, var(--primary));color:var(--btn-ordernow-text, #fff)}
        #orderModal .modal{width:min(92vw,610px);max-height:90vh;overflow-y:auto;background:var(--surface);border:1px solid rgba(31,31,31,.10);box-shadow:none;padding:24px 24px 22px;border-radius:0}
        #orderModal .modal-head{position:relative;display:grid;gap:6px;justify-items:center;text-align:center;margin-bottom:18px;padding-right:42px}
        #orderModal .modal-head h3{margin:0;font-size:28px;line-height:1.05;font-weight:900;color:#111;letter-spacing:-.03em;font-family:sans-serif}
        #orderModal .modal-head p{margin:0;max-width:430px;color:#777;font-size:13px;line-height:1.6}
        #orderModal .modal-close{position:absolute;right:0;top:0;width:38px;height:38px;border:1px solid rgba(31,31,31,.14);background:var(--surface);color:#111;display:inline-flex;align-items:center;justify-content:center;cursor:pointer}
        #orderModal .modal-form{display:grid;gap:12px}
        #orderModal .input-row{display:grid;grid-template-columns:1fr 1fr;gap:10px}
        #orderModal .field label{display:block;margin-bottom:5px;font-size:10px;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:#7c7777}
        #orderModal .field input,#orderModal .field textarea,#orderModal .field select{width:100%;min-height:46px;padding:10px 12px;border:1px solid rgba(31,31,31,.18);background:var(--surface);color:#111;font:inherit;box-shadow:inset 0 1px 0 rgba(255,255,255,.7);border-radius:0}
        #orderModal .field textarea{min-height:90px;resize:vertical}
        #orderModal .field input:focus,#orderModal .field textarea:focus,#orderModal .field select:focus{outline:none;border-color:rgba(182,138,45,.42);box-shadow:0 0 0 3px rgba(182,138,45,.10)}
        #orderModal .totals-box{background:#fafafa;border:1px solid rgba(31,31,31,.08);padding:16px 18px;display:grid;gap:10px;margin-top:4px}
        #orderModal .totals-row{display:flex;justify-content:space-between;gap:12px;font-size:13px}
        #orderModal .totals-row span{color:#7c7777}
        #orderModal .totals-row strong{font-size:14px;color:#111}
        #orderModal .modal-actions{display:flex;gap:10px;margin-top:2px}
        #orderModal .modal-actions button{flex:1;min-height:48px;border:1px solid rgba(31,31,31,.14);background:#f7f7f7;color:#111;font-size:12px;font-weight:900;letter-spacing:.12em;text-transform:uppercase;cursor:pointer}
        #orderModal .modal-actions .primary,#orderModal .modal-actions #orderSubmitButton{background:var(--btn-ordernow-bg, var(--primary)) !important;border-color:var(--btn-ordernow-bg, var(--primary)) !important;color:var(--btn-ordernow-text, #fff) !important;box-shadow:none}
        #orderModal .modal-actions #orderSubmitButton.order-submit-whatsapp{background:#289b26 !important;border-color:#289b26 !important;color:#fff !important}
        #orderModal .bank-details-box{display:none;background:#fee2e2;border:1px solid #fecaca;padding:14px}
        #orderModal .bank-details-box strong{display:block;font-size:13px;font-weight:900;color:#000;margin-bottom:6px}
        #orderModal .bank-details-box .text{font-size:12px;color:#000;line-height:1.7;white-space:pre-wrap}
        .qty-row{display:flex;align-items:center;gap:14px;flex-wrap:wrap}
        .qty-row .qty-box{height:44px}
        .summary-actions{display:flex;align-items:stretch;gap:14px}
        .summary-actions .btn-action{flex:1 1 0;min-width:0;width:100%}
        .btn-action{min-height:54px;border:1px solid var(--ink);border-radius:0;display:inline-flex;align-items:center;justify-content:center;gap:10px;padding:0 18px;font-size:14px;font-weight:800;letter-spacing:0;text-transform:uppercase;cursor:pointer;transition:transform .2s ease,box-shadow .2s ease,opacity .2s ease}
        .btn-action:disabled{opacity:.45;cursor:not-allowed;transform:none;box-shadow:none}
        .btn-action:hover{transform:translateY(-1px)}
        .btn-buy-now{background:var(--btn-ordernow-bg, var(--primary));color:var(--btn-ordernow-text, #fff);box-shadow:0 12px 24px rgba(182,138,45,.18)}
        .btn-add-cart{background:var(--btn-addcart-bg, var(--ink));color:var(--btn-addcart-text, #fff);box-shadow:0 12px 24px rgba(28,27,27,.14)}
        .summary-stock-row{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
        .summary-stock-badge{display:inline-flex;align-items:center;gap:8px;padding:9px 12px;border:1px solid rgba(28,27,27,.12);background:var(--surface);font-size:11px;letter-spacing:.16em;text-transform:uppercase;font-weight:800}
        .summary-stock-badge i{font-size:8px}
        .summary-stock-in_stock{color:color-mix(in srgb, var(--btn-cart-whatsapp-bg, #17663b) 88%, #000);border-color:rgba(23,102,59,.16);background:color-mix(in srgb, var(--btn-cart-whatsapp-bg, #17663b) 10%, #ffffff)}
        .summary-stock-low_stock{color:#9a6400;border-color:rgba(154,100,0,.16);background:color-mix(in srgb, #ff9f43 10%, var(--surface))}
        .summary-stock-out_of_stock{color:#a43838;border-color:rgba(164,56,56,.16);background:color-mix(in srgb, #a43838 10%, var(--surface))}
        .summary-payment-logos{display:flex;flex-wrap:wrap;gap:10px;align-items:center}
        .summary-payment-logo{display:inline-flex;align-items:center;justify-content:center;width:82px;height:50px;padding:8px 10px;border:1px solid rgba(28,27,27,.12);background:var(--surface);box-shadow:0 6px 16px rgba(28,27,27,.05)}
        .summary-payment-logo-btn{cursor:pointer;font:inherit;transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease}
        .summary-payment-logo-btn:hover{transform:translateY(-2px);border-color:rgba(28,27,27,.35);box-shadow:0 10px 20px rgba(28,27,27,.1)}
        .summary-installment-clickable{cursor:pointer;transition:transform .18s ease,box-shadow .18s ease}
        .summary-installment-clickable:hover{transform:translateY(-1px);box-shadow:0 8px 18px rgba(28,27,27,.08)}
        .related-card .koko-installment-teaser,.related-card .mintpay-installment-teaser{margin-top:8px;display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:700;padding:5px 8px;border:1px solid rgba(28,27,27,.1);background:var(--surface);color:var(--ink)}
        .related-card .koko-installment-logo,.related-card .mintpay-installment-logo{height:14px;width:auto;display:block;flex-shrink:0}
        .summary-payment-logo img{max-width:100%;max-height:100%;object-fit:contain}
        .summary-operational-icons-desktop{display:inline-flex;align-items:center;gap:4px;margin-top:12px}
        .summary-operational-icons-desktop .summary-operational-icon img{width:24px;height:24px}
        .share-modal-overlay{position:fixed;inset:0;display:none;align-items:center;justify-content:center;padding:16px;background:rgba(0,0,0,.5);z-index:3250}
        .share-modal{width:min(92vw,420px);background:var(--surface);border:1px solid rgba(28,27,27,.14);padding:18px}
        .share-modal-head{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px}
        .share-modal-head h3{margin:0;font-size:18px;letter-spacing:.08em;text-transform:uppercase;font-family:sans-serif}
        .share-modal-close{width:34px;height:34px;border:1px solid rgba(28,27,27,.16);background:var(--surface);cursor:pointer}
        .share-modal-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px}
        .share-modal-btn{min-height:48px;min-width:48px;border:1px solid rgba(28,27,27,.14);background:var(--surface);cursor:pointer;display:inline-flex;align-items:center;justify-content:center;font-size:18px;color:#1c1b1b;transition:border-color .2s ease,color .2s ease,transform .2s ease}
        .share-modal-btn:hover{border-color:var(--primary);color:var(--primary);transform:translateY(-1px)}
        .payment-method-toggle{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
        .payment-method-toggle-btn{min-height:40px;padding:0 16px;border-radius:0;font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;cursor:pointer}
        .payment-method-toggle-btn.pay-now{background:#fff;border:1px solid #b68a2d;color:#b68a2d}
        .payment-method-toggle-btn.pay-later{background:#fff;border:1px solid #111;color:#111}
        .payment-method-toggle-btn.is-active{box-shadow:0 6px 14px rgba(182,138,45,.2)}
        .payment-method-toggle-btn.pay-now.is-active{background:linear-gradient(135deg,#b68a2d 0%,#d4af37 52%,#a8791d 100%);border-color:#b68a2d;color:#fff}
        .payment-method-toggle-btn.pay-later.is-active{background:#111;border-color:#111;color:#fff}
        .payment-method-card-logo{width:64px;height:44px;flex:0 0 64px;display:flex;align-items:center;justify-content:center;padding:5px;background:rgba(255,255,255,.62);overflow:hidden}
        .payment-method-card-logo img{display:block;max-width:100%;max-height:100%;width:auto;height:auto;object-fit:contain}
        .share-modal-copy-status{margin-top:10px;font-size:12px;color:#17663b;min-height:18px}
        .summary-long-description{display:grid;gap:12px;padding:18px 0 0;margin-top:4px;border-top:1px solid rgba(28,27,27,.08)}
        .summary-long-description h3{font-size:18px;letter-spacing:-.02em;text-transform:uppercase}
        .summary-long-description .text{color:var(--muted);line-height:1.85;font-size:14px}
        .product-details-panel{margin-top:28px;border:1px solid rgba(28,27,27,.12);background:var(--surface);box-shadow:var(--shadow-soft);padding:22px 24px}
        .product-details-panel h3{margin:0 0 12px;font-size:22px;letter-spacing:-.02em;text-transform:uppercase;font-family:sans-serif !important}
        .product-details-panel .text{color:rgba(28,27,27,.78);line-height:1.68;font-size:15px;letter-spacing:.01em}
        .product-details-panel .text p{margin:0 0 10px}
        .product-details-panel .text p:last-child{margin-bottom:0}
        .product-details-panel .text ul{margin:0 0 12px;padding-left:20px;display:grid;gap:4px}
        .product-details-panel .text ul:last-child{margin-bottom:0}
        .product-details-panel .text li{margin:0}
        .product-details-panel .text strong{font-weight:800;color:#1c1b1b}
        .product-details-panel .text em{font-style:italic}
        .product-details-panel .text del{opacity:.72}
        .product-details-panel .text .text-spacer{width:100%}
        .product-details-panel .text .text-spacer-2{height:18px}
        .product-details-panel .text .text-spacer-3{height:28px}
        .product-details-panel .text .text-spacer-4{height:40px}
        .order-flash{margin:0 0 16px;padding:14px 16px;border:1px solid rgba(182,138,45,.22);background:color-mix(in srgb, var(--accent-red, var(--primary)) 8%, #ffffff);color:#7a5a14;font-size:13px;line-height:1.7}
        .order-flash strong{display:block;font-size:11px;letter-spacing:.18em;text-transform:uppercase;margin-bottom:4px}
        /* Inline checkout replaces the legacy overlay flow on the product page. */
        .product-summary .payment-sheet-overlay,
        .product-summary .modal-overlay{position:static !important;inset:auto !important;z-index:auto !important;display:none !important;align-items:initial !important;justify-content:initial !important;padding:0 !important;background:transparent !important}
        .product-summary .payment-sheet-overlay.is-inline-open,
        .product-summary .modal-overlay.is-inline-open{display:block !important}
        .product-summary .payment-sheet,
        .product-summary #orderModal .modal{width:100% !important;max-width:none !important;max-height:none !important;overflow:visible !important;background:var(--surface) !important;border:1px solid rgba(28,27,27,.12) !important;border-radius:0 !important;padding:20px !important;box-shadow:0 14px 30px rgba(28,27,27,.06) !important}
        .product-summary .payment-sheet{margin-top:18px}
        .product-summary #orderModal .modal{margin-top:18px}
        .product-summary .payment-sheet > div:first-child{display:none}
        .product-summary .payment-sheet > div:nth-child(2){margin-bottom:18px !important;align-items:flex-start !important}
        .product-summary .payment-sheet > div:nth-child(2) > div:first-child{width:100%}
        .product-summary .payment-sheet > div:nth-child(2) > button{display:none}
        .product-summary .payment-sheet .payment-method-toggle{margin-top:14px}
        .product-summary .payment-sheet .payment-method-card{border-radius:0 !important}
        .product-summary #orderModal .modal-head{justify-items:initial;text-align:left;padding-right:0}
        .product-summary #orderModal .modal-head h3{font-size:22px}
        .inline-checkout-change{margin-top:10px;border:0;background:transparent;color:var(--primary);padding:0;font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;cursor:pointer}
        .inline-checkout-change:hover{text-decoration:underline}
        .related-section{padding-top:82px}
        .related-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:26px}
        .related-heading h2{font-family:sans-serif;font-size:clamp(20px,2vw,28px);letter-spacing:-.02em;text-transform:uppercase}
        .related-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:28px 22px}
        .related-card{display:grid;gap:12px}
        .related-media{display:block;aspect-ratio:4/5;overflow:hidden;background:var(--surface);border:1px solid rgba(28,27,27,.12);box-shadow:var(--shadow-soft)}
        .related-media img{width:100%;height:100%;object-fit:cover;transition:transform .7s ease}
        .related-card:hover .related-media img{transform:scale(1.03)}
        .related-title{margin:0;font-family:sans-serif;font-size:14px;line-height:1.35;letter-spacing:.02em;text-transform:uppercase}
        .related-price{font-size:15px;font-weight:800;color:#d4af37}
        .related-old-price{font-size:12px;color:rgba(28,27,27,.42);text-decoration:line-through}
        .related-card .product-btn{display:none}
        .gallery-dots{display:none}
        @media (max-width:1180px){.product-showcase{grid-template-columns:1fr}.gallery-rail{grid-template-columns:82px minmax(0,1fr)}.product-summary{position:relative;top:0;padding:0}.related-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media (max-width:760px){.product-ui{padding:18px 0 64px}.gallery-rail{grid-template-columns:1fr;gap:10px}.gallery-thumb-rail{position:relative;top:0;flex-direction:row;gap:8px;max-height:none;overflow-x:auto;overflow-y:hidden;padding-right:0;padding-bottom:4px}.gallery-thumb-btn{min-width:72px;max-width:72px}.gallery-main{aspect-ratio:auto !important;overflow:visible;border:1px solid rgba(28,27,27,.12);box-shadow:var(--shadow-soft);background:var(--surface);border-radius:0 !important}.gallery-slider{height:auto !important;border-radius:0 !important;background:var(--surface) !important}.gallery-slide{padding:0;align-items:flex-start;justify-content:flex-start;min-height:0;background:var(--surface);height:auto}.gallery-open-btn{justify-content:flex-start;align-items:flex-start;height:auto}.gallery-slide picture,.gallery-slide img,.gallery-open-btn picture,.gallery-open-btn img{width:100% !important;max-width:100%;height:auto !important;max-height:none !important;object-fit:contain !important;aspect-ratio:auto !important;border-radius:0 !important}.gallery-slide picture,.gallery-open-btn picture{overflow:visible !important}.gallery-nav{width:36px;height:36px}.summary-operational-icons{display:inline-flex}.summary-operational-icons-desktop{display:none}.summary-actions{display:grid;grid-template-columns:1fr}.summary-actions .btn-action{font-size:16px;letter-spacing:0}.summary-payment-logo{width:72px;height:44px;padding:7px 8px}.summary-title{font-size:24px}.summary-sale-price{font-size:24px}.related-heading{align-items:flex-start;flex-direction:column}.related-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:18px 14px}.related-title{font-size:12px}#orderModal .modal{padding:18px}.koko-installment-teaser-single,.mintpay-installment-teaser-single{font-size:13px !important;gap:6px !important;padding:10px 12px !important}.koko-installment-teaser-single .koko-installment-logo,.mintpay-installment-teaser-single .mintpay-installment-logo{height:16px !important;width:auto !important}.mintpay-installment-teaser-single{display:grid !important;grid-template-columns:minmax(0,1fr) auto;align-items:center;white-space:normal;overflow:visible;width:100%;box-sizing:border-box}.mintpay-installment-teaser-single .mintpay-installment-text{white-space:normal;overflow:visible;text-overflow:clip;line-height:1.35}#orderModal .input-row{grid-template-columns:1fr}}
</style>

<style>
    @media (max-width:760px){
        .mintpay-installment-teaser-single{display:block !important;white-space:normal;overflow:visible;width:100%;box-sizing:border-box}
        .mintpay-installment-teaser-single .mintpay-installment-text{display:inline;white-space:normal;overflow:visible;text-overflow:clip;line-height:1.35}
        .mintpay-installment-teaser-single .mintpay-installment-logo{display:inline-block;vertical-align:middle;margin-left:4px}
    }
</style>

    <main class="main product-ui">
        <section class="product-hero">
            <div class="container">
        <div class="product-breadcrumbs">
            HOME / SHOP
            <?php if (!empty($currentCategoryLink)): ?>
                / <a href="<?= htmlspecialchars($baseUrl . 'shop/category/' . $currentCategoryLink['id']) ?>"><?= htmlspecialchars(strtoupper($currentCategoryLink['name'])) ?></a>
            <?php endif; ?>
            / <?= htmlspecialchars($product['title'] ?? 'PRODUCT') ?>
        </div>
            <?php if (!empty($_SESSION['order_error'])): ?>
                <div class="order-flash">
                    <strong>Checkout notice</strong>
                    <?= htmlspecialchars((string) $_SESSION['order_error']) ?>
                </div>
                <?php unset($_SESSION['order_error']); ?>
            <?php endif; ?>

                <div class="product-showcase">
                    <div class="gallery-rail<?= $hasGalleryCarousel ? '' : ' single-image' ?>">
                        <?php if ($hasGalleryCarousel): ?>
                            <div class="gallery-thumb-rail" aria-label="Gallery thumbnails">
                                <?php foreach ($gallerySlides as $slideIndex => $slide): ?>
                                    <button type="button" class="gallery-thumb-btn <?= $slideIndex === 0 ? 'active' : '' ?>" data-gallery-thumb="<?= (int) $slideIndex ?>" onclick="scrollToGallery(<?= (int) $slideIndex ?>)" aria-label="Open gallery image <?= (int) $slideIndex + 1 ?>">
                                        <?= ImageHelper::renderResponsivePicture(
                                            $slide['path'] ?? '',
                                            $slide['url'] ?? '',
                                            [
                                                'alt' => $slide['alt'] ?? 'Product image',
                                                'loading' => 'lazy',
                                                'decoding' => 'async',
                                                'fetchpriority' => 'low'
                                            ],
                                            'product_card'
                                        ) ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="gallery-main" style="border-radius:0 !important; overflow:hidden !important;">
                            <?php if ($productDiscountPercent > 0): ?>
                                <span class="gallery-discount-badge">-<?= (int) $productDiscountPercent ?>%</span>
                            <?php endif; ?>
                            <?php if ($hasGalleryCarousel): ?>
                                <div class="gallery-slider" data-gallery-slider>
                                    <?php foreach ($gallerySlides as $slideIndex => $slide): ?>
                                        <div class="gallery-slide" style="border-radius:0 !important; overflow:hidden !important;">
                                            <button type="button" class="gallery-open-btn" onclick="openImageModal(<?= (int) $slideIndex ?>)" aria-label="Open gallery image <?= (int) $slideIndex + 1 ?>" style="border-radius:0 !important; overflow:hidden !important;">
                                                <?= ImageHelper::renderResponsivePicture(
                                                    $slide['path'] ?? '',
                                                    $slide['url'] ?? '',
                                                    [
                                                        'class' => 'gallery-img ' . ($slideIndex === 0 ? 'current' : ''),
                                                        'alt' => $slide['alt'] ?? 'Product image',
                                                        'loading' => $slideIndex === 0 ? 'eager' : 'lazy',
                                                        'decoding' => $slideIndex === 0 ? 'sync' : 'async',
                                                        'fetchpriority' => $slideIndex === 0 ? 'high' : 'low',
                                                        'data-index' => (string) $slideIndex,
                                                        'style' => 'border-radius:0 !important; object-fit:contain !important; object-position:center !important; aspect-ratio:auto !important; width:100% !important; height:100% !important; max-width:100% !important; max-height:100% !important; display:block !important; clip-path:inset(0) !important;'
                                                    ],
                                                    'product_gallery'
                                                ) ?>
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="gallery-nav prev" data-gallery-prev aria-label="Previous image"><i class="fas fa-chevron-left"></i></button>
                                <button type="button" class="gallery-nav next" data-gallery-next aria-label="Next image"><i class="fas fa-chevron-right"></i></button>
                            <?php else: ?>
                                <?php $primarySlide = $gallerySlides[0] ?? ['path' => '', 'url' => $mainImageUrl, 'alt' => (string) ($product['title'] ?? 'Product image')]; ?>
                                <div class="gallery-slide" style="border-radius:0 !important; overflow:hidden !important;">
                                    <button type="button" class="gallery-open-btn" onclick="openImageModal(0)" aria-label="Open product image" style="border-radius:0 !important; overflow:hidden !important;">
                                        <?= ImageHelper::renderResponsivePicture(
                                            $primarySlide['path'] ?? '',
                                            $primarySlide['url'] ?? '',
                                            [
                                                'class' => 'gallery-img current',
                                                'alt' => $primarySlide['alt'] ?? 'Product image',
                                                'loading' => 'eager',
                                                'decoding' => 'sync',
                                                'fetchpriority' => 'high',
                                                'data-index' => '0',
                                                'style' => 'border-radius:0 !important; object-fit:contain !important; object-position:center !important; aspect-ratio:auto !important; width:100% !important; height:100% !important; max-width:100% !important; max-height:100% !important; display:block !important; clip-path:inset(0) !important;'
                                            ],
                                            'product_gallery'
                                        ) ?>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <aside class="product-summary">
                        <div class="summary-chips">
                            <?php if (!empty($parentCategoryLink) && !empty($parentCategoryLink['name'])): ?><a class="summary-chip" href="<?= htmlspecialchars($baseUrl . 'shop/category/' . $parentCategoryLink['id']) ?>"><?= htmlspecialchars($parentCategoryLink['name']) ?></a><?php endif; ?>
                            <?php if (!empty($currentCategoryLink) && !empty($currentCategoryLink['name'])): ?><a class="summary-chip" href="<?= htmlspecialchars($baseUrl . 'shop/category/' . $currentCategoryLink['id']) ?>"><?= htmlspecialchars($currentCategoryLink['name']) ?></a><?php endif; ?>
                            <span class="summary-operational-icons">
                                <?php if ($inquiryWhatsappUrl !== ''): ?>
                                    <a class="summary-operational-icon summary-operational-icon-link" href="<?= htmlspecialchars($inquiryWhatsappUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp inquiry">
                                        <img src="<?= htmlspecialchars($operationalWhatsappIcon) ?>" alt="WhatsApp inquiry icon">
                                    </a>
                                <?php else: ?>
                                    <span class="summary-operational-icon"><img src="<?= htmlspecialchars($operationalWhatsappIcon) ?>" alt="WhatsApp inquiry icon"></span>
                                <?php endif; ?>
                                <button
                                    type="button"
                                    class="summary-operational-icon summary-operational-icon-btn"
                                    onclick="toggleLikeIcon(this)"
                                    data-like-icon-button
                                    data-default-icon="<?= htmlspecialchars($operationalHeartIcon) ?>"
                                    data-active-icon="<?= htmlspecialchars($operationalHeartIconActive) ?>"
                                    aria-label="Like product">
                                    <img src="<?= htmlspecialchars($operationalHeartIcon) ?>" alt="Wishlist icon">
                                </button>
                                <button type="button" class="summary-operational-icon summary-operational-icon-btn" onclick="openSharePopup(event)" aria-label="Share product">
                                    <img src="<?= htmlspecialchars($operationalShareIcon) ?>" alt="Share icon">
                                </button>
                            </span>
                            <?php if (!empty($product['free_shipping'])): ?><span class="summary-chip">Free Shipping</span><?php endif; ?>
                        </div>

                        <h1 class="summary-title"><?= htmlspecialchars($product['title'] ?? 'Product') ?></h1>

                        <div class="summary-price-stack">
                            <div class="summary-prices">
                                <span class="summary-sale-price" id="productCurrentPrice"><?= htmlspecialchars($currency) ?> <?= number_format($productSalePrice !== null ? $productSalePrice : $productRegularPrice, 0) ?></span>
                                <span class="summary-old-price" id="productOldPrice" style="<?= $productSalePrice !== null ? '' : 'display:none;' ?>"><?= htmlspecialchars($currency) ?> <?= number_format($productRegularPrice, 0) ?></span>
                            </div>

                            <?php if (!empty($kokoTeaserData)): ?>
                                <div class="summary-installment koko-installment-teaser koko-installment-teaser-single summary-installment-clickable" id="productKokoPlan" role="button" tabindex="0" onclick="quickCheckoutWithMode('koko')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();quickCheckoutWithMode('koko');}" aria-label="Checkout with KOKO installment plan">
                                    <span class="koko-installment-text" id="productKokoPlanText">3 x <?= htmlspecialchars($currency) ?> <?= number_format((float) $kokoTeaserData['installment_amount'], 2) ?></span>
                                    <img src="<?= htmlspecialchars($kokoLogoUrl) ?>" alt="KOKO" class="koko-installment-logo">
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($mintpayTeaserData)): ?>
                                <div class="summary-installment mintpay-installment-teaser mintpay-installment-teaser-single summary-installment-clickable" id="productMintpayPlan" role="button" tabindex="0" onclick="quickCheckoutWithMode('mintpay')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();quickCheckoutWithMode('mintpay');}" aria-label="Checkout with Mintpay installment plan">
                                    <span class="mintpay-installment-text" id="productMintpayPlanText">3 x <?= htmlspecialchars($currency) ?> <?= number_format((float) $mintpayTeaserData['installment_amount'], 0) ?> or 6% Cashback with</span>
                                    <img src="<?= htmlspecialchars($mintpayLogoUrl) ?>" alt="Mintpay" class="mintpay-installment-logo">
                                </div>
                            <?php endif; ?>

                        </div>

                        <?php if ($shortDescription !== ''): ?>
                            <div class="summary-subline"><?= htmlspecialchars($shortDescription) ?></div>
                        <?php endif; ?>

                        <div class="summary-panel">
                            <?php if (!empty($variations)): ?>
                                <?php foreach ($variations as $varName => $values): ?>
                                    <div class="summary-section">
                                        <div class="summary-label"><?= htmlspecialchars(strtoupper((string) $varName)) ?></div>
                                        <div class="variant-pills">
                                            <?php foreach ($values as $val): ?>
                                                <button type="button" class="variant-pill" role="button" tabindex="0" data-variation-id="<?= (int) ($val['variation_id'] ?? 0) ?>" data-variation-name="<?= htmlspecialchars($varName, ENT_QUOTES) ?>" data-value-id="<?= (int) $val['id'] ?>" data-value-label="<?= htmlspecialchars($val['value'], ENT_QUOTES) ?>" aria-pressed="false"><?= htmlspecialchars($val['value']) ?></button>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <div class="stock-filter-actions"><button type="button" id="clearStockFilterBtn" class="stock-clear-btn" onclick="clearVariationSelection()" style="display:none;">Clear Filter</button></div>
                            <?php endif; ?>

                            <div class="summary-section">
                                <div class="summary-label">Stock Status</div>
                                <div class="summary-stock-row">
                                    <div id="productStockNotice" class="summary-stock-badge summary-stock-<?= htmlspecialchars($stockStatus) ?>" style="display:inline-flex;">
                                        <i class="fas fa-circle"></i>
                                        <span><?= htmlspecialchars($stockStatusLabel) ?></span>
                                        <?php if ($stockStatusQty !== null): ?>
                                            <span><?= (int) $stockStatusQty ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="qty-row">
                                <span style="font-weight:600;font-size:14px;color:#000;">Quantity:</span>
                                <div class="qty-box">
                                    <button type="button" onclick="updateQty(-1)">-</button>
                                    <input type="number" id="qtyInput" value="1" min="1" readonly>
                                    <button type="button" onclick="updateQty(1)">+</button>
                                </div>
                            <?php if ($hasSizeGuide): ?>
                                <div class="summary-inline-action" style="display:inline-flex;">
                                    <button class="btn-size-guide" type="button" onclick="openSizeGuide()" style="display:inline-flex;align-items:center;gap:8px;justify-content:center;height:42px;min-height:42px;padding:0 14px;border:1px solid #1f1f1f !important;background:var(--surface) !important;color:#1f1f1f !important;border-radius:0 !important;box-shadow:none !important;font-weight:800;letter-spacing:.18em;text-transform:uppercase;font-size:10px;white-space:nowrap;appearance:none;-webkit-appearance:none;">
                                        <i class="fas fa-ruler-combined" style="font-size:14px;line-height:1;"></i>
                                        <span>Size Guide</span>
                                    </button>
                                </div>
                            <?php endif; ?>
                            </div>

                            <div class="summary-actions">
                                <button class="btn-action btn-add-cart" type="button" data-purchase-action="add-cart" onclick="addToCartFromProductPage()" <?= $initialPurchaseDisabled ? 'disabled aria-disabled="true"' : '' ?>><i class="fas fa-cart-plus"></i><span>Add to Cart</span></button>
                                <button class="btn-action btn-buy-now" type="button" data-purchase-action="buy-now" onclick="openPaymentMethodSheet()" <?= $initialPurchaseDisabled ? 'disabled aria-disabled="true"' : '' ?>><i class="fas fa-bag-shopping"></i><span>BUY / ORDER</span></button>
                            </div>

                            <?php if (!empty($paymentModeLogos)): ?>
                                <div class="summary-section allowed-payment-modes-section">
                                    <div class="summary-label">Allowed Payment Modes</div>
                                    <div class="summary-payment-logos">
                                        <?php foreach ($paymentModeLogos as $modeLogo): ?>
                                            <button type="button" class="summary-payment-logo summary-payment-logo-btn" title="<?= htmlspecialchars($modeLogo['label']) ?>" onclick="quickCheckoutWithMode('<?= htmlspecialchars($modeLogo['mode'], ENT_QUOTES) ?>')" aria-label="Checkout with <?= htmlspecialchars($modeLogo['label']) ?>">
                                                <img src="<?= htmlspecialchars($modeLogo['src']) ?>" alt="<?= htmlspecialchars($modeLogo['alt']) ?>">
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="summary-operational-icons-desktop">
                                        <?php if ($inquiryWhatsappUrl !== ''): ?>
                                            <a class="summary-operational-icon summary-operational-icon-link" href="<?= htmlspecialchars($inquiryWhatsappUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp inquiry">
                                                <img src="<?= htmlspecialchars($operationalWhatsappIcon) ?>" alt="WhatsApp inquiry icon">
                                            </a>
                                        <?php else: ?>
                                            <span class="summary-operational-icon"><img src="<?= htmlspecialchars($operationalWhatsappIcon) ?>" alt="WhatsApp inquiry icon"></span>
                                        <?php endif; ?>
                                        <button
                                            type="button"
                                            class="summary-operational-icon summary-operational-icon-btn"
                                            onclick="toggleLikeIcon(this)"
                                            data-like-icon-button
                                            data-default-icon="<?= htmlspecialchars($operationalHeartIcon) ?>"
                                            data-active-icon="<?= htmlspecialchars($operationalHeartIconActive) ?>"
                                            aria-label="Like product">
                                            <img src="<?= htmlspecialchars($operationalHeartIcon) ?>" alt="Wishlist icon">
                                        </button>
                                        <button type="button" class="summary-operational-icon summary-operational-icon-btn" onclick="openSharePopup(event)" aria-label="Share product">
                                            <img src="<?= htmlspecialchars($operationalShareIcon) ?>" alt="Share icon">
                                        </button>
                                    </div>
                                </div>
                            <?php endif; ?>

                        </div>
                    </aside>
                </div>

                <?php if ($formattedLongDescription !== ''): ?>
                    <section class="product-details-panel" aria-label="Product Details">
                        <h3>Product Details</h3>
                        <div class="text"><?= $formattedLongDescription ?></div>
                    </section>
                <?php endif; ?>
            </div>
        </section>

        <?php if (!empty($relatedProducts)): ?>
            <section class="section related-section">
                <div class="container">
                    <div class="related-heading">
                        <h2>You May Also Like</h2>
                        <a class="section-link" href="<?= htmlspecialchars($baseUrl . 'shop') ?>">Shop More</a>
                    </div>
                    <div class="related-grid">
                        <?php foreach ($relatedProducts as $prod): ?>
                            <?php
                            $prodImage = ImageHelper::uploadUrl(
                                $prod['main_image'] ?? '',
                                'https://via.placeholder.com/720x960?text=' . urlencode($prod['title'] ?? 'Product')
                            );
                            $relatedRegular = (float) ($prod['price'] ?? 0);
                            $relatedSale = (!empty($prod['sale_price']) && (float) $prod['sale_price'] < $relatedRegular) ? (float) $prod['sale_price'] : null;
                            ?>
                            <article class="related-card">
                                <a class="related-media" href="<?= htmlspecialchars($baseUrl . 'shop/product/' . $prod['id']) ?>">
                                    <?= ImageHelper::renderResponsivePicture(
                                        $prod['main_image'] ?? '',
                                        $prodImage,
                                        [
                                            'alt' => $prod['title'] ?? 'Product',
                                            'loading' => 'lazy',
                                            'decoding' => 'async',
                                            'fetchpriority' => 'low'
                                        ],
                                        'product_card'
                                    ) ?>
                                </a>
                                <h3 class="related-title"><?= htmlspecialchars($prod['title'] ?? 'Product') ?></h3>
                                <div class="related-price">
                                    <?php if ($relatedSale !== null): ?>
                                        <?= htmlspecialchars($currency) ?> <?= number_format($relatedSale, 0) ?> <span class="related-old-price"><?= htmlspecialchars($currency) ?> <?= number_format($relatedRegular, 0) ?></span>
                                    <?php else: ?>
                                        <?= htmlspecialchars($currency) ?> <?= number_format($relatedRegular, 0) ?>
                                    <?php endif; ?>
                                </div>
                                <?php if ($kokoEnabled): ?>
                                    <?php
                                    $relatedKokoBase = KokoPricingHelper::getEffectiveProductPrice($prod);
                                    $relatedKokoTeaser = $relatedKokoBase > 0 ? KokoPricingHelper::getInstallmentData($relatedKokoBase, $settings ?? []) : null;
                                    ?>
                                    <?php if (!empty($relatedKokoTeaser)): ?>
                                        <a class="koko-installment-teaser" href="<?= htmlspecialchars($baseUrl . 'shop/product/' . $prod['id'] . '?checkout=koko') ?>" aria-label="Buy with KOKO installment plan">
                                            <span class="koko-installment-text">3 x <?= htmlspecialchars($currency) ?> <?= number_format((float) $relatedKokoTeaser['installment_amount'], 0) ?></span>
                                            <img src="<?= htmlspecialchars($baseUrl . 'assets/icons/payment-gateways/koko-home.png?v=' . (@filemtime(ROOT_PATH . 'assets/icons/payment-gateways/koko-home.png') ?: time())) ?>" alt="KOKO" class="koko-installment-logo">
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if ($mintpayEnabled): ?>
                                    <?php
                                    $relatedMintpayBase = MintpayPricingHelper::getEffectiveProductPrice($prod);
                                    $relatedMintpayTeaser = $relatedMintpayBase > 0 ? MintpayPricingHelper::getInstallmentData($relatedMintpayBase, $settings ?? []) : null;
                                    ?>
                                    <?php if (!empty($relatedMintpayTeaser)): ?>
                                        <a class="mintpay-installment-teaser" href="<?= htmlspecialchars($baseUrl . 'shop/product/' . $prod['id'] . '?checkout=mintpay') ?>" aria-label="Buy with Mintpay installment plan">
                                            <span class="mintpay-installment-text">3 x <?= htmlspecialchars($currency) ?> <?= number_format((float) $relatedMintpayTeaser['installment_amount'], 0) ?> or 6% Cashback with</span>
                                            <img src="<?= htmlspecialchars($mintpayLogoUrl) ?>" alt="Mintpay" class="mintpay-installment-logo">
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>
        <?php endif; ?>

    </main>
<?php customer_layout_end(); ?>

<?php if ($hasSizeGuide): ?>
<div id="sgModal" class="modal-overlay size-guide-lightbox" onclick="closeSizeGuide()" style="display:none;position:fixed;inset:0;align-items:center;justify-content:center;z-index:3050;background:rgba(0,0,0,.72);">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="size-guide-close" onclick="closeSizeGuide()"><i class="fas fa-times" aria-hidden="true"></i></div>
        <?= ImageHelper::renderResponsivePicture($product['size_guide_image'] ?? '', $sizeGuideImage, ['alt' => 'Size guide','loading' => 'lazy','decoding' => 'async','fetchpriority' => 'low','style' => 'width:100%;display:block;border-radius:0 !important;object-fit:contain !important;'], 'product_gallery') ?>
    </div>
</div>
<?php endif; ?>

<div id="imgModal" class="modal-overlay" onclick="closeImageModal()" style="display:none;position:fixed;inset:0;align-items:center;justify-content:center;z-index:3000;background:rgba(0,0,0,.72);">
    <div onclick="event.stopPropagation()" style="position:relative;display:inline-block;width:min(92vw,720px);">
        <div onclick="closeImageModal()" style="position:absolute;top:-15px;right:-15px;cursor:pointer;z-index:3001;background:white;border-radius:50%;width:35px;height:35px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 10px rgba(0,0,0,0.2);border:1px solid #eee;"><i class="fas fa-times" style="color:#111;font-size:16px;"></i></div>
        <button type="button" onclick="moveImageModal(-1)" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);z-index:3001;width:38px;height:38px;border:none;border-radius:50%;background:rgba(255,255,255,0.92);box-shadow:0 2px 10px rgba(0,0,0,0.18);cursor:pointer;display:flex;align-items:center;justify-content:center;"><i class="fas fa-chevron-left" style="color:#111;font-size:14px;"></i></button>
        <div id="imgModalSlider" class="lightbox-slider"></div>
        <button type="button" onclick="moveImageModal(1)" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);z-index:3001;width:38px;height:38px;border:none;border-radius:50%;background:rgba(255,255,255,0.92);box-shadow:0 2px 10px rgba(0,0,0,0.18);cursor:pointer;display:flex;align-items:center;justify-content:center;"><i class="fas fa-chevron-right" style="color:#111;font-size:14px;"></i></button>
    </div>
</div>

<div id="paymentMethodSheet" class="payment-sheet-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:3100;align-items:center;justify-content:center;padding:16px;" onclick="closePaymentMethodSheet()">
    <div class="payment-sheet" onclick="event.stopPropagation()" style="width:min(100%,720px);max-height:calc(100vh - 32px);max-height:calc(100dvh - 32px);overflow-y:auto;-webkit-overflow-scrolling:touch;overscroll-behavior:contain;background:var(--surface);border-radius:18px;padding:18px;box-shadow:0 20px 40px rgba(0,0,0,.18);">
        <div style="width:54px;height:5px;border-radius:999px;background:#e7e3e1;margin:0 auto 16px;"></div>
        <div style="display:flex;justify-content:space-between;gap:16px;align-items:flex-start;margin-bottom:16px;">
            <div>
                <div style="font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:#a0a0a0;margin-bottom:6px;">Choose Payment Method</div>
                <h3 style="margin:0;font-size:22px;font-family:sans-serif;">Select how you want to order</h3>
            </div>
            <button type="button" onclick="closePaymentMethodSheet()" style="border:0;background:transparent;font-size:20px;cursor:pointer;"><i class="fas fa-times"></i></button>
        </div>
        <div style="display:grid;gap:12px;">
            <?php if ($payhereEnabled): ?><button type="button" class="payment-method-card<?= $payhereReady ? '' : ' is-unavailable' ?>" data-pay-group="payNow" onclick="choosePaymentMethod('payhere')" style="display:flex;gap:14px;align-items:center;padding:16px;border:1px solid #d4af37;border-radius:18px;background:linear-gradient(135deg,#b68a2d 0%,#d4af37 52%,#a8791d 100%);color:#111111;cursor:pointer;text-align:left;"><span class="payment-method-card-logo"><img src="<?= htmlspecialchars($baseUrl . 'assets/icons/payment-gateways/payhere2.png') ?>" alt="PayHere"></span><span style="flex:1;"><strong style="display:block;font-size:16px;margin-bottom:4px;color:inherit;">Card Payments</strong><small style="color:rgba(17,17,17,.78);line-height:1.5;"><?= $payhereReady ? 'Pay online securely before your order is confirmed.' : 'PayHere setup is incomplete. Please contact the shop.' ?></small></span><i class="fas fa-chevron-right" style="color:currentColor;"></i></button><?php endif; ?>
            <?php if ($whatsappEnabled): ?><button type="button" class="payment-method-card" data-pay-group="payLater" onclick="choosePaymentMethod('whatsapp')" style="display:flex;gap:14px;align-items:center;padding:16px;border:1px solid #289b26;border-radius:18px;background:#289b26;color:#ffffff;cursor:pointer;text-align:left;"><span style="width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.24);color:inherit;font-size:18px;"><i class="fab fa-whatsapp"></i></span><span style="flex:1;"><strong style="display:block;font-size:16px;margin-bottom:4px;color:inherit;">WhatsApp Order</strong><small style="color:rgba(255,255,255,.9);line-height:1.5;">Send your order details directly to the shop on WhatsApp.</small></span><i class="fas fa-chevron-right" style="color:currentColor;"></i></button><?php endif; ?>
            <?php if ($codEnabled): ?><button type="button" class="payment-method-card" data-pay-group="payLater" onclick="choosePaymentMethod('cod')" style="display:flex;gap:14px;align-items:center;padding:16px;border:1px solid #d8d8d8;border-radius:18px;background:linear-gradient(135deg,#f3f3f3 0%,#ebebeb 50%,#dfdfdf 100%);color:#2d2d2d;cursor:pointer;text-align:left;"><span style="width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.7);color:inherit;font-size:18px;"><i class="fas fa-hand-holding-dollar"></i></span><span style="flex:1;"><strong style="display:block;font-size:16px;margin-bottom:4px;color:inherit;">Cash on Delivery</strong><small style="color:rgba(45,45,45,.78);line-height:1.5;">Place the order now and pay when it is delivered.</small></span><i class="fas fa-chevron-right" style="color:currentColor;"></i></button><?php endif; ?>
            <?php if ($kokoEnabled): ?><button type="button" class="payment-method-card<?= $kokoReady ? '' : ' is-unavailable' ?>" data-pay-group="payNow payLater" onclick="choosePaymentMethod('koko')" style="display:flex;gap:14px;align-items:center;padding:16px;border:1px solid #e8b9d5;border-radius:18px;background:linear-gradient(135deg,#f4d0e5 0%,#f8e0ee 52%,#e9b7d4 100%);color:#111111;cursor:pointer;text-align:left;"><span class="payment-method-card-logo"><img src="<?= htmlspecialchars($baseUrl . 'assets/icons/payment-gateways/koko.png') ?>" alt="KOKO"></span><span style="flex:1;"><strong style="display:block;font-size:16px;margin-bottom:4px;color:inherit;">KOKO Payments</strong><small style="color:rgba(17,17,17,.78);line-height:1.5;"><?= $kokoReady ? 'Split your payment into 3 interest-free installments.' : 'KOKO setup is incomplete. Please contact the shop.' ?></small></span><i class="fas fa-chevron-right" style="color:currentColor;"></i></button><?php endif; ?>
            <?php if ($mintpayEnabled): ?><button type="button" class="payment-method-card<?= $mintpayReady ? '' : ' is-unavailable' ?>" data-pay-group="payNow payLater" onclick="choosePaymentMethod('mintpay')" style="display:flex;gap:14px;align-items:center;padding:16px;border:1px solid #c8d9ff;border-radius:18px;background:linear-gradient(135deg,#dbe8ff 0%,#eef4ff 52%,#c5d8ff 100%);color:#102a56;cursor:pointer;text-align:left;"><span class="payment-method-card-logo"><img src="<?= htmlspecialchars($mintpayLogoUrl) ?>" alt="Mintpay"></span><span style="flex:1;"><strong style="display:block;font-size:16px;margin-bottom:4px;color:inherit;">Mintpay</strong><small style="color:rgba(16,42,86,.78);line-height:1.5;"><?= $mintpayReady ? 'Pay in 3 interest-free instalments with Mintpay.' : 'Mintpay setup is incomplete. Please contact the shop.' ?></small></span><i class="fas fa-chevron-right" style="color:currentColor;"></i></button><?php endif; ?>
            <?php if ($bankTransferEnabled): ?><button type="button" class="payment-method-card" data-pay-group="payNow" onclick="choosePaymentMethod('bank_transfer')" style="display:flex;gap:14px;align-items:center;padding:16px;border:1px solid #4a4a4a;border-radius:18px;background:linear-gradient(135deg,#4f4f4f 0%,#3f3f3f 50%,#2f2f2f 100%);color:#ffffff;cursor:pointer;text-align:left;"><span style="width:44px;height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.16);color:inherit;font-size:18px;"><i class="fas fa-building-columns"></i></span><span style="flex:1;"><strong style="display:block;font-size:16px;margin-bottom:4px;color:inherit;">Bank Transfer</strong><small style="color:rgba(255,255,255,.88);line-height:1.5;">Place the order now and send the payment using the bank details provided.</small></span><i class="fas fa-chevron-right" style="color:currentColor;"></i></button><?php endif; ?>
        </div>
    </div>
</div>

<div id="cartConfirmOverlay" class="cart-confirm-overlay" onclick="closeCartConfirm()">
    <div class="cart-confirm" onclick="event.stopPropagation()">
        <div class="cart-confirm-head">
            <h3 id="cartConfirmTitle">Added to basket</h3>
            <p id="cartConfirmText">Product Successfully added to the cart</p>
        </div>
        <div class="cart-confirm-actions">
            <button type="button" onclick="closeCartConfirm()">OK</button>
            <button type="button" class="btn-view-cart" onclick="viewCartFromConfirm()">View Cart</button>
        </div>
    </div>
</div>

<div id="orderModal" class="modal-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.58);z-index:3200;align-items:center;justify-content:center;padding:18px;">
    <div class="modal">
        <div class="modal-head">
            <div>
                <h3 id="orderModalTitle">Complete Your Order</h3>
                <p>Fill the customer information and place the product order.</p>
                <button type="button" class="inline-checkout-change" onclick="changePaymentMethod()">Change payment method</button>
            </div>
            <button type="button" class="modal-close" onclick="closeOrderModal()" aria-label="Close"><i class="fas fa-times"></i></button>
        </div>
        <form onsubmit="event.preventDefault(); submitOrder();" class="modal-form">
            <div class="input-row">
                <div class="field"><label for="ordName">Full Name</label><input type="text" id="ordName" placeholder="Full Name *" required></div>
                <div class="field"><label for="ordEmail">Email Address</label><input type="email" id="ordEmail" placeholder="Email Address *" required></div>
            </div>
            <div class="field"><label for="ordAddress">Address</label><textarea id="ordAddress" placeholder="Address *" required></textarea></div>
            <div class="input-row">
                <div class="field"><label for="ordCity">City</label><input type="text" id="ordCity" placeholder="City *" required></div>
                <div class="field"><label for="ordDistrict">District</label>
                    <select id="ordDistrict" required>
                        <option value="">Select district *</option>
                        <?php foreach (($deliveryDistricts ?? []) as $districtName): ?>
                            <option value="<?= htmlspecialchars($districtName) ?>"><?= htmlspecialchars($districtName) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="input-row">
                <div class="field"><label for="ordPhone1">Phone Number 01</label><input type="tel" id="ordPhone1" placeholder="Phone Number 01 *" required></div>
                <div class="field"><label for="ordPhone2">Phone Number 02</label><input type="tel" id="ordPhone2" placeholder="Phone Number 02"></div>
            </div>
            <div class="field"><label for="ordNote">Special Note</label><textarea id="ordNote" placeholder="Special Note"></textarea></div>
            <?php if ($bankTransferEnabled): ?>
                <div id="bankTransferDetailsImageWrap" style="display:none;margin-top:6px;">
                    <img src="<?= htmlspecialchars($baseUrl . 'assets/bank-details-new.png') ?>" alt="Bank transfer details" style="display:block;width:100%;height:auto;border:1px solid rgba(28,27,27,.12);">
                </div>
            <?php endif; ?>
            <div class="totals-box">
                <div class="totals-row"><span>Subtotal</span><strong id="modalSubTotalDisplay"></strong></div>
                <div class="totals-row"><span>Shipping Fee</span><strong id="modalShippingDisplay">Select district</strong></div>
                <div id="modalHandlingFeeRow" class="totals-row" style="display:none;"><span>Handling Fee</span><strong id="modalHandlingFeeDisplay"></strong></div>
                <div class="totals-row"><span>Order Total</span><strong id="modalGrandTotalDisplay"></strong></div>
            </div>
            <div class="modal-actions">
                <button type="button" onclick="closeOrderModal()">Cancel</button>
                <button type="submit" id="orderSubmitButton" class="primary">Send via WhatsApp</button>
            </div>
        </form>
    </div>
</div>

<div id="shareModal" class="share-modal-overlay" onclick="closeSharePopup(event)">
    <div class="share-modal" onclick="event.stopPropagation()">
        <div class="share-modal-head">
            <h3>Share Product</h3>
            <button type="button" class="share-modal-close" onclick="closeSharePopup()" aria-label="Close share popup">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>
        <div class="share-modal-grid">
            <button type="button" class="share-modal-btn" onclick="shareTo('facebook')" aria-label="Share to Facebook"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i></button>
            <button type="button" class="share-modal-btn" onclick="shareTo('instagram')" aria-label="Share to Instagram"><i class="fa-brands fa-instagram" aria-hidden="true"></i></button>
            <button type="button" class="share-modal-btn" onclick="shareTo('x')" aria-label="Share to X"><i class="fa-brands fa-twitter" aria-hidden="true"></i></button>
            <button type="button" class="share-modal-btn" onclick="shareTo('linkedin')" aria-label="Share to LinkedIn"><i class="fa-brands fa-linkedin-in" aria-hidden="true"></i></button>
            <button type="button" class="share-modal-btn" onclick="copyProductLink()" aria-label="Copy product link"><i class="fa-solid fa-link" aria-hidden="true"></i></button>
        </div>
        <div id="shareCopyStatus" class="share-modal-copy-status"></div>
    </div>
</div>

<script>
    const productId = <?= (int) ($product['id'] ?? 0) ?>;
    const productTitle = <?= json_encode((string) ($product['title'] ?? 'Product')) ?>;
    const productCategoryName = <?= json_encode((string) $categoryName) ?>;
    const currencyCode = <?= json_encode((string) $currency) ?>;
    const baseProductPrice = <?= json_encode((float) $productUnitPrice) ?>;
    const baseProductRegularPrice = <?= json_encode((float) $productRegularPrice) ?>;
    const baseProductSalePrice = <?= json_encode($productSalePrice !== null ? (float) $productSalePrice : null) ?>;
    const baseProductWeightGrams = <?= json_encode(max(0, (int) ($product['weight_grams'] ?? 0))) ?>;
    const kokoHandlingFeePercentage = <?= json_encode((float) ($settings['koko_handling_fee_percentage'] ?? 0)) ?>;
    const mintpayHandlingFeePercentage = <?= json_encode((float) ($settings['mintpay_handling_fee_percentage'] ?? 0)) ?>;
    const deliveryApplyAllDistricts = <?= json_encode($deliveryApplyAllDistricts) ?>;
    const deliveryAllFirstKg = <?= json_encode($deliveryAllFirstKg) ?>;
    const deliveryAllAdditionalKg = <?= json_encode($deliveryAllAdditionalKg) ?>;
    const deliveryRatesMap = <?= json_encode($deliveryRatesMap ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    const variantStockRows = <?= json_encode($variant_stock_rows ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
    const defaultProductImageUrl = <?= json_encode($mainImageUrl) ?>;
    const productSku = <?= json_encode(trim((string) ($product['sku'] ?? ''))) ?>;
    const shopWhatsappTarget = <?= json_encode($shopWhatsappTarget) ?>;
    const payhereReady = <?= json_encode($payhereReady) ?>;
    const kokoReady = <?= json_encode($kokoReady) ?>;
    const mintpayReady = <?= json_encode($mintpayReady) ?>;
    const recaptchaCheckoutEnabled = <?= json_encode($recaptchaCheckoutEnabled) ?>;
    const recaptchaSiteKey = <?= json_encode($recaptchaSiteKey) ?>;
    const isFreeShipping = <?= json_encode(!empty($product['free_shipping'])) ?>;
    const initialStockStatus = <?= json_encode($stockStatus) ?>;
    const initialStockQty = <?= json_encode($stockStatusQty === null ? null : (int) $stockStatusQty) ?>;
    const customerProfileStorageKey = 'style1_customer_order_profile_v1';

    let selectedVariations = {};
    let orderMode = 'cod';
    let modalImageIndex = 0;
    let toastTimer = null;
    let beginCheckoutTracked = false;

    function buildAnalyticsItem(quantity) {
        const qty = Math.max(1, parseInt(quantity, 10) || 1);
        const unitPrice = Number(getCurrentUnitPrice() || 0);
        const variantText = getVariantText();
        const item = {
            item_id: String(getCurrentSku() || productId || ''),
            item_name: String(productTitle || 'Product'),
            item_category: String(productCategoryName || ''),
            price: unitPrice,
            quantity: qty
        };
        if (variantText) {
            item.item_variant = variantText;
        }
        return item;
    }

    function buildMetaContentPayload(quantity) {
        const qty = Math.max(1, parseInt(quantity, 10) || 1);
        const unitPrice = Number(getCurrentUnitPrice() || 0);
        return {
            content_ids: [String(productId || '')],
            content_name: String(productTitle || 'Product'),
            content_type: 'product',
            contents: [{
                id: String(productId || ''),
                quantity: qty,
                item_price: unitPrice
            }],
            value: unitPrice * qty,
            currency: currencyCode
        };
    }

    function formatMoney(value) {
        const amount = Math.max(0, Number(value || 0));
        return currencyCode + ' ' + new Intl.NumberFormat('en-LK', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(Math.round(amount));
    }

    function formatKokoInstallment(value) {
        const amount = Math.max(0, Number(value || 0));
        return currencyCode + ' ' + amount.toFixed(2);
    }

    function formatMintpayInstallment(value) {
        const amount = Math.max(0, Number(value || 0));
        return currencyCode + ' ' + Math.round(amount).toLocaleString('en-LK');
    }

    function showProductToast(message, type) {
        let toast = document.getElementById('productToast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'productToast';
            toast.className = 'product-toast';
            toast.innerHTML = '<div class="toast-text"></div>';
            document.body.appendChild(toast);
        }
        toast.classList.remove('success', 'error', 'show');
        if (type === 'success') toast.classList.add('success');
        if (type === 'error') toast.classList.add('error');
        toast.querySelector('.toast-text').textContent = String(message || '');
        window.clearTimeout(toastTimer);
        toast.classList.add('show');
        toastTimer = window.setTimeout(function () { toast.classList.remove('show'); }, 2500);
    }

    function showCartConfirm(message) {
        const overlay = document.getElementById('cartConfirmOverlay');
        const text = document.getElementById('cartConfirmText');
        if (!overlay) return;
        if (text) text.textContent = message || 'Product Successfully added to the cart';
        overlay.style.display = 'flex';
    }

    function closeCartConfirm() {
        const overlay = document.getElementById('cartConfirmOverlay');
        if (overlay) overlay.style.display = 'none';
    }

    function viewCartFromConfirm() {
        closeCartConfirm();
        window.location.href = <?= json_encode($baseUrl . 'cart') ?>;
    }

    function getStoredCustomerProfile() {
        try {
            const raw = window.localStorage.getItem(customerProfileStorageKey);
            if (!raw) return {};
            const parsed = JSON.parse(raw);
            return parsed && typeof parsed === 'object' ? parsed : {};
        } catch (error) {
            return {};
        }
    }

    function saveCustomerProfile(payload) {
        try {
            const normalized = {
                customer_name: String(payload.customer_name || '').trim(),
                email: String(payload.email || '').trim(),
                phone: String(payload.phone || '').trim(),
                phone_alt: String(payload.phone_alt || '').trim(),
                address: String(payload.address || '').trim(),
                city: String(payload.city || '').trim(),
                district: String(payload.district || '').trim(),
                note: String(payload.note || '').trim()
            };
            window.localStorage.setItem(customerProfileStorageKey, JSON.stringify(normalized));
        } catch (error) {}
    }

    function getRecaptchaToken() {
        return new Promise(function (resolve, reject) {
            if (!recaptchaCheckoutEnabled) {
                resolve('');
                return;
            }
            if (!recaptchaSiteKey) {
                reject(new Error('Checkout protection is not configured. Please contact the shop owner.'));
                return;
            }
            if (!window.grecaptcha || typeof window.grecaptcha.ready !== 'function' || typeof window.grecaptcha.execute !== 'function') {
                reject(new Error('Checkout protection is not ready yet. Please try again.'));
                return;
            }
            window.grecaptcha.ready(function () {
                window.grecaptcha.execute(recaptchaSiteKey, { action: 'checkout_order' }).then(function (token) {
                    resolve(token || '');
                }).catch(function () {
                    reject(new Error('Unable to verify checkout right now. Please try again.'));
                });
            });
        });
    }

    function hydrateCustomerProfile() {
        const data = getStoredCustomerProfile();
        const ordName = document.getElementById('ordName');
        const ordEmail = document.getElementById('ordEmail');
        const ordAddress = document.getElementById('ordAddress');
        const ordCity = document.getElementById('ordCity');
        const ordDistrict = document.getElementById('ordDistrict');
        const ordPhone1 = document.getElementById('ordPhone1');
        const ordPhone2 = document.getElementById('ordPhone2');
        const ordNote = document.getElementById('ordNote');
        if (ordName && !ordName.value && data.customer_name) ordName.value = data.customer_name;
        if (ordEmail && !ordEmail.value && data.email) ordEmail.value = data.email;
        if (ordAddress && !ordAddress.value && data.address) ordAddress.value = data.address;
        if (ordCity && !ordCity.value && data.city) ordCity.value = data.city;
        if (ordDistrict && data.district && !ordDistrict.value) ordDistrict.value = data.district;
        if (ordPhone1 && !ordPhone1.value && data.phone) ordPhone1.value = data.phone;
        if (ordPhone2 && !ordPhone2.value && data.phone_alt) ordPhone2.value = data.phone_alt;
        if (ordNote && !ordNote.value && data.note) ordNote.value = data.note;
    }

    function captureCustomerProfile() {
        saveCustomerProfile({
            customer_name: document.getElementById('ordName') ? document.getElementById('ordName').value : '',
            email: document.getElementById('ordEmail') ? document.getElementById('ordEmail').value : '',
            phone: document.getElementById('ordPhone1') ? document.getElementById('ordPhone1').value : '',
            phone_alt: document.getElementById('ordPhone2') ? document.getElementById('ordPhone2').value : '',
            address: document.getElementById('ordAddress') ? document.getElementById('ordAddress').value : '',
            city: document.getElementById('ordCity') ? document.getElementById('ordCity').value : '',
            district: document.getElementById('ordDistrict') ? document.getElementById('ordDistrict').value : '',
            note: document.getElementById('ordNote') ? document.getElementById('ordNote').value : ''
        });
    }

    function getGalleryImages() {
        return Array.from(document.querySelectorAll('.gallery-main .gallery-img')).map(function (img) { return img.getAttribute('src'); }).filter(Boolean);
    }

    function syncGalleryUI(index) {
        document.querySelectorAll('.gallery-dots .dot').forEach(function (dot, dotIndex) {
            dot.classList.toggle('active', dotIndex === index);
        });
        document.querySelectorAll('[data-gallery-thumb]').forEach(function (thumb, thumbIndex) {
            thumb.classList.toggle('active', thumbIndex === index);
        });
    }

    function scrollToGallery(index, behavior) {
        const slider = document.querySelector('[data-gallery-slider]');
        if (!slider) return;
        const images = getGalleryImages();
        const targetIndex = Math.max(0, Math.min(Number(index || 0), Math.max(images.length - 1, 0)));
        slider.scrollTo({ left: slider.clientWidth * targetIndex, behavior: behavior || 'smooth' });
        syncGalleryUI(targetIndex);
    }

    function getCurrentGalleryIndex() {
        const activeThumb = document.querySelector('[data-gallery-thumb].active');
        if (activeThumb) {
            return Math.max(0, Number(activeThumb.getAttribute('data-gallery-thumb') || 0));
        }
        return 0;
    }

    function renderImageModalSlides() {
        const slider = document.getElementById('imgModalSlider');
        if (!slider) return;
        const images = getGalleryImages();
        slider.innerHTML = images.map(function (src, index) {
            return '<div class="lightbox-slide"><img src="' + src + '" alt="Product image ' + (index + 1) + '"></div>';
        }).join('');
    }

    function syncModalImagePosition(index, behavior) {
        const slider = document.getElementById('imgModalSlider');
        const images = getGalleryImages();
        if (!slider || !images.length) return;
        modalImageIndex = Math.max(0, Math.min(index, images.length - 1));
        slider.scrollTo({ left: slider.clientWidth * modalImageIndex, behavior: behavior || 'smooth' });
    }

    function openImageModal(index) {
        renderImageModalSlides();
        const images = getGalleryImages();
        if (!images.length) return;
        document.getElementById('imgModal').style.display = 'flex';
        syncModalImagePosition(Number(index || 0), 'auto');
    }

    function closeImageModal() {
        document.getElementById('imgModal').style.display = 'none';
    }

    function moveImageModal(direction) {
        syncModalImagePosition(modalImageIndex + direction, 'smooth');
    }

    function handleImageModalKeydown(event) {
        const modal = document.getElementById('imgModal');
        if (!modal || modal.style.display === 'none') return;
        if (event.key === 'Escape') {
            closeImageModal();
            return;
        }
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            moveImageModal(-1);
        }
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            moveImageModal(1);
        }
    }
    function handleShareModalKeydown(event) {
        if (event.key !== 'Escape') return;
        const modal = document.getElementById('shareModal');
        if (!modal || modal.style.display === 'none') return;
        closeSharePopup();
    }

    function openSizeGuide() {
        const modal = document.getElementById('sgModal');
        if (modal) modal.style.display = 'flex';
    }

    function closeSizeGuide() {
        const modal = document.getElementById('sgModal');
        if (modal) modal.style.display = 'none';
    }

    function updateQty(change) {
        const qtyInput = document.getElementById('qtyInput');
        if (!qtyInput) return;
        qtyInput.value = Math.max(1, (parseInt(qtyInput.value, 10) || 1) + change);
        updateOrderTotals();
    }

    function getSelectedVariantKey() {
        return Object.values(selectedVariations).map(function (item) { return item.variation_id + ':' + item.variation_value_id; }).sort().join('|');
    }

    function getVariantText() {
        return Object.values(selectedVariations).sort(function (a, b) { return String(a.variation_name).localeCompare(String(b.variation_name)); }).map(function (item) { return item.variation_name + ': ' + item.variation_value; }).join(', ');
    }

    function getRequiredVariationCount() {
        return document.querySelectorAll('.variant-pills').length;
    }

    function hasCompletedVariationSelection() {
        const requiredCount = getRequiredVariationCount();
        return requiredCount === 0 || Object.keys(selectedVariations).length >= requiredCount;
    }

    function getActiveVariantRow() {
        const variantKey = getSelectedVariantKey();
        return variantStockRows.find(function (row) { return row.combination_key === variantKey && Number(row.is_active); }) || null;
    }

    function getCurrentUnitPrice() {
        const activeVariant = getActiveVariantRow();
        if (activeVariant) {
            const variantRegular = Number(activeVariant.variant_price || 0);
            const variantSaleRaw = activeVariant.variant_sale_price;
            const variantSale = variantSaleRaw !== null && variantSaleRaw !== undefined && variantSaleRaw !== '' ? Number(variantSaleRaw || 0) : null;
            if (variantSale !== null && variantSale > 0 && variantSale < variantRegular) return variantSale;
            if (variantRegular > 0) return variantRegular;
        }
        return Number(baseProductPrice || 0);
    }

    function getCurrentRegularPrice() {
        const activeVariant = getActiveVariantRow();
        if (activeVariant && activeVariant.variant_price !== null && activeVariant.variant_price !== undefined && activeVariant.variant_price !== '') return Number(activeVariant.variant_price || 0);
        return Number(baseProductRegularPrice || 0);
    }

    function getCurrentSalePrice() {
        const activeVariant = getActiveVariantRow();
        if (activeVariant) {
            const variantRegular = Number(activeVariant.variant_price || 0);
            const variantSaleRaw = activeVariant.variant_sale_price;
            const variantSale = variantSaleRaw !== null && variantSaleRaw !== undefined && variantSaleRaw !== '' ? Number(variantSaleRaw || 0) : null;
            if (variantSale !== null && variantSale > 0 && variantSale < variantRegular) return variantSale;
            return null;
        }
        return baseProductSalePrice !== null ? Number(baseProductSalePrice || 0) : null;
    }

    function getCurrentWeight() {
        const activeVariant = getActiveVariantRow();
        if (activeVariant && activeVariant.variant_weight_grams !== undefined && activeVariant.variant_weight_grams !== null) return Number(activeVariant.variant_weight_grams || 0);
        return Number(baseProductWeightGrams || 0);
    }

    function getCurrentImage() {
        const activeVariant = getActiveVariantRow();
        if (activeVariant && activeVariant.image_url) return activeVariant.image_url;
        return defaultProductImageUrl;
    }

    function getCurrentSku() {
        const activeVariant = getActiveVariantRow();
        if (activeVariant) {
            const variantSku = String(activeVariant.variant_sku || activeVariant.sku || '').trim();
            if (variantSku) return variantSku;
        }
        const baseSku = String(productSku || '').trim();
        return baseSku || 'N/A';
    }

    function isVariantOutOfStock(variantRow) {
        if (!variantRow) return false;
        const stockMode = String(variantRow.stock_mode || '').trim().toLowerCase();
        if (stockMode === 'track_stock') {
            return Number(variantRow.stock_qty || 0) <= 0;
        }
        if (stockMode === 'manual_out_of_stock') {
            return String(variantRow.manual_stock_status || '').trim().toLowerCase() !== 'in_stock';
        }
        return false;
    }

    function isPurchaseBlocked() {
        const requiredCount = getRequiredVariationCount();
        const selectionComplete = hasCompletedVariationSelection();
        const activeVariant = selectionComplete ? getActiveVariantRow() : null;
        if (requiredCount > 0 && !selectionComplete) {
            return true;
        }
        if (requiredCount > 0 && selectionComplete && !activeVariant) {
            return true;
        }
        if (activeVariant) return isVariantOutOfStock(activeVariant);
        if (requiredCount === 0) {
            const stockStatus = String(initialStockStatus || '').trim().toLowerCase();
            return stockStatus === 'out_of_stock' || (stockStatus === 'track_stock' && Number(initialStockQty || 0) <= 0);
        }
        return String(initialStockStatus || '').trim().toLowerCase() === 'out_of_stock';
    }

    function updatePurchaseButtonsState() {
        const disable = isPurchaseBlocked();
        document.querySelectorAll('[data-purchase-action]').forEach(function (button) {
            button.disabled = disable;
            button.setAttribute('aria-disabled', disable ? 'true' : 'false');
        });
    }

    function updateDisplayedVariantImage() {
        const imageUrl = getCurrentImage();
        const mainImg = document.querySelector('.gallery-slider .gallery-img.current');
        if (!mainImg || !imageUrl) return;
        const picture = mainImg.closest('picture');
        if (picture) {
            picture.querySelectorAll('source').forEach(function (source) { source.setAttribute('srcset', imageUrl); });
        }
        mainImg.setAttribute('src', imageUrl);
    }

    function updateDisplayedKokoPlan(basePrice) {
        const kokoPlan = document.getElementById('productKokoPlan');
        const kokoPlanText = document.getElementById('productKokoPlanText');
        if (!kokoPlan || !kokoPlanText) return;
        const normalizedBasePrice = Number(basePrice || 0);
        if (normalizedBasePrice <= 0) { kokoPlan.style.display = 'none'; return; }
        const handlingFee = kokoHandlingFeePercentage > 0 ? normalizedBasePrice * (kokoHandlingFeePercentage / 100) : 0;
        kokoPlanText.textContent = '3 x ' + formatKokoInstallment((normalizedBasePrice + handlingFee) / 3);
        kokoPlan.style.display = 'inline-flex';
    }

    function updateDisplayedMintpayPlan(basePrice) {
        const mintpayPlan = document.getElementById('productMintpayPlan');
        const mintpayPlanText = document.getElementById('productMintpayPlanText');
        if (!mintpayPlan || !mintpayPlanText) return;
        const normalizedBasePrice = Number(basePrice || 0);
        if (normalizedBasePrice <= 0) { mintpayPlan.style.display = 'none'; return; }
        const handlingFee = mintpayHandlingFeePercentage > 0 ? normalizedBasePrice * (mintpayHandlingFeePercentage / 100) : 0;
        mintpayPlanText.textContent = '3 x ' + formatMintpayInstallment((normalizedBasePrice + handlingFee) / 3) + ' or 6% Cashback with';
        mintpayPlan.style.display = 'inline-flex';
    }

    function updateDisplayedPrice() {
        const currentPriceEl = document.getElementById('productCurrentPrice');
        const oldPriceEl = document.getElementById('productOldPrice');
        if (!currentPriceEl) return;
        const currentPrice = getCurrentUnitPrice();
        const regularPrice = getCurrentRegularPrice();
        const salePrice = getCurrentSalePrice();
        currentPriceEl.textContent = formatMoney(currentPrice);
        if (oldPriceEl) {
            if (salePrice !== null && salePrice < regularPrice) { oldPriceEl.style.display = ''; oldPriceEl.textContent = formatMoney(regularPrice); } else { oldPriceEl.style.display = 'none'; }
        }
        updateDisplayedKokoPlan(currentPrice);
        updateDisplayedMintpayPlan(currentPrice);
    }

    function calculateShippingQuote(district) {
        const qtyInput = document.getElementById('qtyInput');
        const qty = Math.max(1, parseInt(qtyInput ? qtyInput.value : '1', 10) || 1);
        const subtotal = getCurrentUnitPrice() * qty;
        const chargeableWeight = (isFreeShipping || getCurrentWeight() <= 0) ? 0 : (getCurrentWeight() * qty);
        const districtName = String(district || '').trim();
        if (chargeableWeight <= 0) {
            return { subtotal: subtotal, shipping: 0, total: subtotal, chargeableWeight: 0, hasRate: true, district: districtName };
        }
        let firstKg = deliveryAllFirstKg;
        let additionalKg = deliveryAllAdditionalKg;
        let hasRate = true;
        if (!deliveryApplyAllDistricts) {
            if (!districtName || !deliveryRatesMap[districtName]) return { subtotal: subtotal, shipping: 0, total: subtotal, chargeableWeight: chargeableWeight, hasRate: false, district: districtName };
            firstKg = Number(deliveryRatesMap[districtName].first_kg_price || 0);
            additionalKg = Number(deliveryRatesMap[districtName].additional_kg_price || 0);
        }
        const shipping = chargeableWeight <= 1000 ? firstKg : firstKg + (Math.ceil((chargeableWeight - 1000) / 1000) * additionalKg);
        return { subtotal: subtotal, shipping: shipping, total: subtotal + shipping, chargeableWeight: chargeableWeight, hasRate: hasRate, district: districtName };
    }

    function calculateKokoHandlingFee(basePrice) {
        return orderMode === 'koko' && kokoHandlingFeePercentage > 0 ? Number(basePrice || 0) * (kokoHandlingFeePercentage / 100) : 0;
    }

    function calculateMintpayHandlingFee(basePrice) {
        return orderMode === 'mintpay' && mintpayHandlingFeePercentage > 0 ? Number(basePrice || 0) * (mintpayHandlingFeePercentage / 100) : 0;
    }

    function updateOrderTotals() {
        const subtotalEl = document.getElementById('modalSubTotalDisplay');
        const shippingEl = document.getElementById('modalShippingDisplay');
        const totalEl = document.getElementById('modalGrandTotalDisplay');
        const handlingFeeRowEl = document.getElementById('modalHandlingFeeRow');
        const handlingFeeEl = document.getElementById('modalHandlingFeeDisplay');
        if (!subtotalEl || !shippingEl || !totalEl) return;
        const districtInput = document.getElementById('ordDistrict');
        const quote = calculateShippingQuote(districtInput ? districtInput.value : '');
        subtotalEl.textContent = formatMoney(quote.subtotal);
        shippingEl.textContent = quote.chargeableWeight === 0 ? 'Free' : (quote.hasRate ? formatMoney(quote.shipping) : 'Select district');
        const baseTotal = quote.hasRate || quote.chargeableWeight === 0 ? quote.total : quote.subtotal;
        const handlingFee = calculateKokoHandlingFee(baseTotal) + calculateMintpayHandlingFee(baseTotal);
        if (handlingFeeRowEl && handlingFeeEl) { handlingFeeRowEl.style.display = handlingFee > 0 ? 'flex' : 'none'; handlingFeeEl.textContent = formatMoney(handlingFee); }
        totalEl.textContent = formatMoney(baseTotal + handlingFee);
        return quote;
    }

    function updateProductStockNotice(message, type) {
        const notice = document.getElementById('productStockNotice');
        if (!notice) return;
        if (!message) { notice.style.display = 'none'; notice.textContent = ''; return; }
        notice.style.display = 'inline-flex';
        notice.textContent = message;
        notice.style.background = type === 'error' ? '#fff0f0' : (type === 'success' ? '#eef8f0' : '#f4f4f4');
        notice.style.color = type === 'error' ? '#a43838' : (type === 'success' ? '#17663b' : '#555');
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatWeightLabel(weightGrams) {
        const weight = Number(weightGrams || 0);
        if (!weight || weight <= 0) return 'Not specified';
        return weight >= 1000 ? (weight / 1000).toFixed(weight % 1000 === 0 ? 0 : 1) + ' kg' : weight + ' g';
    }

    function updateVariationAvailability() {
        const requiredCount = getRequiredVariationCount();
        const clearBtn = document.getElementById('clearStockFilterBtn');
        if (clearBtn) clearBtn.style.display = Object.keys(selectedVariations).length > 0 ? 'inline-flex' : 'none';
        if (requiredCount === 0) { updateProductStockNotice('', 'neutral'); updateDisplayedPrice(); updateDisplayedVariantImage(); updateOrderTotals(); updatePurchaseButtonsState(); return; }
        if (!hasCompletedVariationSelection()) { updateProductStockNotice('Select all options to see stock status.', 'neutral'); updateDisplayedPrice(); updateDisplayedVariantImage(); updateOrderTotals(); updatePurchaseButtonsState(); return; }
        const activeVariant = getActiveVariantRow();
        if (!activeVariant) { updateProductStockNotice('Out of stock', 'error'); updateDisplayedPrice(); updateDisplayedVariantImage(); updateOrderTotals(); updatePurchaseButtonsState(); return; }
        const blocked = isVariantOutOfStock(activeVariant);
        updateProductStockNotice(blocked ? 'Out of stock' : 'In Stock', blocked ? 'error' : 'success');
        updateDisplayedPrice(); updateDisplayedVariantImage(); updateOrderTotals(); updatePurchaseButtonsState();
    }

    function selectVariation(el) {
        const section = el.closest('.summary-section');
        if (!section) return;
        section.querySelectorAll('.variant-pill').forEach(function (item) { item.classList.remove('active'); item.setAttribute('aria-pressed', 'false'); });
        el.classList.add('active');
        el.setAttribute('aria-pressed', 'true');
        const variationName = el.dataset.variationName;
        selectedVariations[variationName] = { variation_id: Number(el.dataset.variationId || 0), variation_name: variationName, variation_value_id: Number(el.dataset.valueId || 0), variation_value: el.dataset.valueLabel || el.textContent.trim() };
        updateVariationAvailability();
        if (pendingQuickCheckoutMode && hasCompletedVariationSelection() && !isPurchaseBlocked()) {
            const modeToOpen = pendingQuickCheckoutMode;
            pendingQuickCheckoutMode = '';
            quickCheckoutWithMode(modeToOpen);
        }
    }

    function clearVariationSelection() {
        selectedVariations = {};
        document.querySelectorAll('.variant-pill').forEach(function (pill) { pill.classList.remove('active'); pill.setAttribute('aria-pressed', 'false'); });
        updateProductStockNotice('', 'neutral'); updateDisplayedPrice(); updateDisplayedVariantImage(); updateOrderTotals(); updatePurchaseButtonsState();
    }

    function addToCartFromProductPage() {
        const qty = parseInt(document.getElementById('qtyInput').value, 10) || 1;
        const variantKey = getSelectedVariantKey();
        const variantStr = getVariantText();
        if (!hasCompletedVariationSelection() && getRequiredVariationCount() > 0) { showProductToast('Please choose all product options before adding to basket.', 'error'); return; }
        if (isPurchaseBlocked()) { showProductToast('This item is not available right now.', 'error'); return; }
        fetch('<?= htmlspecialchars($baseUrl) ?>cart/add', {
            method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': (typeof csrfToken !== 'undefined' ? csrfToken : '') },
            body: JSON.stringify({ _csrf: (typeof csrfToken !== 'undefined' ? csrfToken : ''), id: productId, title: productTitle, price: getCurrentUnitPrice(), img: getCurrentImage(), variants: variantStr, variant_key: variantKey, quantity: qty })
        }).then(function (res) { return res.json(); }).then(function (data) {
            if (!data || !data.success) throw new Error((data && data.message) ? data.message : 'Failed to add to cart');
            if (typeof window.updateCartUi === 'function') {
                window.updateCartUi(data.count || 0);
            }
            window.dispatchEvent(new CustomEvent('cart:changed', { detail: { count: data.count || 0 } }));
            if (typeof window.trackAnalyticsEvent === 'function') {
                window.trackAnalyticsEvent('add_to_cart', {
                    currency: currencyCode,
                    value: Number(getCurrentUnitPrice() || 0) * qty,
                    items: [buildAnalyticsItem(qty)]
                }, 'AddToCart', buildMetaContentPayload(qty));
            }
            showCartConfirm();
        }).catch(function (err) { showProductToast(err.message || 'Failed to add to cart', 'error'); });
    }

    function prepareInlineCheckout() {
        const target = document.querySelector('.product-summary .summary-panel');
        const sheet = document.getElementById('paymentMethodSheet');
        const orderModal = document.getElementById('orderModal');
        if (!target || !sheet || !orderModal) return false;
        const insertionPoint = target.querySelector('.allowed-payment-modes-section');
        if (insertionPoint) {
            if (!target.contains(sheet)) target.insertBefore(sheet, insertionPoint);
            if (!target.contains(orderModal)) target.insertBefore(orderModal, insertionPoint);
        } else {
            if (!target.contains(sheet)) target.appendChild(sheet);
            if (!target.contains(orderModal)) target.appendChild(orderModal);
        }
        sheet.classList.add('is-inline-ready');
        orderModal.classList.add('is-inline-ready');
        return true;
    }
    function scrollInlineSectionToTop(el) {
        if (!el) return;
        requestAnimationFrame(function () {
            const header = document.querySelector('.site-header, header');
            const headerHeight = header ? header.getBoundingClientRect().height : 0;
            const offset = Math.max(16, Math.round(headerHeight + 16));
            const top = el.getBoundingClientRect().top + window.scrollY - offset;
            window.scrollTo({ top: Math.max(0, top), behavior: 'smooth' });
        });
    }
    function openPaymentMethodSheet() {
        if (isPurchaseBlocked()) { showProductToast('This item is not available right now.', 'error'); return; }
        if (!prepareInlineCheckout()) return;
        const sheet = document.getElementById('paymentMethodSheet');
        const orderModal = document.getElementById('orderModal');
        if (!sheet) return;
        if (orderModal) orderModal.classList.remove('is-inline-open');
        showAllPaymentMethods();
        sheet.classList.add('is-inline-open');
        scrollInlineSectionToTop(sheet);
    }
    function closePaymentMethodSheet() {
        const sheet = document.getElementById('paymentMethodSheet');
        if (sheet) sheet.classList.remove('is-inline-open');
    }
    function openOrderModal() {
        prepareInlineCheckout();
        hydrateCustomerProfile();
        const orderModal = document.getElementById('orderModal');
        if (!orderModal) return;
        orderModal.classList.add('is-inline-open');
        updateOrderTotals();
        scrollInlineSectionToTop(orderModal);
    }
    function closeOrderModal() {
        const orderModal = document.getElementById('orderModal');
        if (orderModal) orderModal.classList.remove('is-inline-open');
    }
    function changePaymentMethod() {
        closeOrderModal();
        openPaymentMethodSheet();
    }
    function syncOrderSubmitWhatsAppStyle() {
        const submitButton = document.getElementById('orderSubmitButton');
        if (!submitButton) return;
        const isWhatsAppMode = orderMode === 'whatsapp' || /send via whatsapp/i.test(String(submitButton.textContent || ''));
        submitButton.classList.toggle('order-submit-whatsapp', isWhatsAppMode);
    }
    function updateOrderButtonLabel() {
        const submitButton = document.getElementById('orderSubmitButton');
        const bankDetailsImageWrap = document.getElementById('bankTransferDetailsImageWrap');
        if (!submitButton) return;
        submitButton.textContent = orderMode === 'whatsapp' ? 'Send via WhatsApp' : (orderMode === 'payhere' ? 'Proceed to Card Payments' : (orderMode === 'koko' ? 'Proceed to KOKO Payments' : (orderMode === 'mintpay' ? 'Proceed to Mintpay' : (orderMode === 'bank_transfer' ? 'Submit Bank Transfer Order' : 'Place Order'))));
        syncOrderSubmitWhatsAppStyle();
        if (bankDetailsImageWrap) bankDetailsImageWrap.style.display = orderMode === 'bank_transfer' ? 'block' : 'none';
        updateOrderTotals();
    }
    let pendingQuickCheckoutMode = '';
    function quickCheckoutWithMode(mode) {
        const validModes = ['payhere', 'whatsapp', 'cod', 'koko', 'mintpay', 'bank_transfer'];
        if (validModes.indexOf(mode) === -1) return;
        if (getRequiredVariationCount() > 0 && !hasCompletedVariationSelection()) {
            pendingQuickCheckoutMode = mode;
            showProductToast('Please select product options first.', 'error');
            const summaryPanel = document.querySelector('.product-summary .summary-panel');
            if (summaryPanel) scrollInlineSectionToTop(summaryPanel);
            return;
        }
        if (isPurchaseBlocked()) {
            pendingQuickCheckoutMode = '';
            showProductToast('This item is not available right now.', 'error');
            return;
        }
        pendingQuickCheckoutMode = '';
        if (!prepareInlineCheckout()) return;
        choosePaymentMethod(mode);
    }
    function choosePaymentMethod(mode) {
        if (mode === 'payhere' && !payhereReady) {
            showProductToast('Card payments are not fully configured yet. Please contact the shop.', 'error');
            return;
        }
        if (mode === 'koko' && !kokoReady) {
            showProductToast('KOKO payments are not fully configured yet. Please contact the shop.', 'error');
            return;
        }
        if (mode === 'mintpay' && !mintpayReady) {
            showProductToast('Mintpay payments are not fully configured yet. Please contact the shop.', 'error');
            return;
        }
        orderMode = mode;
        closePaymentMethodSheet();
        openOrderModal();
        updateOrderButtonLabel();
        if (!beginCheckoutTracked && typeof window.trackAnalyticsEvent === 'function') {
            const qty = parseInt(document.getElementById('qtyInput').value, 10) || 1;
            beginCheckoutTracked = true;
            window.trackAnalyticsEvent('begin_checkout', {
                currency: currencyCode,
                value: Number(getCurrentUnitPrice() || 0) * qty,
                items: [buildAnalyticsItem(qty)]
            }, 'InitiateCheckout', buildMetaContentPayload(qty));
        }
    }
    function showAllPaymentMethods() {
        const sheet = document.getElementById('paymentMethodSheet');
        if (!sheet) return;
        const cards = sheet.querySelectorAll('.payment-method-card');
        cards.forEach(function (card) {
            card.style.setProperty('display', 'flex', 'important');
        });
    }
    function buildOrderPayload() { return { _csrf: (typeof csrfToken !== 'undefined' ? csrfToken : ''), product_id: productId, quantity: parseInt(document.getElementById('qtyInput').value, 10) || 1, variants: getVariantText(), variant_key: getSelectedVariantKey(), customer_name: document.getElementById('ordName').value.trim(), email: document.getElementById('ordEmail').value.trim(), phone: document.getElementById('ordPhone1').value.trim(), phone_alt: document.getElementById('ordPhone2').value.trim(), address: document.getElementById('ordAddress').value.trim(), city: document.getElementById('ordCity').value.trim(), district: document.getElementById('ordDistrict').value.trim(), note: document.getElementById('ordNote').value.trim() }; }
    function validateOrderPayload(payload) { if (!payload.customer_name || !payload.email || !payload.phone || !payload.address || !payload.city || !payload.district) { alert('Please fill in all required fields.'); return false; } if (!hasCompletedVariationSelection() && getRequiredVariationCount() > 0) { alert('Please choose all product options before checkout.'); return false; } return true; }
    function openWhatsAppOrder(payload) {
        if (!shopWhatsappTarget) { alert('WhatsApp ordering is not configured yet.'); return; }
        const quote = updateOrderTotals() || calculateShippingQuote(payload.district || '');
        const baseTotal = (quote.hasRate || quote.chargeableWeight === 0) ? Number(quote.total || 0) : Number(quote.subtotal || 0);
        const handlingFee = calculateKokoHandlingFee(baseTotal);
        const deliveryFeeText = quote.chargeableWeight === 0 ? 'Free' : (quote.hasRate ? formatMoney(quote.shipping) : 'Select district');
        const orderTotalText = formatMoney(baseTotal + handlingFee);
        const lines = [
            '\u2728 *Hi, I would like to place an order!*',
            '',
            '\u2713 *Product Details*',
            '\u2022 *Product Name:* _' + productTitle + '_',
            '\u2022 *Product Price:* _' + formatMoney(getCurrentUnitPrice()) + '_',
            '\u2022 *SKU:* _' + getCurrentSku() + '_',
            payload.variants ? '\u2022 *Variant:* _' + payload.variants + '_' : '',
            '\u2022 *Quantity:* _' + payload.quantity + '_',
            '',
            '',
            '\u2713 *Delivery Details*',
            '\u2022 *Full Name:* _' + payload.customer_name + '_',
            '\u2022 *Email Address:* _' + payload.email + '_',
            '\u2022 *Address:* _' + payload.address + '_',
            '\u2022 *City:* _' + payload.city + '_',
            '\u2022 *District:* _' + payload.district + '_',
            '\u2022 *Phone Number 1:* _' + payload.phone + '_',
            '\u2022 *Phone Number 2:* _' + (payload.phone_alt || 'N/A') + '_',
            '\u2022 *Special Note:* _' + (payload.note || 'N/A') + '_',
            '',
            '',
            '\u2713 *Order Summary*',
            '\u2022 *Subtotal:* _' + formatMoney(quote.subtotal) + '_',
            '\u2022 *Delivery Fee:* _' + deliveryFeeText + '_',
            '\u2022 *Order Total:* _' + orderTotalText + '_',
            '',
            '\uD83D\uDE4F _Thank you!_'
        ];
        window.open('https://wa.me/' + shopWhatsappTarget + '?text=' + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
    }
    function openSharePopup(event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        const isMobileViewport = window.matchMedia('(max-width: 992px)').matches;
        const isMobileUa = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '');
        const isMobileContext = isMobileViewport || isMobileUa;

        if (isMobileContext && navigator.share) {
            navigator.share({
                title: document.title || 'Product',
                text: productTitle || (document.title || 'Product'),
                url: window.location.href
            }).catch(function () {
                // On mobile, do not open popup; keep UX native-only.
            });
            return;
        }
        if (isMobileContext) {
            copyProductLink();
            showProductToast('Link copied. You can share it now.', 'success');
            return;
        }
        const modal = document.getElementById('shareModal');
        const status = document.getElementById('shareCopyStatus');
        if (status) status.textContent = '';
        if (modal) modal.style.display = 'flex';
    }
    function closeSharePopup(event) {
        if (event && event.target && event.currentTarget && event.target !== event.currentTarget) return;
        const modal = document.getElementById('shareModal');
        if (modal) modal.style.display = 'none';
    }
    function shareTo(platform) {
        const url = window.location.href;
        const title = document.title || 'Product';
        let shareUrl = '';
        if (platform === 'facebook') {
            shareUrl = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(url);
        } else if (platform === 'x') {
            shareUrl = 'https://twitter.com/intent/tweet?url=' + encodeURIComponent(url) + '&text=' + encodeURIComponent(title);
        } else if (platform === 'linkedin') {
            shareUrl = 'https://www.linkedin.com/sharing/share-offsite/?url=' + encodeURIComponent(url);
        } else if (platform === 'instagram') {
            shareUrl = 'https://www.instagram.com/';
            const status = document.getElementById('shareCopyStatus');
            if (status) status.textContent = 'Instagram does not support direct URL share. Use Copy Link.';
        }
        if (shareUrl !== '') {
            window.open(shareUrl, '_blank', 'noopener,noreferrer');
        }
    }
    function copyProductLink() {
        const url = window.location.href;
        const status = document.getElementById('shareCopyStatus');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function () {
                if (status) status.textContent = 'Link copied.';
            }).catch(function () {
                if (status) status.textContent = 'Unable to copy automatically.';
            });
            return;
        }
        const helper = document.createElement('textarea');
        helper.value = url;
        helper.setAttribute('readonly', '');
        helper.style.position = 'absolute';
        helper.style.left = '-9999px';
        document.body.appendChild(helper);
        helper.select();
        try {
            document.execCommand('copy');
            if (status) status.textContent = 'Link copied.';
        } catch (error) {
            if (status) status.textContent = 'Unable to copy automatically.';
        }
        document.body.removeChild(helper);
    }
    function toggleLikeIcon(button) {
        if (!button) return;
        const img = button.querySelector('img');
        if (!img) return;
        const defaultIcon = button.getAttribute('data-default-icon') || '';
        const activeIcon = button.getAttribute('data-active-icon') || '';
        if (!defaultIcon || !activeIcon) return;
        const isActive = button.getAttribute('data-liked') === '1';
        if (isActive) {
            img.setAttribute('src', defaultIcon);
            button.setAttribute('data-liked', '0');
        } else {
            img.setAttribute('src', activeIcon);
            button.setAttribute('data-liked', '1');
        }
    }
    async function submitOrder() {
        const payload = buildOrderPayload(); if (!validateOrderPayload(payload)) return;
        saveCustomerProfile(payload);
        if (orderMode === 'whatsapp') { openWhatsAppOrder(payload); closeOrderModal(); return; }
        try {
            if (recaptchaCheckoutEnabled) {
                payload.g_recaptcha_response = await getRecaptchaToken();
                payload.g_recaptcha_action = 'checkout_order';
            }
        } catch (error) {
            alert(error && error.message ? error.message : 'Unable to verify checkout right now.');
            return;
        }
        const routeMap = { cod: 'order/startCodSingle', payhere: 'order/startPayhereSingle', koko: 'order/startKokoSingle', mintpay: 'order/startMintpaySingle', bank_transfer: 'order/startBankTransferSingle' };
        const endpoint = <?= json_encode($baseUrl) ?> + (routeMap[orderMode] || routeMap.cod);
        const form = document.createElement('form'); form.method = 'POST'; form.action = endpoint;
        Object.keys(payload).forEach(function (key) { const input = document.createElement('input'); input.type = 'hidden'; input.name = key; input.value = String(payload[key] ?? ''); form.appendChild(input); });
        document.body.appendChild(form); form.submit();
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (typeof window.trackAnalyticsEvent === 'function') {
            window.trackAnalyticsEvent('view_item', {
                currency: currencyCode,
                value: Number(getCurrentUnitPrice() || 0),
                items: [buildAnalyticsItem(1)]
            }, 'ViewContent', buildMetaContentPayload(1));
        }
        const slider = document.querySelector('[data-gallery-slider]');
        const modalSlider = document.getElementById('imgModalSlider');
        const districtInput = document.getElementById('ordDistrict');
        const prevButton = document.querySelector('[data-gallery-prev]');
        const nextButton = document.querySelector('[data-gallery-next]');
        if (slider) {
            slider.addEventListener('scroll', function () {
                const width = slider.clientWidth || 1; const index = Math.round(slider.scrollLeft / width);
                syncGalleryUI(index);
            });
            slider.style.webkitOverflowScrolling = 'touch'; slider.style.touchAction = 'auto';
            // Reset any browser-restored horizontal scroll so single-image products don't appear blank.
            scrollToGallery(0, 'auto');
        }
        if (prevButton) prevButton.addEventListener('click', function () { scrollToGallery(getCurrentGalleryIndex() - 1); });
        if (nextButton) nextButton.addEventListener('click', function () { scrollToGallery(getCurrentGalleryIndex() + 1); });
        if (modalSlider) modalSlider.addEventListener('scroll', function () { const width = modalSlider.offsetWidth || 1; modalImageIndex = Math.round(modalSlider.scrollLeft / width); });
        if (districtInput) districtInput.addEventListener('change', updateOrderTotals);
        const qtyInput = document.getElementById('qtyInput'); if (qtyInput) qtyInput.addEventListener('change', updateOrderTotals);
        ['ordName','ordEmail','ordAddress','ordCity','ordDistrict','ordPhone1','ordPhone2','ordNote'].forEach(function (fieldId) {
            const field = document.getElementById(fieldId);
            if (!field) return;
            field.addEventListener('input', captureCustomerProfile);
            field.addEventListener('change', captureCustomerProfile);
        });
        document.querySelectorAll('.variant-pill').forEach(function (pill) {
            pill.addEventListener('click', function () { selectVariation(this); });
            pill.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    selectVariation(this);
                }
            });
        });
        syncGalleryUI(0);
        hydrateCustomerProfile();
        updateDisplayedPrice(); updateOrderTotals(); updateDisplayedVariantImage();
        updatePurchaseButtonsState();
        syncOrderSubmitWhatsAppStyle();
        const urlCheckoutMode = new URLSearchParams(window.location.search).get('checkout');
        if (urlCheckoutMode) {
            quickCheckoutWithMode(String(urlCheckoutMode).trim().toLowerCase());
        }
    });
    document.addEventListener('keydown', handleImageModalKeydown);
    document.addEventListener('keydown', handleShareModalKeydown);
</script>

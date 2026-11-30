<?php
/**
 * Product Order Controller
 * Manages custom drag-and-drop product ordering across Home Trending, Home Special Offers, Shop, and Category pages.
 */
require_once 'models/Product.php';
require_once 'models/Category.php';
require_once 'helpers/ImageHelper.php';

class ProductOrderController extends BaseController
{
    private $productModel;
    private $categoryModel;

    private const VALID_CONTEXTS = [
        'home_trending' => 'Home: Trending Products',
        'home_special_offers' => 'Home: Special Offers',
        'shop' => 'Shop Page',
        'category' => 'Single Category Page'
    ];

    public function __construct()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('auth/login');
            exit;
        }
        $this->productModel = new Product();
        $this->categoryModel = new Category();
    }

    private function normalizeContext($context)
    {
        $context = trim((string) $context);
        return array_key_exists($context, self::VALID_CONTEXTS) ? $context : 'home_trending';
    }

    private function getCategoryWithChildrenIds($categoryId, array $allCategories)
    {
        $categoryId = (int) $categoryId;
        if ($categoryId <= 0) {
            return [];
        }

        $ids = [$categoryId];
        foreach ($allCategories as $cat) {
            if ((int) ($cat['parent_id'] ?? 0) === $categoryId) {
                $ids[] = (int) ($cat['id'] ?? 0);
            }
        }
        return array_values(array_unique(array_filter($ids)));
    }

    public function index()
    {
        $context = $this->normalizeContext($_GET['context'] ?? 'home_trending');
        $categories = $this->categoryModel->getAll();
        $selectedCategoryId = isset($_GET['category_id']) ? (int) $_GET['category_id'] : 0;

        if ($context === 'category' && $selectedCategoryId <= 0 && !empty($categories)) {
            $selectedCategoryId = (int) ($categories[0]['id'] ?? 0);
        }

        $refId = $context === 'category' ? max(0, $selectedCategoryId) : 0;

        $products = [];
        if ($context === 'home_trending') {
            $products = $this->productModel->getAllFeatured();
        } elseif ($context === 'home_special_offers') {
            $products = $this->productModel->getAllOnSale();
        } elseif ($context === 'shop') {
            $products = $this->productModel->getShopProductsAll();
        } elseif ($context === 'category' && $refId > 0) {
            $categoryIds = $this->getCategoryWithChildrenIds($refId, $categories);
            if (!empty($categoryIds)) {
                $products = $this->productModel->getFiltered(null, null, null, $categoryIds, 'category', $refId);
            }
        }

        $orderCounts = $this->productModel->getCustomDisplayOrderCounts();
        $hasCustomOrder = $this->productModel->hasCustomDisplayOrder($context, $refId);

        $tableExists = true;
        try {
            $db = (new Database())->getConnection();
            if ($db instanceof PDO) {
                $stmt = $db->prepare("SHOW TABLES LIKE 'product_display_orders'");
                $stmt->execute();
                $tableExists = (bool) $stmt->fetchColumn();
            }
        } catch (Throwable $e) {
            $tableExists = false;
        }

        $this->view('admin/product_order/index', [
            'title' => 'Product Order Manager',
            'contexts' => self::VALID_CONTEXTS,
            'active_context' => $context,
            'selected_category_id' => $selectedCategoryId,
            'ref_id' => $refId,
            'categories' => $categories,
            'products' => $products,
            'order_counts' => $orderCounts,
            'has_custom_order' => $hasCustomOrder,
            'table_exists' => $tableExists,
            'status' => trim((string) ($_GET['status'] ?? ''))
        ]);
    }

    public function save()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('productOrder/index');
            return;
        }

        $context = $this->normalizeContext($_POST['context'] ?? 'home_trending');
        $refId = $context === 'category' ? max(0, (int) ($_POST['category_id'] ?? 0)) : 0;
        $postedOrder = trim((string) ($_POST['product_order'] ?? ''));

        $redirectQuery = 'productOrder/index?context=' . urlencode($context);
        if ($context === 'category' && $refId > 0) {
            $redirectQuery .= '&category_id=' . $refId;
        }

        if ($postedOrder === '' || ($context === 'category' && $refId <= 0)) {
            $this->redirect($redirectQuery . '&status=empty');
            return;
        }

        $ids = array_values(array_filter(array_map(static function ($item) {
            return (int) trim((string) $item);
        }, explode(',', $postedOrder)), static function ($id) {
            return $id > 0;
        }));

        if (empty($ids)) {
            $this->redirect($redirectQuery . '&status=empty');
            return;
        }

        $ok = $this->productModel->saveDisplayOrder($context, $refId, $ids);
        $this->redirect($redirectQuery . '&status=' . ($ok ? 'saved' : 'error'));
    }

    public function reset()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('productOrder/index');
            return;
        }

        $context = $this->normalizeContext($_POST['context'] ?? 'home_trending');
        $refId = $context === 'category' ? max(0, (int) ($_POST['category_id'] ?? 0)) : 0;

        $redirectQuery = 'productOrder/index?context=' . urlencode($context);
        if ($context === 'category' && $refId > 0) {
            $redirectQuery .= '&category_id=' . $refId;
        }

        $ok = $this->productModel->resetDisplayOrder($context, $refId);
        $this->redirect($redirectQuery . '&status=' . ($ok ? 'reset' : 'error'));
    }
}

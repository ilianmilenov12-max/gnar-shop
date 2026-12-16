<?php

namespace App\Controllers;

use App\Models\Admin as AdminModel;
use App\Models\Category;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductPhoto;
use Core\Controller;
use Core\Csrf;
use Core\Input;
use Core\Url;
use Core\View;

class Admin extends Controller
{
    /* ---------------------------------------------------------------- вход */

    public function login()
    {
        if (AdminModel::isLoggedIn()) {
            Url::redirect('admin');
        }

        if ($this->isPost()) {
            $this->verifyCsrfOr('admin/login');

            $admin = AdminModel::attempt(Input::str('email'), Input::str('password'));
            if (!$admin) {
                $this->flash('Грешен имейл или парола.', 'error');
                Url::redirect('admin/login');
            }

            Csrf::regenerate();
            $_SESSION['admin_id'] = $admin['id'];
            Url::redirect('admin');
        }

        View::page('admin/login', [], [
            'pageTitle' => 'Вход',
            'noHeader'  => true,
            'noFooter'  => true,
            'bodyClass' => 'page-admin page-admin-login',
        ]);
    }

    public function logout()
    {
        unset($_SESSION['admin_id']);
        Url::redirect('admin/login');
    }

    /* ------------------------------------------------------------ табло */

    public function index()
    {
        View::page('admin/index', [
            'stats'     => Order::stats(),
            'orders'    => Order::recent(8),
            'inquiries' => Inquiry::recent(5),
            'lowStock'  => Product::query(
                "SELECT * FROM products WHERE is_active = 1 AND stock <= 1 ORDER BY stock, name LIMIT 10"
            ),
            'openInquiries' => Inquiry::openCount(),
        ], $this->layout('Табло', 'dashboard'));
    }

    /* --------------------------------------------------------- продукти */

    public function products()
    {
        View::page('admin/products', [
            'products'   => Product::query(
                "SELECT p.*, c.name AS category_name
                 FROM products p JOIN categories c ON c.id = p.category_id
                 ORDER BY c.sort_order, p.name"
            ),
        ], $this->layout('Продукти', 'products'));
    }

    /** /admin/product/{id} — 0 или празно за нов */
    public function product()
    {
        $id = (int) $this->param(2);
        $product = $id ? Product::find($id) : null;

        if ($id && !$product) {
            (new Errors)->notFound('Няма такъв продукт.');
            return;
        }

        View::page('admin/product-form', [
            'p'          => $product,
            'categories' => Category::all('', [], 'sort_order'),
            'images'     => $product ? ProductImage::forProduct($id) : [],
            'canShrink'  => ProductPhoto::canShrink(),
            'crossrefs'  => $product ? Product::crossrefs($id) : [],
            'fitments'   => $product ? Product::fitments($id) : [],
        ], $this->layout($product ? $product['name'] : 'Нов продукт', 'products'));
    }

    public function productSave()
    {
        if (!$this->isPost()) Url::redirect('admin/products');
        $this->verifyCsrfOr('admin/products');

        $id = Input::int('id');

        $data = [
            'category_id'    => Input::int('category_id'),
            'sku'            => Input::str('sku'),
            'slug'           => Input::str('slug'),
            'name'           => Input::str('name'),
            'summary'        => Input::str('summary'),
            'description'    => Input::str('description'),
            'price_cents'    => (int) round((float) str_replace(',', '.', Input::str('price', '0')) * 100),
            'stock'          => Input::int('stock'),
            'lead_time_days' => Input::int('lead_time_days'),
            'material'       => Input::str('material'),
            'image_kind'     => Input::str('image_kind', 'generic'),
            'is_active'      => Input::int('is_active') ? 1 : 0,
            'is_featured'    => Input::int('is_featured') ? 1 : 0,
        ];

        if ($data['name'] === '' || $data['sku'] === '' || $data['price_cents'] <= 0) {
            $this->flash('Име, SKU и цена са задължителни.', 'error');
            Url::redirect($id ? 'admin/product/' . $id : 'admin/product');
        }

        if ($data['slug'] === '') {
            $data['slug'] = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $data['sku']));
        }

        if ($id) {
            Product::update($id, $data);
            $msg = 'Продуктът е записан.';
        } else {
            $id = (int) Product::insert($data);
            $msg = 'Продуктът е създаден.';
        }

        $uploaded = $this->storePhotos($id, $data['sku'], $errors);

        if ($uploaded) {
            $msg .= ' Качени ' . $uploaded . ' ' . ($uploaded === 1 ? 'снимка' : 'снимки') . '.';
        }
        if ($errors) {
            $this->flash($msg . ' Но: ' . implode(' ', array_unique($errors)), 'error');
        } else {
            $this->flash($msg);
        }

        Url::redirect('admin/product/' . $id);
    }

    /**
     * Прибира качените файлове от полето `photos[]`.
     *
     * @param  string[] $errors  пълни се с причините за пропуснатите файлове
     * @return int               брой успешно качени
     */
    private function storePhotos(int $productId, string $sku, ?array &$errors = null): int
    {
        $errors = [];
        $files = $_FILES['photos'] ?? null;

        if (!$files || !is_array($files['name'])) {
            return 0;
        }

        $count = 0;

        foreach (array_keys($files['name']) as $i) {
            $one = [
                'name'     => $files['name'][$i],
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i],
            ];

            ['file' => $stored, 'error' => $err] = ProductPhoto::store($one, $sku);

            if ($err) {
                $errors[] = $err;
            } elseif ($stored) {
                ProductImage::add($productId, $stored);
                $count++;
            }
        }

        return $count;
    }

    /** /admin/product-image — триене или „направи основна". */
    public function productImage()
    {
        if (!$this->isPost()) Url::redirect('admin/products');

        $imageId   = Input::int('image_id');
        $productId = Input::int('product_id');
        $this->verifyCsrfOr('admin/product/' . $productId);

        $image = ProductImage::find($imageId);

        if (!$image || (int) $image['product_id'] !== $productId) {
            $this->flash('Няма такава снимка.', 'error');
            Url::redirect('admin/product/' . $productId);
        }

        if (Input::str('do') === 'primary') {
            ProductImage::makePrimary($imageId, $productId);
            $this->flash('Снимката е основна.');
        } else {
            ProductPhoto::remove($image['file']);
            ProductImage::delete($imageId);
            $this->flash('Снимката е изтрита.');
        }

        Url::redirect('admin/product/' . $productId);
    }

    /* --------------------------------------------------------- поръчки */

    public function orders()
    {
        View::page('admin/orders', [
            'orders' => Order::recent(100),
        ], $this->layout('Поръчки', 'orders'));
    }

    /** /admin/order/{id} */
    public function order()
    {
        $id = (int) $this->param(2);
        $order = Order::find($id);

        if (!$order) {
            (new Errors)->notFound('Няма такава поръчка.');
            return;
        }

        View::page('admin/order', [
            'order' => $order,
            'items' => Order::items($id),
        ], $this->layout('Поръчка ' . $order['code'], 'orders'));
    }

    public function orderStatus()
    {
        if (!$this->isPost()) Url::redirect('admin/orders');
        $this->verifyCsrfOr('admin/orders');

        $id = Input::int('id');
        $status = Input::str('status');

        if (!array_key_exists($status, Order::STATUSES)) {
            $this->flash('Невалиден статус.', 'error');
            Url::redirect('admin/order/' . $id);
        }

        Order::update($id, ['status' => $status]);
        $this->flash('Статусът е сменен на „' . Order::STATUSES[$status] . '".');
        Url::redirect('admin/order/' . $id);
    }

    /* ------------------------------------------------------- запитвания */

    public function inquiries()
    {
        View::page('admin/inquiries', [
            'inquiries' => Inquiry::recent(100),
        ], $this->layout('Запитвания', 'inquiries'));
    }

    public function inquiryStatus()
    {
        if (!$this->isPost()) Url::redirect('admin/inquiries');
        $this->verifyCsrfOr('admin/inquiries');

        Inquiry::update(Input::int('id'), ['status' => Input::str('status', 'done')]);
        Url::redirect('admin/inquiries');
    }

    /** /admin/photo/{filename} — снимките не са в docroot-а. */
    public function photo()
    {
        $name = basename($this->param(2));
        $path = __DIR__ . '/../../storage/uploads/' . $name;

        if ($name === '' || !is_file($path)) {
            http_response_code(404);
            echo 'Няма такъв файл.';
            return;
        }

        header('Content-Type: ' . (mime_content_type($path) ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($path));
        readfile($path);
    }

    private function layout(string $title, string $active): array
    {
        return [
            'pageTitle' => $title . ' — админ',
            'active'    => 'admin-' . $active,
            'bodyClass' => 'page-admin',
            'noFooter'  => true,
        ];
    }
}

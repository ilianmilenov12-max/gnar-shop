<?php

namespace App\Controllers;

use App\Models\Product;
use App\Services\Cart as CartService;
use Core\Controller;
use Core\Input;
use Core\Url;
use Core\View;

class Cart extends Controller
{
    public function index()
    {
        View::page('cart/index', [
            'totals' => CartService::totals(),
        ], [
            'pageTitle' => 'Количка',
            'active'    => 'cart',
        ]);
    }

    public function add()
    {
        if (!$this->isPost()) Url::redirect('kolichka');
        $this->verifyCsrfOr('kolichka');

        $id = Input::int('product_id');
        $qty = max(1, Input::int('qty', 1));

        $product = Product::find($id);
        if (!$product || !$product['is_active']) {
            $this->flash('Този продукт вече го няма.', 'error');
            Url::redirect('kolichka');
        }

        CartService::add($id, $qty);
        $this->flash($product['name'] . ' е в количката.');

        $back = Input::str('back');
        Url::redirect($back !== '' ? ltrim($back, '/') : 'kolichka');
    }

    public function update()
    {
        if (!$this->isPost()) Url::redirect('kolichka');
        $this->verifyCsrfOr('kolichka');

        $quantities = Input::get('qty', []);
        if (is_array($quantities)) {
            foreach ($quantities as $productId => $qty) {
                CartService::setQty((int) $productId, (int) $qty);
            }
        }

        $this->flash('Количката е обновена.');
        Url::redirect('kolichka');
    }

    public function remove()
    {
        if (!$this->isPost()) Url::redirect('kolichka');
        $this->verifyCsrfOr('kolichka');

        CartService::remove(Input::int('product_id'));
        $this->flash('Махнато от количката.');
        Url::redirect('kolichka');
    }

    public function clear()
    {
        if (!$this->isPost()) Url::redirect('kolichka');
        $this->verifyCsrfOr('kolichka');

        CartService::clear();
        Url::redirect('kolichka');
    }
}

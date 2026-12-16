<?php

namespace App\Controllers;

use App\Models\Order;
use App\Services\Cart as CartService;
use Core\Controller;
use Core\Input;
use Core\Url;
use Core\View;

class Checkout extends Controller
{
    public function index()
    {
        if (CartService::isEmpty()) {
            $this->flash('Количката е празна.', 'error');
            Url::redirect('kolichka');
        }

        $payment = Input::str('payment', 'cod') ?: 'cod';

        View::page('checkout/index', [
            'totals'  => CartService::totals($payment),
            'payment' => $payment,
            'old'     => $_SESSION['checkout_old'] ?? [],
        ], [
            'pageTitle' => 'Поръчка',
            'active'    => 'cart',
        ]);

        unset($_SESSION['checkout_old']);
    }

    /** POST /poruchka/place */
    public function place()
    {
        if (!$this->isPost()) Url::redirect('poruchka');
        $this->verifyCsrfOr('poruchka');

        if (CartService::isEmpty()) {
            $this->flash('Количката е празна.', 'error');
            Url::redirect('kolichka');
        }

        $data = [
            'customer_name'  => Input::str('customer_name'),
            'phone'          => Input::str('phone'),
            'email'          => Input::str('email'),
            'city'           => Input::str('city'),
            'courier'        => in_array(Input::str('courier'), ['econt', 'speedy'], true) ? Input::str('courier') : 'econt',
            'delivery_type'  => in_array(Input::str('delivery_type'), ['office', 'address'], true) ? Input::str('delivery_type') : 'office',
            'address'        => Input::str('address'),
            'payment_method' => in_array(Input::str('payment_method'), ['cod', 'bank'], true) ? Input::str('payment_method') : 'cod',
            'note'           => Input::str('note'),
        ];

        $errors = $this->validate($data);
        if ($errors) {
            $_SESSION['checkout_old'] = $data;
            $this->flash(implode(' ', $errors), 'error');
            Url::redirect('poruchka');
        }

        $totals = CartService::totals($data['payment_method']);

        $code = Order::place($data + [
            'status'         => 'new',
            'items_cents'    => $totals['items_cents'],
            'shipping_cents' => $totals['shipping_cents'],
            'cod_fee_cents'  => $totals['cod_fee_cents'],
            'total_cents'    => $totals['total_cents'],
            'vat_cents'      => $totals['vat_cents'],
        ], CartService::toOrderItems());

        CartService::clear();
        Url::redirect('poruchka/success/' . $code);
    }

    /** /poruchka/success/{code} */
    public function success()
    {
        $code = $this->param(2);
        $order = $code ? Order::byCode($code) : null;

        if (!$order) {
            (new Errors)->notFound('Няма такава поръчка.');
            return;
        }

        View::page('checkout/success', [
            'order' => $order,
            'items' => Order::items((int) $order['id']),
        ], [
            'pageTitle' => 'Поръчката е приета',
            'active'    => 'cart',
        ]);
    }

    private function validate(array $d): array
    {
        $errors = [];

        if (mb_strlen($d['customer_name']) < 3) {
            $errors[] = 'Трябва име и фамилия.';
        }
        if (!preg_match('/^[0-9+\s()-]{6,20}$/', $d['phone'])) {
            $errors[] = 'Телефонът не изглежда валиден.';
        }
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Имейлът не е валиден.';
        }
        if (mb_strlen($d['city']) < 2) {
            $errors[] = 'Трябва населено място.';
        }
        if (mb_strlen($d['address']) < 3) {
            $errors[] = $d['delivery_type'] === 'office' ? 'Трябва офис на куриера.' : 'Трябва адрес за доставка.';
        }

        return $errors;
    }
}

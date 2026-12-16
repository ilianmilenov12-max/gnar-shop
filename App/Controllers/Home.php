<?php

namespace App\Controllers;

use App\Models\Bike;
use App\Models\Category;
use App\Models\Product;
use Core\Controller;
use Core\View;

class Home extends Controller
{
    public function index()
    {
        View::page('home/index', [
            'featured'   => Product::featured(6),
            'categories' => Category::withCounts(),
            'tree'       => Bike::tree(),
            'bgBrands'   => array_filter(Bike::brands(), fn($b) => (int) $b['is_bulgarian'] === 1),
        ], [
            'pageTitle'       => 'Уши за дерайльор и ендуро части',
            'metaDescription' => 'Ухо за дерайльор за Cube, Merida, Cross, Sprint, Drag, Canyon и още. Казваме ти кое пасва, изпращаме днес, плащаш при получаване.',
            'active'          => 'home',
            'bodyClass'       => 'page-home',
        ]);
    }
}

<?php

namespace App\Controllers;

use App\Models\Bike;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Core\Controller;
use Core\Input;
use Core\View;

class Catalog extends Controller
{
    /** /katalog и /katalog/{category-slug} */
    public function index()
    {
        $slug = $this->param(1);
        $category = $slug ? Category::bySlug($slug) : null;

        if ($slug && !$category) {
            (new Errors)->notFound('Няма такава категория: ' . $slug);
            return;
        }

        $filters = [
            'categorySlug'  => $category['slug'] ?? null,
            'q'             => Input::str('q'),
            'inStock'       => Input::str('nalichni') === '1',
            'bikeBrandSlug' => Input::str('marka'),
            'sort'          => Input::str('sort'),
        ];

        $products = Product::listing($filters);

        View::page('catalog/index', [
            'products'   => $products,
            'category'   => $category,
            'categories' => Category::withCounts(),
            'brands'     => Bike::brands(),
            'filters'    => $filters,
        ], [
            'pageTitle'       => $category ? $category['name'] : 'Каталог',
            'metaDescription' => $category['intro'] ?? 'Всички части в Gnar Shop.',
            'active'          => 'catalog',
        ]);
    }

    /** /produkt/{slug} */
    public function show()
    {
        $slug = $this->param(1);
        $product = $slug ? Product::bySlug($slug) : null;

        if (!$product) {
            (new Errors)->notFound('Няма такъв продукт: ' . $slug);
            return;
        }

        $category = Category::find($product['category_id']);

        View::page('product/show', [
            'p'          => $product,
            'category'   => $category,
            'images'     => ProductImage::forProduct((int) $product['id']),
            'crossrefs'  => Product::crossrefs((int) $product['id']),
            'fitments'   => Product::fitments((int) $product['id']),
            'related'    => Product::related((int) $product['id'], (int) $product['category_id']),
        ], [
            'pageTitle'       => $product['name'],
            'metaDescription' => $product['summary'] ?: $product['name'],
            'active'          => 'catalog',
        ]);
    }

    /** /marka/{brand-slug} — SEO страница „ухо за дерайльор Cube" */
    public function brand()
    {
        $slug = $this->param(1);
        $brand = $slug ? Bike::brandBySlug($slug) : null;

        if (!$brand) {
            (new Errors)->notFound('Няма такава марка: ' . $slug);
            return;
        }

        $products = Product::listing(['bikeBrandSlug' => $slug]);

        View::page('catalog/brand', [
            'brand'    => $brand,
            'products' => $products,
            'models'   => Product::query(
                "SELECT bm.name, MIN(f.year_from) AS year_from, MAX(f.year_to) AS year_to
                 FROM bike_models bm
                 JOIN fitments f ON f.bike_model_id = bm.id
                 WHERE bm.brand_id = ?
                 GROUP BY bm.id ORDER BY bm.name",
                [$brand['id']]
            ),
        ], [
            'pageTitle'       => 'Ухо за дерайльор ' . $brand['name'],
            'metaDescription' => 'Уши за дерайльор за ' . $brand['name'] . ' — по модел и година. Изпращаме днес.',
            'active'          => 'catalog',
        ]);
    }
}

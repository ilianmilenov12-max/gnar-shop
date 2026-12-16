<?php

namespace App\Controllers;

use App\Models\Bike;
use App\Models\Inquiry;
use App\Models\Product;
use Core\Controller;
use Core\Input;
use Core\Url;
use Core\View;

class Finder extends Controller
{
    /** /finder?model=12&year=2019 */
    public function index()
    {
        $modelId = Input::int('model');
        $year    = Input::int('year');

        $bike = $modelId ? Bike::model($modelId) : null;
        $results = null;

        if ($bike && $year) {
            $results = Product::forBike($modelId, $year);
        }

        View::page('finder/index', [
            'tree'    => Bike::tree(),
            'bike'    => $bike,
            'year'    => $year,
            'results' => $results,
        ], [
            'pageTitle'       => $bike ? ('Ухо за дерайльор ' . $bike['brand_name'] . ' ' . $bike['name'] . ' ' . $year) : 'Кое ухо ми трябва?',
            'metaDescription' => 'Избери марка, модел и година — показваме точното ухо за дерайльор.',
            'active'          => 'finder',
        ]);
    }

    /** POST /finder/inquiry — „не знам кое е, ето снимка". */
    public function inquiry()
    {
        if (!$this->isPost()) {
            Url::redirect('finder');
        }
        $this->verifyCsrfOr('finder');

        $name  = Input::str('name');
        $phone = Input::str('phone');

        if ($name === '' || $phone === '') {
            $this->flash('Трябват ми поне име и телефон, за да ти отговоря.', 'error');
            Url::redirect('finder');
        }

        $photo = $this->storePhoto();

        Inquiry::insert([
            'name'  => $name,
            'phone' => $phone,
            'bike'  => Input::str('bike'),
            'note'  => Input::str('note'),
            'photo' => $photo,
        ]);

        $this->flash('Получих запитването. Пиша ти до 30 минути.');
        Url::redirect('finder');
    }

    /** Записва качената снимка в storage/uploads и връща името на файла. */
    private function storePhoto(): ?string
    {
        if (empty($_FILES['photo']['tmp_name']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/heic' => 'heic'];
        $mime = mime_content_type($_FILES['photo']['tmp_name']);
        if (!isset($allowed[$mime])) {
            return null;
        }
        if ($_FILES['photo']['size'] > 8 * 1024 * 1024) {
            return null;
        }

        $dir = __DIR__ . '/../../storage/uploads';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $filename = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
        move_uploaded_file($_FILES['photo']['tmp_name'], $dir . '/' . $filename);

        return $filename;
    }
}

<?php

use Illuminate\Support\Facades\Route;

// الخدمات (المهارات / التخصصات)
$serviceViews = [
    'web' => 'frontend.pages.service-detail',
    'mobile' => 'frontend.pages.service-detail-mobile',
    'security' => 'frontend.pages.service-detail-security',
    'servers' => 'frontend.pages.service-detail-servers',
    'devops' => 'frontend.pages.service-detail-devops',
];

Route::get('/services/{slug}', function ($slug) use ($serviceViews) {
    if (! array_key_exists($slug, $serviceViews)) {
        abort(404);
    }

    return view($serviceViews[$slug]);
})->name('service.show')->where('slug', 'web|mobile|security|servers|devops');

Route::get('/about', function () {
    return view('frontend.pages.about');
})->name('about');

<?php

namespace App\Http\Controllers\Public;

use App\Domain\Content\Actions\GetGalleryPhotos;
use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    public function __invoke(GetGalleryPhotos $photos): Response
    {
        return Inertia::render('site/gallery', [
            'items' => $photos->handle(),
        ]);
    }
}

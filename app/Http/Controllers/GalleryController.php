<?php

namespace App\Http\Controllers;

use App\Models\Center;
use App\Models\DonorGalleryImage;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        $centers = Center::orderBy('name')->get();
        $filtre = $request->query('filtre');

        $activeCenter = $filtre && $filtre !== 'donateurs'
            ? $centers->firstWhere('slug', $filtre)
            : null;

        $media = new Collection;
        $donorImages = new Collection;

        if ($filtre === 'donateurs') {
            $donorImages = DonorGalleryImage::where('is_published', true)->get();
        } elseif ($activeCenter) {
            $media = $activeCenter->getMedia('gallery');
        } elseif ($centers->isNotEmpty()) {
            $activeCenter = $centers->first();
            $media = $activeCenter->getMedia('gallery');
        }

        return view('gallery.index', [
            'centers' => $centers,
            'activeCenter' => $activeCenter,
            'filtre' => $filtre,
            'media' => $media,
            'donorImages' => $donorImages,
            'title' => 'Galerie',
            'description' => "Photos des orphelinats, des activités et des donateurs de l'association Exister.",
        ]);
    }
}

<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/projets', fn () => view('layouts.public'))->name('projects.index');
Route::get('/projets/{slug}', fn (string $slug) => view('layouts.public'))->name('projects.show');
Route::get('/actualites', fn () => view('layouts.public'))->name('posts.index');
Route::get('/actualites/{slug}', fn (string $slug) => view('layouts.public'))->name('posts.show');
Route::get('/evenements', fn () => view('layouts.public'))->name('events.index');
Route::get('/orphelinats', fn () => view('layouts.public'))->name('centers.index');
Route::get('/galerie', fn () => view('layouts.public'))->name('gallery.index');
Route::get('/a-propos', fn () => view('layouts.public'))->name('about');
Route::get('/contact', fn () => view('layouts.public'))->name('contact.show');
Route::get('/faire-un-don', fn () => view('layouts.public'))->name('donate');
Route::get('/devenir-benevole', fn () => view('layouts.public'))->name('volunteer');

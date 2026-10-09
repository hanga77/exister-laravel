<?php

use App\Http\Controllers\CenterController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MemberDashboardController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\VolunteerController;
use App\Http\Controllers\Webhooks\CamPayWebhookController;
use App\Http\Controllers\Webhooks\PayPalWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('/projets', [ProjectController::class, 'index'])->name('projects.index');
Route::get('/projets/{project:slug}', [ProjectController::class, 'show'])->name('projects.show');
Route::get('/actualites', [PostController::class, 'index'])->name('posts.index');
Route::get('/actualites/{post:slug}', [PostController::class, 'show'])->name('posts.show');
Route::get('/evenements', [EventController::class, 'index'])->name('events.index');
Route::get('/evenements/{event:slug}', [EventController::class, 'show'])->name('events.show');
Route::get('/orphelinats', [CenterController::class, 'index'])->name('centers.index');
Route::get('/orphelinats/{center:slug}', [CenterController::class, 'show'])->name('centers.show');
Route::get('/galerie', [GalleryController::class, 'index'])->name('gallery.index');
Route::get('/a-propos', [PageController::class, 'about'])->name('about');
Route::get('/confidentialite', [PageController::class, 'privacy'])->name('privacy');
Route::get('/rapports', [ReportController::class, 'index'])->name('reports.index');
Route::get('/rapports/{report:slug}', [ReportController::class, 'show'])->name('reports.show');
Route::get('/rapport-activites', [PageController::class, 'activityReport'])->name('activity-report');
Route::get('/contact', [PageController::class, 'contactShow'])->name('contact.show');
Route::post('/contact', [PageController::class, 'contactStore'])->name('contact.store');
Route::get('/faire-un-don', [DonationController::class, 'show'])->name('donate.show');
Route::post('/faire-un-don', [DonationController::class, 'store'])->name('donate.store');
Route::get('/dons/retour', [DonationController::class, 'returned'])->name('donate.return');
Route::get('/devenir-benevole', [VolunteerController::class, 'show'])->name('volunteer');
Route::post('/devenir-benevole', [VolunteerController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('volunteer.store');

Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:6,1')
    ->name('newsletter.store');
Route::get('/newsletter/confirmer/{token}', [NewsletterController::class, 'confirm'])->name('newsletter.confirm');
Route::get('/newsletter/desabonnement/{token}', [NewsletterController::class, 'unsubscribe'])->name('newsletter.unsubscribe');

Route::get('/mon-compte', [MemberDashboardController::class, 'show'])
    ->middleware('auth')
    ->name('dashboard');
Route::patch('/mon-compte/profil', [MemberDashboardController::class, 'updateProfile'])
    ->middleware('auth')
    ->name('member.profile.update');
Route::get('/mon-compte/export', [MemberDashboardController::class, 'export'])
    ->middleware('auth')
    ->name('member.export');
Route::delete('/mon-compte', [MemberDashboardController::class, 'destroy'])
    ->middleware('auth')
    ->name('member.destroy');

Route::get('/mon-compte/adhesion/payer', [MembershipController::class, 'show'])
    ->middleware('auth')
    ->name('membership.pay.show');
Route::post('/mon-compte/adhesion/payer', [MembershipController::class, 'store'])
    ->middleware('auth')
    ->name('membership.pay.store');

Route::post('/webhooks/campay', CamPayWebhookController::class);
Route::post('/webhooks/paypal', PayPalWebhookController::class);

require __DIR__.'/auth.php';

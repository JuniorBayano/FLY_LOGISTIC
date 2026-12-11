<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AnnonceService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Annonces de tous les clients : à la réception en Chine, l'agent retrouve l'annonce et crée l'expédition.
 */
class AnnonceController extends Controller
{
    public function index(AnnonceService $annonces): Response
    {
        return Inertia::render('admin/Annonces', ['annonces' => $annonces->toutes()]);
    }
}

<?php

namespace App\Providers;

use App\Services\Analitik;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Lencana "Peringatan Stok" di sidebar + notifikasi lonceng (PRD 4.2: lencana merah pada menu).
        View::composer('layouts.app', function ($view) {
            $user = Auth::user();
            $lencana = $user
                ? (new Analitik($user->isOwner() ? null : $user->id_cabang))->lencana()
                : ['tidak_bergerak' => 0, 'menipis_habis' => 0, 'total' => 0];
            $view->with('lencana', $lencana);
        });
    }
}

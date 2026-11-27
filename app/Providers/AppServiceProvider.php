<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\Notifikasi;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['layouts.data-entry', 'layouts.validator', 'layouts.superadmin', 'pertanyaan.*', 'validator.*', 'superadmin.*'], function ($view) {
            if (session()->has('user.id')) {
                $userId = session('user.id');
                $userRole = session('user.role');
                $userUnit = session('user.unit', 'umum');

                $scopeQuery = function ($q) use ($userId, $userRole, $userUnit) {
                    $q->where('user_id', $userId)
                      ->orWhere(function ($q2) use ($userRole, $userUnit) {
                          $q2->whereNull('user_id')
                             ->where('role', $userRole);
                          if ($userRole !== 'super_admin') {
                              $q2->where('unit', $userUnit);
                          }
                      });
                };

                $notifikasis = Notifikasi::where($scopeQuery)
                    ->latest()
                    ->take(10)
                    ->get();

                $unreadCount = Notifikasi::where($scopeQuery)
                    ->where('dibaca', false)
                    ->count();

                $view->with('globalNotifikasis', $notifikasis)
                     ->with('globalUnreadNotifikasiCount', $unreadCount);
            }
        });
    }
}

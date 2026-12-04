<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Item;
use App\Models\Transaction;
use App\Policies\CategoryPolicy;
use App\Policies\ItemPolicy;
use App\Policies\TransactionPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Item::class, ItemPolicy::class);
        Gate::policy(Transaction::class, TransactionPolicy::class);

        RateLimiter::for('login', function (Request $request): Limit {
            $inputEmail = $request->input('email');
            $email = is_string($inputEmail) ? Str::lower($inputEmail) : '';

            return Limit::perMinute(5)->by(
                Str::transliterate($email.'|'.$request->ip()),
            );
        });
    }
}

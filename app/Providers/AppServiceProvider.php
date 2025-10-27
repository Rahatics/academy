<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use App\Models\Subject;
use App\Observers\SubjectObserver;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // Set the public path to the root directory
        $this->app->bind('path.public', function() {
            return base_path();
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Register a Blade directive for formatting field names
        Blade::directive('formatFieldName', function ($expression) {
            return "<?php echo format_field_name($expression); ?>";
        });

        // Register the Subject observer
        Subject::observe(SubjectObserver::class);
    }
}

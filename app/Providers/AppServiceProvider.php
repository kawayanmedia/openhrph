<?php

namespace App\Providers;

use App\Events\Workflow\WorkflowInstanceDecided;
use App\Events\Workflow\WorkflowTaskAssigned;
use App\Imports\OpenHrWorkbook;
use App\Imports\Workbook\WorkbookDefinition;
use App\Jurisdictions\Philippines\Government\Legacy\EloquentPdsRepository;
use App\Jurisdictions\Philippines\Government\Legacy\EloquentPdsStore;
use App\Jurisdictions\Philippines\Government\Legacy\LegacyLeaveStore;
use App\Jurisdictions\Philippines\Government\Legacy\TimesheetDtrStore;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Leave;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Models\PayrollDetail;
use App\Models\PayrollGroup;
use App\Models\TimesheetRequest;
use App\Models\User;
use App\Observers\CompanyObserver;
use App\Observers\EmployeeObserver;
use App\Observers\HolidayObserver;
use App\Observers\LeaveObserver;
use App\Observers\LeaveRequestObserver;
use App\Observers\PayrollDetailObserver;
use App\Observers\PayrollGroupObserver;
use App\Observers\PayrollObserver;
use App\Observers\TimesheetRequestObserver;
use App\Sectors\SectorManager;
use App\Services\Documents\Listeners\RecordDocumentVersion;
use App\Services\FaceRecognition\FaceRecognitionManager;
use App\Services\Payroll\Engine\EngineManager;
use App\Services\Payroll\Engine\GoPayrollEngine;
use App\Services\Workflow\Listeners\SendWorkflowDecisionNotification;
use App\Services\Workflow\Listeners\SendWorkflowTaskNotification;
use App\Support\Features\ModuleAccess;
use App\Support\Features\ModuleFlags;
use Illuminate\Database\Eloquent\Factories\Factory as FactoryNameResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use KawayanMedia\DtrPdf\Contract\DtrStoreInterface;
use KawayanMedia\LeaveForms\Contract\LeaveStoreInterface;
use KawayanMedia\Pds\Contract\PdsRepositoryInterface;
use KawayanMedia\Pds\Contract\PdsStoreInterface;
use Laravel\Pennant\Feature;
use Lorisleiva\Actions\Facades\Actions;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Actions::registerCommands();

        $this->app->singleton(EngineManager::class);
        $this->app->singleton(GoPayrollEngine::class, function () {
            return new GoPayrollEngine;
        });

        // Scoped, not singleton: Octane keeps the worker alive across requests.
        $this->app->scoped(SectorManager::class);
        $this->app->scoped(ModuleFlags::class);
        $this->app->scoped(ModuleAccess::class);
        $this->app->scoped(FaceRecognitionManager::class);

        $this->app->bind(WorkbookDefinition::class, OpenHrWorkbook::class);

        // The Kawayan Media packages are framework-agnostic, so the host binds
        // their storage seams to the application tables. Scoped, not singleton,
        // because the stores resolve the tenant from the request context.
        $this->app->scoped(LeaveStoreInterface::class, LegacyLeaveStore::class);
        $this->app->scoped(DtrStoreInterface::class, TimesheetDtrStore::class);
        $this->app->scoped(PdsStoreInterface::class, EloquentPdsStore::class);
        $this->app->scoped(PdsRepositoryInterface::class, EloquentPdsRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Factories live flat in database/factories, so nested model namespaces
        // (App\Jurisdictions\Philippines\Government\Models\*, App\Services\...) resolve by class basename.
        FactoryNameResolver::guessFactoryNamesUsing(
            fn (string $modelName): string => 'Database\\Factories\\' . class_basename($modelName) . 'Factory'
        );

        // if ($this->app->environment('production') || $this->app->environment('staging')) {
        //     URL::forceScheme('https');
        // }

        // Model observers
        PayrollGroup::observe(PayrollGroupObserver::class);

        // Model::preventLazyLoading(
        //     ! $this->app->isProduction()
        // );

        Employee::observe(EmployeeObserver::class);
        LeaveRequest::observe(LeaveRequestObserver::class);
        TimesheetRequest::observe(TimesheetRequestObserver::class);
        Leave::observe(LeaveObserver::class);
        Holiday::observe(HolidayObserver::class);
        PayrollDetail::observe(PayrollDetailObserver::class);
        Payroll::observe(PayrollObserver::class);
        Company::observe(CompanyObserver::class);

        Event::listen(WorkflowTaskAssigned::class, SendWorkflowTaskNotification::class);
        Event::listen(WorkflowInstanceDecided::class, SendWorkflowDecisionNotification::class);
        Event::listen(MediaHasBeenAddedEvent::class, RecordDocumentVersion::class);

        // New user can use
        // Old user not
        Feature::define('new-design', fn (User $user) => match (true) {
            $user->newUser() => true,
            $user->oldUser() => false,
            default => false,
        });

        Feature::define('employee-requests', fn (User $user) => match (true) {
            $user->newUser() => true,
            $user->oldUser() => false,
            default => false,
        });

        // Check if government

        Gate::define(config('admin.gate'), function (User $user) {
            if (config('admin.allow_all', false)) {
                return true;
            }

            if ($user->owner || $user->ownsAnyCompany()) {
                return true;
            }

            $permissions = $user->groupForTenant()?->permissions ?? [];

            foreach (config('admin.access_permissions', []) as $permission) {
                if (! empty($permissions[$permission])) {
                    return true;
                }
            }

            return false;
        });
    }
}

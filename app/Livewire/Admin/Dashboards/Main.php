<?php

namespace App\Livewire\Admin\Dashboards;

use App\Livewire\Admin\Metrics\ChangePasswordMessage;
use App\Livewire\Admin\Metrics\EmploymentType;
use App\Livewire\Admin\Metrics\HolidaysTable;
use App\Livewire\Admin\Metrics\Metric;
use App\Livewire\Admin\Metrics\MonthlyPayrollTrend;
use App\Livewire\Admin\Metrics\NewAttendanceApplications;
use App\Livewire\Admin\Metrics\NewLeaveApplications;
use App\Livewire\Admin\Metrics\NewOvertimeApplications;
use App\Livewire\Admin\Metrics\NewPayroll;
use App\Livewire\Admin\Metrics\NewScheduleApplications;
use App\Livewire\Admin\Metrics\TotalDepartments;
use App\Livewire\Admin\Metrics\TotalEmployees;
use App\Livewire\Admin\Metrics\TotalOffices;
use App\Livewire\Admin\Metrics\TotalUsers;
use App\Livewire\Admin\Support\Navigation;
use App\Services\Payroll\PayrollReadiness;
use App\Support\Features\ModuleAccess;
use App\Support\Features\ModuleFlags;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Main extends Component
{
    public function render()
    {
        $metrics = array_values(array_filter(
            $this->metrics(),
            fn (Metric $metric): bool => $this->metricIsVisible($metric),
        ));

        return view('livewire.admin.dashboard', [
            'metrics' => $metrics,
            'readiness' => app(PayrollReadiness::class)->summary(),
            'modulesConfigured' => app(ModuleFlags::class)->configured(),
        ])->layout('layouts.admin')->title('Dashboard');
    }

    /**
     * The dashboard cards, before module and permission filtering.
     *
     * @return array<int, Metric>
     */
    protected function metrics(): array
    {
        return [
            new TotalEmployees,
            new TotalOffices,
            new TotalDepartments,
            new TotalUsers,
            new NewAttendanceApplications,
            new NewLeaveApplications,
            new NewOvertimeApplications,
            new NewScheduleApplications,
            new NewPayroll,
            new MonthlyPayrollTrend,
            new EmploymentType,
            new HolidaysTable,
            new ChangePasswordMessage,
        ];
    }

    /**
     * A card is visible only when its module is enabled for the installation
     * and for the user's group, and the required permission is granted.
     */
    public function metricIsVisible(Metric $metric): bool
    {
        $user = Auth::user();

        if (($module = $metric->module()) !== null && ! app(ModuleAccess::class)->allows($user, $module)) {
            return false;
        }

        if (($permission = $metric->permission()) !== null && ! Navigation::allowsPermission($permission)) {
            return false;
        }

        return true;
    }
}

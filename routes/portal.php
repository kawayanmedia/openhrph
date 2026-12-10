<?php

use App\Http\Controllers\Face\ChallengeController as FaceChallengeController;
use App\Http\Controllers\Portal\CertificateDownloadController;
use App\Http\Controllers\Portal\DocumentDownloadController;
use App\Http\Controllers\Portal\FaceEnrollmentController;
use App\Http\Controllers\Portal\FacePunchController;
use App\Http\Controllers\Portal\PayslipDownloadController;
use App\Http\Controllers\Portal\PushSubscriptionController;
use App\Livewire\Portal\Attendance\AttendanceCreate;
use App\Livewire\Portal\Attendance\AttendanceIndex;
use App\Livewire\Portal\Attendance\AttendanceReport;
use App\Livewire\Portal\Certificates;
use App\Livewire\Portal\Dashboard;
use App\Livewire\Portal\Documents;
use App\Livewire\Portal\FaceEnrollment;
use App\Livewire\Portal\Leaves\ApplicantCreate;
use App\Livewire\Portal\Leaves\JobIndex;
use App\Livewire\Portal\Leaves\JobSuccess;
use App\Livewire\Portal\Leaves\LeaveCreate;
use App\Livewire\Portal\Leaves\LeaveIndex;
use App\Livewire\Portal\Login;
use App\Livewire\Portal\OfficialBusiness\OfficialBusinessCreate;
use App\Livewire\Portal\OfficialBusiness\OfficialBusinessIndex;
use App\Livewire\Portal\Overtimes\OvertimeCreate;
use App\Livewire\Portal\Overtimes\OvertimeIndex;
use App\Livewire\Portal\Payroll\Compensation;
use App\Livewire\Portal\Payroll\Contributions;
use App\Livewire\Portal\Payroll\Loans;
use App\Livewire\Portal\Payroll\Payslips;
use App\Livewire\Portal\Performance;
use App\Livewire\Portal\Profile;
use App\Livewire\Portal\Requirements;
use App\Livewire\Portal\Schedules\ScheduleAdjustmentCreate;
use App\Livewire\Portal\Schedules\ScheduleAdjustmentIndex;
use App\Livewire\Portal\Schedules\ScheduleCreate;
use App\Livewire\Portal\Schedules\ScheduleIndex;
use App\Livewire\Portal\Timesheets\TimesheetPunch;
use App\Livewire\Portal\Training;
use App\Livewire\Portal\Undertimes\UndertimeCreate;
use App\Livewire\Portal\Undertimes\UndertimeIndex;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('portal/login', Login::class)->name('portal.login');

Route::get('job-vacancies', JobIndex::class)->middleware('module:recruitment')->name('portal.jobs');
Route::get('job-success', JobSuccess::class)->middleware('module:recruitment')->name('portal.jobs.success');
Route::get('job-vacancies/{id}/apply', ApplicantCreate::class)->middleware('module:recruitment')->name('portal.job.apply');

Route::middleware('auth:portal')->prefix('portal')->group(function () {

    Route::get('/', function () {
        return redirect()->route('portal.dashboard');
    });

    Route::get('dashboard', Dashboard::class)->name('portal.dashboard');
    Route::get('leaves', LeaveIndex::class)->name('portal.leaves');
    Route::get('leaves/create', LeaveCreate::class)->name('portal.leaves.create');

    Route::get('attendance', AttendanceIndex::class)->name('portal.attendance');
    Route::get('attendance/create', AttendanceCreate::class)->name('portal.attendance.create');

    Route::get('timesheet', TimesheetPunch::class)->name('portal.timesheet');

    Route::get('face', FaceEnrollment::class)->name('portal.face');
    Route::post('face/challenge', [FaceChallengeController::class, 'portal'])
        ->middleware('throttle:' . config('face-recognition.throttle.challenge'))
        ->name('portal.face.challenge');
    Route::post('face/enrollment', FaceEnrollmentController::class)
        ->middleware('throttle:' . config('face-recognition.throttle.scan'))
        ->name('portal.face.enroll');
    Route::post('timesheet/face-punch', FacePunchController::class)
        ->middleware('throttle:' . config('face-recognition.throttle.scan'))
        ->name('portal.timesheet.face-punch');

    Route::get('schedules', ScheduleIndex::class)->name('portal.schedules');
    Route::get('schedules/create', ScheduleCreate::class)->name('portal.schedules.create');

    Route::get('schedule-adjustments', ScheduleAdjustmentIndex::class)->name('portal.schedulesadjustment');
    Route::get('schedule-adjustments/create', ScheduleAdjustmentCreate::class)->name('portal.schedulesadjustment.create');

    Route::get('overtimes', OvertimeIndex::class)->name('portal.overtimes');
    Route::get('overtimes/create', OvertimeCreate::class)->name('portal.overtimes.create');

    Route::get('undertimes', UndertimeIndex::class)->name('portal.undertimes');
    Route::get('undertimes/create', UndertimeCreate::class)->name('portal.undertimes.create');

    Route::get('officialbusiness', OfficialBusinessIndex::class)->name('portal.officialbusiness');
    Route::get('officialbusiness/create', OfficialBusinessCreate::class)->name('portal.officialbusiness.create');

    Route::get('attendance/report', AttendanceReport::class)->name('portal.atendance.report');

    Route::get('performance', Performance::class)->middleware('module:performance')->name('portal.performance');
    Route::get('training', Training::class)->middleware('module:learning')->name('portal.training');
    Route::get('documents', Documents::class)->name('portal.documents');
    Route::get('documents/{document}/download', DocumentDownloadController::class)
        ->name('portal.documents.download');

    Route::get('payslips', Payslips::class)->name('portal.payslips');
    Route::get('payslips/{payrollDetail}/download', PayslipDownloadController::class)
        ->name('portal.payslips.download');

    Route::get('compensation', Compensation::class)->name('portal.compensation');
    Route::get('contributions', Contributions::class)->name('portal.contributions');
    Route::get('loans', Loans::class)->name('portal.loans');

    Route::get('profile', Profile::class)->name('portal.profile');
    Route::get('requirements', Requirements::class)->name('portal.requirements');

    Route::get('certificates', Certificates::class)->name('portal.certificates');
    Route::get('certificates/{certificateRequest}/download', CertificateDownloadController::class)
        ->name('portal.certificates.download');

    Route::post('push/subscriptions', [PushSubscriptionController::class, 'store'])
        ->name('portal.push.subscribe');
    Route::delete('push/subscriptions', [PushSubscriptionController::class, 'destroy'])
        ->name('portal.push.unsubscribe');

    Route::get('signout', function () {
        Auth::logout();

        return redirect()->route('portal.login');
    })->name('portal.signout');
});

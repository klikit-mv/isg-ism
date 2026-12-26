<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Enums\RecordStatus;
use App\Models\AnnualFeeYear;
use App\Services\AnnualFeeService;
use App\Support\Navigation;
use App\Support\ScoutModules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function __construct(private AnnualFeeService $fees) {}

    /**
     * The module hub. Admins who manage fees are also told which active scouts have no invoice in the latest annual fee year.
     */
    public function index(Request $request): View
    {
        $request->session()->forget('current_module');

        $user = $request->user();
        $feeYear = null;
        $uninvoiced = collect();

        if ($user->isAdmin() && $user->hasPermission(Permission::ManageFees)) {
            $feeYear = AnnualFeeYear::query()->where('status', RecordStatus::Active->value)->orderByDesc('year')->first();
            $uninvoiced = $feeYear ? $this->fees->scoutsWithoutInvoiceList($feeYear) : collect();
        }

        return view('dashboard', ['modules' => ScoutModules::cards($user), 'feeYear' => $feeYear, 'uninvoiced' => $uninvoiced]);
    }

    public function enter(Request $request, string $module): RedirectResponse|View
    {
        abort_unless(ScoutModules::canOpen($request->user(), $module), 403);

        $request->session()->put('current_module', $module);

        $definition = ScoutModules::find($module);
        $pages = Navigation::for($request->user(), $module);

        if (count($pages) <= 1) {
            return redirect()->route($definition['home']);
        }

        return view('module', ['module' => $definition, 'pages' => $pages]);
    }
}

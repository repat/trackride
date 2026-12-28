<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(): View
    {
        abort_unless(request()->user()->isCompanyAdmin(), 403, 'Audit log is available to company administrators only.');

        $events = AuditEvent::query()->latest('created_at')->paginate(50);

        return view('admin.audit.index', compact('events'));
    }
}

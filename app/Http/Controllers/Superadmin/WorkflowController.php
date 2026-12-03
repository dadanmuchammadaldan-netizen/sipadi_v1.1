<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\Workflow;
use Illuminate\Contracts\View\View;

class WorkflowController extends Controller
{
    public function index(): View
    {
        $workflows = Workflow::query()
            ->orderBy('urutan')
            ->orderBy('nama_workflow')
            ->get();

        return view('superadmin.workflow.index', [
            'workflows' => $workflows,
        ]);
    }
}

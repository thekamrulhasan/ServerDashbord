<?php

namespace App\Http\Controllers;

use App\Models\Deployment;
use App\Models\Server;
use Illuminate\Http\Request;

class DeploymentController extends Controller
{
    public function index(Request $request)
    {
        $query = Deployment::with(['server', 'user']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('project')) {
            $query->where('project_name', $request->project);
        }
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('project_name', 'like', "%{$request->search}%")
                  ->orWhere('branch', 'like', "%{$request->search}%")
                  ->orWhere('commit_hash', 'like', "%{$request->search}%");
            });
        }

        $deployments = $query->orderBy('created_at', 'desc')->paginate(15);
        $servers = Server::pluck('name', 'id');
        $projects = Deployment::distinct()->pluck('project_name');

        return view('deployments.index', compact('deployments', 'servers', 'projects'));
    }

    public function show(Deployment $deployment)
    {
        $deployment->load(['server', 'user', 'steps']);
        return view('deployments.show', compact('deployment'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'server_id' => 'required|exists:servers,id',
            'project_name' => 'required|string|max:255',
            'branch' => 'required|string|max:255',
            'commit_hash' => 'nullable|string|max:40',
            'version' => 'nullable|string|max:50',
            'description' => 'nullable|string',
        ]);

        $data['user_id'] = auth()->id();
        $data['status'] = 'pending';
        $data['started_at'] = now();

        $deployment = Deployment::create($data);

        // Create default pipeline steps
        $steps = ['Checkout', 'Install Dependencies', 'Run Tests', 'Build', 'Deploy', 'Health Check'];
        foreach ($steps as $idx => $stepName) {
            $deployment->steps()->create([
                'name' => $stepName,
                'status' => 'pending',
                'order' => $idx + 1,
            ]);
        }

        return redirect()->route('deployments.show', $deployment)
            ->with('success', 'Deployment created successfully.');
    }

    public function destroy(Deployment $deployment)
    {
        $deployment->delete();
        return redirect()->route('deployments.index')
            ->with('success', 'Deployment deleted successfully.');
    }
}

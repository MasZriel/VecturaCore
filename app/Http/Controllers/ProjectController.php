<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Project;
use App\Models\Tasks;
use App\Models\User;
use Illuminate\Http\Request;

class ProjectController extends Controller
{

    public function index(Request $request)
    {
        $user = $request->user();

        $projects = Project::with('createdBy')
            ->when(!$user->hasRole('admin') && !$user->hasRole('project_manager') && !$user->hasRole('auditor'), function($query) use  ($user){
                $query->where('created_by', $user->id)
                ->orWhereHas('tasks.assignedUsers', function($query) use ($user){
                    $query->where('users.id', $user->id);
                });
            })->when($request->serach, function($query, $search){
                $query->where('project_name', 'like', "%{$search}%");
            })->when($request->selectedStatus, function($query, $selectedStatus){
                $query->where('status', $selectedStatus);
            })->get();

        return Inertia::render('Manager/Project/Index', [
            'projects' => $projects,
            'filters' => $request->only('search', 'selectedStatus'),
        ]);
    }

    public function create()
    {
        return Inertia::render('Manager/Project/Create');
    }


    public function store(Request $request)
    {

        $user = auth()->user();

        $validate = $request->validate([
            'project_name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
        ]);

        Project::create([
            'project_name' => $validate['project_name'],
            'description' => $validate['description'],
            'start_date' => $validate['start_date'],
            'end_date' => $validate['end_date'],
            'status' => 'draft',
            'created_by' => $user->id
        ]);

        $role = $user->hasRole('admin') ? 'admin' : 'manager';

        return redirect()->route('project.index', compact('role'))->with('success', 'Project created successfully.');
    }

    public function edit(string $role, Project $project)
    {
        $project = Project::with('createdBy')->findOrFail($project->id);
        return Inertia::render('Manager/Project/Edit', [
            'project' => $project
        ]);
    }

    public function update(string $role, Project $project, Request $request)
    {
        $user = auth()->user();
        $role = $user->hasRole('admin') ? 'admin' : 'manager';

        $validate = $request->validate([
            'project_name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date|after:start_date',
            'status' => 'sometimes|in:draft,active,on_hold,completed,archived',
        ]);


        $project->update($validate);
        return redirect()->route('project.index', compact('role'))->with('success', 'Project updated successfully.');
    }

    public function show(string $role, Project $project)
    {
        $project->load('createdBy.activeRoles', 'tasks.assignedUsers.activeRoles');
        $memberId = $project->tasks->flatMap(fn ($tasks) =>$tasks->assignedUsers->pluck('id'))->unique();

        return Inertia::render('Manager/Project/Show', [
            'project' => $project,
            'users' => User::whereDoesntHave('activeRoles', function($query){
                $query->where('role_name', 'admin');
            })->whereNotIn('id', $memberId->toArray())->select('id', 'username', 'full_name')->get(),
        ]);
    }


    public function destroy(string $role, Project $project)
    {
        $user = auth()->user();
        $role = $user->hasRole('admin') ? 'admin' : 'manager';

        try {
            if ($project->tasks()->exists() || $project->status === 'active') {
                return redirect()->route('project.index', compact('role'))->with('error', 'Project has tasks, cannot delete.');
            }
            $project->delete();
            return redirect()->route('project.index', compact('role'))->with('success', 'Project deleted successfully.');
        } catch (\Exception $e) {
            return redirect()->route('project.index', compact('role'))->with('error', 'Project has tasks, cannot delete.');
        }
    }
}

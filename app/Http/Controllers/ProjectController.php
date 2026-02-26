<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{

    public function index(){

        $projects = Project::with('createdBy')->get();

        return Inertia::render('Manager/Project/Index', [
            'projects' => $projects,
        ]);
    }

    public function create(){
        return Inertia::render('Manager/Project/Create');
    }


    public function store(Request $request){

        $user = auth()->user();

        $validate = $request->validate([
            'project_name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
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

    public function edit(string $role, Project $project){
        $project = Project::with('createdBy')->findOrFail($project->id);
        return Inertia::render('Manager/Project/Edit', [
            'project' => $project
        ]);
    }

    public function update(string $role, Project $project,Request $request){
        $user = auth()->user();

        $validate = $request->validate([
            'project_name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'start_date' => 'sometimes|date',
            'end_date' => 'sometimes|date',
            'status' => 'sometimes|in:draft,active,on_hold,completed,archived',
        ]);


        $project->update($validate);
        $role = $user->hasRole('admin') ? 'admin' : 'manager';
        return redirect()->route('project.index', compact('role'))->with('success', 'Project updated successfully.');

    }

    public function show(string $role, Project $project){
        $project = Project::with('createdBy')->findOrFail($project->id);
        return Inertia::render('Manager/Project/Show', [
            'project' => $project
        ]);
    }


    public function destroy(string $role, Project $project){
        $user = auth()->user();

        $project->delete();
        $role = $user->hasRole('admin') ? 'admin' : 'manager';
        return redirect()->route('project.index', compact('role'))->with('success', 'Project deleted successfully.');
    }

}

<?php

namespace App\Observers;

use App\Models\Project;
use Illuminate\Support\Facades\App;

class ProjectObserver
{
    public function created(Project $project): void
    {
        App::make('system_logger')->log(
            'create',
            'Project',
            $project->id,
            "Created new project: {$project->project_name} ({$project->project_code})",
            null,
            $project->toArray()
        );
    }

    public function updated(Project $project): void
    {
        App::make('system_logger')->log(
            'update',
            'Project',
            $project->id,
            "Updated project: {$project->project_name}",
            $project->getOriginal(),
            $project->getChanges()
        );
    }

    public function deleted(Project $project): void
    {
        App::make('system_logger')->log(
            'delete',
            'Project',
            $project->id,
            "Deleted project: {$project->project_name}",
            $project->toArray(),
            null
        );
    }
}

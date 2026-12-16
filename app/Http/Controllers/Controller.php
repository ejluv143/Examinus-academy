<?php

namespace App\Http\Controllers;

use App\Models\Team;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

abstract class Controller
{
    use AuthorizesRequests;

    /**
     * The review comments as one downloaded PDF. Each section is one file's comments:
     * ['document' => Document, 'version' => DocumentVersion, 'comments' => Collection].
     */
    protected function commentsPdf(Team $team, Collection $sections, string $scope, string $fileLabel, ?Collection $defenses = null): Response
    {
        $project = $team->project;

        return Pdf::setOption(['enable_remote' => false, 'enable_php' => false, 'default_font' => 'DejaVu Sans'])
            ->loadView('pdf.review-comments', [
                'team' => $team,
                'project' => $project,
                'sections' => $sections,
                'scope' => $scope,
                'defenses' => $defenses ?? collect(),
            ])->setPaper('a4')
            ->download(Str::slug('comments '.$fileLabel.' '.$team->alias).'.pdf');
    }
}

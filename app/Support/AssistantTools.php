<?php

namespace App\Support;

/** The student research assistant's tools: key => [title, icon, group (null = stands alone), what it does]. */
class AssistantTools
{
    /** The tools that have a page. The others show in the sidebar as "Soon" and cannot be opened until they are built. */
    public const LIVE = ['compass', 'scope', 'citations', 'references'];

    public const ALL = [
        'compass' => ['Research Compass', 'explore', 'Explore your topic', 'Find the angle, gaps and related work around your capstone topic.'],
        'scope' => ['Scope Check', 'crop_free', 'Explore your topic', 'Check whether your topic is too wide, too narrow or doable in one term.'],
        'citations' => ['Citation Check', 'format_quote', 'Check my sources', 'Are your in-text citations matched to your reference list and formatted correctly?'],
        'references' => ['Reference Watch', 'verified', 'Check my sources', 'Verify that each reference is real, current and still reachable.'],
        'chapters' => ['Chapter Audit', 'manage_search', 'Audit my chapters', 'Find the weak spots in each chapter before your panel does.'],
        'blindspots' => ['Blind Spots', 'visibility_off', 'Audit my chapters', 'What a reader would ask that your chapters never answer.'],
        'findsources' => ['Find Sources', 'travel_explore', 'Audit my chapters', 'Suggest where to look for sources that back up your weak claims.'],
        'argumentmap' => ['Argument Map', 'hub', 'Find contradictions', 'See how your claims connect, and where one chapter pulls against another.'],
        'defensepractice' => ['Defense Practice', 'record_voice_over', 'Practice my defense', 'Questions a panel could ask, drawn from your own pages.'],
    ];
}

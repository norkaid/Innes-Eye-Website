<?php

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Models\TeamMember;
use App\Services\AuditLogger;
use App\Services\ImageUploader;

/** Practitioner and team profiles shown on the About page. */
class TeamMemberController
{
    public function __construct(private ImageUploader $images, private AuditLogger $audit) {}

    public function index(): string
    {
        return view('admin/team/index', ['members' => TeamMember::query()->ordered()->get()]);
    }

    public function create(): string
    {
        return view('admin/team/form', ['member' => new TeamMember(['is_published' => false])]);
    }

    public function store(Request $request): Response
    {
        $member = new TeamMember($this->validated($request));
        $member->image_path = $this->images->fromRequest($request, null, 'team');
        $member->save();
        $this->audit->log('team_member.created', $member, ['name' => $member->name]);

        return redirect_route('admin.team.index')->with('success', "Profile for {$member->name} created.");
    }

    public function edit(Request $request, string $team): string
    {
        return view('admin/team/form', ['member' => TeamMember::findOrFail($team)]);
    }

    public function update(Request $request, string $team): Response
    {
        $team = TeamMember::findOrFail($team);
        $team->fill($this->validated($request, $team));
        $team->image_path = $this->images->fromRequest($request, $team->image_path, 'team');
        $team->save();
        $this->audit->log('team_member.updated', $team, ['name' => $team->name, 'published' => $team->is_published]);

        return redirect_route('admin.team.index')->with('success', "Profile for {$team->name} saved.");
    }

    public function destroy(Request $request, string $team): Response
    {
        $team = TeamMember::findOrFail($team);
        $team->delete();
        $this->audit->log('team_member.deleted', $team, ['name' => $team->name]);

        return redirect_route('admin.team.index')->with('success', "Profile for {$team->name} deleted.");
    }

    private function validated(Request $request, ?TeamMember $member = null): array
    {
        $data = validate($request, [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:170', 'alpha_dash', 'unique:team_members,slug,'.($member?->id ?? 'NULL')],
            'job_title' => ['nullable', 'string', 'max:150'],
            'qualifications' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'is_published' => ['boolean'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            ...ImageUploader::fieldRules(),
        ], ImageUploader::uploadMessages($request, 'image'));
        unset($data['image'], $data['image_media_id'], $data['remove_image']);
        $data['is_published'] = $request->boolean('is_published');
        $data['display_order'] ??= 0;

        return $data;
    }
}

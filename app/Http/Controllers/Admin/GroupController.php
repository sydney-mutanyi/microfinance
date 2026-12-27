<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Group;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    public function index()
    {
        return view('admin.setup.index', [
            'title' => 'Client Groups',
            'singular' => 'group',
            'routes' => 'groups',
            'items' => Group::withCount('clients as used_count')->orderBy('name')->get(),
            'usedBy' => 'Clients',
            'hasDescription' => true,
        ]);
    }

    public function store(Request $request)
    {
        Group::create($this->validated($request));

        return redirect()->route('groups.index')->with('success', 'Group added.');
    }

    public function update(Request $request, Group $group)
    {
        $group->update($this->validated($request, $group));

        return redirect()->route('groups.index')->with('success', 'Group updated.');
    }

    public function destroy(Group $group)
    {
        if ($group->clients()->exists()) {
            return redirect()->route('groups.index')->with('error', "\"{$group->name}\" still has clients, so it cannot be deleted.");
        }

        $group->delete();

        return redirect()->route('groups.index')->with('success', 'Group deleted.');
    }

    private function validated(Request $request, ?Group $group = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('groups')->ignore($group?->id)],
            'description' => 'nullable|string|max:255',
        ]);
    }
}

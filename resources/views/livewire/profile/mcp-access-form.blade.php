<?php

use App\Models\McpToken;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = 'My Claude';
    public ?string $plain = null;

    public function create(): void
    {
        $this->validate(['name' => ['required', 'string', 'max:60']]);

        if (McpToken::where('user_id', Auth::id())->count() >= 5) {
            $this->addError('name', 'You can have at most 5 tokens. Revoke one first.');

            return;
        }

        [, $this->plain] = McpToken::issue(Auth::user(), $this->name);
        $this->reset('name');
    }

    public function revoke(string $id): void
    {
        McpToken::where('user_id', Auth::id())->whereKey($id)->delete();
        $this->plain = null;
    }
}; ?>

<section>
    @php $tokens = \App\Models\McpToken::where('user_id', auth()->id())->latest()->get(); @endphp
    <p class="font-body-sm text-body-sm text-secondary">Let your own Claude (Desktop or Code) read the manuscripts of your teams and, when you ask it to, post review comments for you. It sees only the teams you advise or sit on the panel of, and every comment is recorded under your name.</p>

    @if ($plain)
        <div class="mt-space-md rounded-xl bg-amber-50 p-space-md ring-1 ring-amber-200">
            <p class="font-label-md text-label-md font-semibold text-amber-900">Copy your token now. It is shown only once.</p>
            <input readonly value="{{ $plain }}" onclick="this.select()" class="mt-space-xs w-full rounded-lg border-0 bg-white px-3 py-2 font-data-tabular text-data-tabular text-slate-900 ring-1 ring-amber-300">
            @php
                $args = ['compose', '--project-directory', '/path/to/Examinus-academy', 'exec', '-T', '-e', 'EXAMINUS_MCP_TOKEN='.$plain, 'app', 'php', 'artisan', 'mcp:start', 'examinus'];
                $json = json_encode(['mcpServers' => ['examinus' => ['command' => 'docker', 'args' => $args]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                $toml = "[mcp_servers.examinus]\ncommand = \"docker\"\nargs = ".json_encode($args, JSON_UNESCAPED_SLASHES);
            @endphp
            <div x-data="{ tab: 'claude' }" class="mt-space-sm">
                <p class="font-body-sm text-body-sm text-amber-900">Pick your assistant, add the snippet to its config, and replace <code>/path/to/Examinus-academy</code> with the folder where Examinus runs.</p>
                <div class="mt-space-xs flex gap-1" role="tablist">
                    @foreach (['claude' => 'Claude', 'gemini' => 'Gemini CLI', 'openai' => 'OpenAI Codex'] as $k => $label)
                        <button type="button" role="tab" @click="tab = '{{ $k }}'" :aria-selected="tab === '{{ $k }}'" :class="tab === '{{ $k }}' ? 'bg-amber-200 text-amber-950' : 'text-amber-900 hover:bg-amber-100'" class="rounded-lg px-3 py-1 font-label-md text-label-md">{{ $label }}</button>
                    @endforeach
                </div>
                <div x-show="tab === 'claude'" class="mt-space-xs"><p class="font-body-sm text-body-sm text-amber-900">Claude Desktop: add to <code>claude_desktop_config.json</code>. Claude Code: run <code>claude mcp add</code> with the same command.</p><pre class="mt-1 overflow-x-auto rounded-lg bg-slate-900 p-space-sm font-data-tabular text-data-tabular text-slate-100">{{ $json }}</pre></div>
                <div x-show="tab === 'gemini'" x-cloak class="mt-space-xs"><p class="font-body-sm text-body-sm text-amber-900">Gemini CLI: add to <code>~/.gemini/settings.json</code>.</p><pre class="mt-1 overflow-x-auto rounded-lg bg-slate-900 p-space-sm font-data-tabular text-data-tabular text-slate-100">{{ $json }}</pre></div>
                <div x-show="tab === 'openai'" x-cloak class="mt-space-xs"><p class="font-body-sm text-body-sm text-amber-900">OpenAI Codex CLI: add to <code>~/.codex/config.toml</code>.</p><pre class="mt-1 overflow-x-auto rounded-lg bg-slate-900 p-space-sm font-data-tabular text-data-tabular text-slate-100">{{ $toml }}</pre></div>
                <p class="mt-space-sm font-body-sm text-body-sm text-amber-900">The ChatGPT and Gemini websites and phone apps can't run a local connector. Use the paste option on the review page there.</p>
            </div>
        </div>
    @endif

    <form wire:submit="create" class="mt-space-md flex items-end gap-space-sm">
        <div class="flex-1">
            <label for="mcp_name" class="font-label-md text-label-md text-on-surface">Token name</label>
            <input wire:model="name" id="mcp_name" type="text" maxlength="60" class="mt-1 block w-full rounded-lg border-0 bg-surface-container-lowest px-3 py-2 font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-primary" autocomplete="off">
            @error('name')<p class="mt-1 font-body-sm text-body-sm text-rose-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="rounded-lg bg-primary px-4 py-2 font-label-md text-label-md text-on-primary hover:opacity-90">Create token</button>
    </form>

    @if ($tokens->isNotEmpty())
        <ul class="mt-space-md divide-y divide-outline-variant/40 border-y border-outline-variant/40">
            @foreach ($tokens as $t)
                <li class="flex items-center justify-between gap-space-md py-space-sm">
                    <div><div class="font-label-md text-label-md text-on-surface">{{ $t->name }} <span class="font-data-tabular text-data-tabular text-outline">…{{ $t->hint }}</span></div>
                        <div class="font-body-sm text-body-sm text-secondary">{{ $t->last_used_at ? 'Last used '.$t->last_used_at->diffForHumans() : 'Never used' }}</div></div>
                    <button type="button" @click="$dispatch('confirm-action', { title: 'Revoke this token?', text: 'Claude will stop working with it until you make a new one.', confirm: 'Revoke', icon: 'key_off', run: () => $wire.revoke({{ $t->id }}) })" class="font-label-md text-label-md text-rose-700 hover:underline">Revoke</button>
                </li>
            @endforeach
        </ul>
    @endif
</section>

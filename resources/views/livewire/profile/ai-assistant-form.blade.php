<?php

use App\Exceptions\RuleViolation;
use App\Services\AiService;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $provider = 'anthropic';
    public string $model = '';
    public string $api_key = '';
    public ?string $notice = null;
    public ?string $problem = null;

    public function mount(): void
    {
        $s = Auth::user()->aiSetting;
        $this->provider = $s?->provider ?? 'anthropic';
        $this->model = $s?->model ?? config('ai.providers.anthropic.model');
    }

    public function updatedProvider(): void
    {
        $this->model = config("ai.providers.{$this->provider}.model", '');
    }

    public function save(AiService $ai): void
    {
        $this->reset('notice', 'problem');
        try {
            $ai->save(Auth::user(), $this->provider, $this->model, $this->api_key);
            $this->reset('api_key');
            $this->notice = 'Saved. Use "Test connection" to check the key.';
        } catch (RuleViolation $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function test(AiService $ai): void
    {
        $this->reset('notice', 'problem');
        $s = Auth::user()->fresh()->aiSetting;
        if (! $s) {
            $this->problem = 'Save your connection first.';

            return;
        }
        try {
            $ai->test($s);
            $this->notice = 'Connected: '.$s->providerLabel().' accepted the key.';
        } catch (RuleViolation $e) {
            $this->problem = $e->getMessage();
        }
    }

    public function remove(AiService $ai): void
    {
        $ai->remove(Auth::user());
        $this->reset('api_key', 'notice', 'problem');
        $this->notice = 'Your AI connection was removed.';
    }
}; ?>

<section>
    @php $saved = auth()->user()->fresh()->aiSetting; @endphp
    <p class="font-body-sm text-body-sm text-secondary">Connect your own AI account. On a document review you can then ask it to draft revision comments from the manuscript. It never posts, grades or scores anything: you read, edit and post each comment yourself.</p>
    <p class="mt-space-xs font-body-sm text-body-sm text-amber-700">The manuscript text is sent to the provider you choose, under your own account and its terms. Only use it for documents you are allowed to share.</p>

    <form wire:submit="save" class="mt-space-md space-y-space-md">
        <div>
            <label for="ai_provider" class="font-label-md text-label-md text-on-surface">Provider</label>
            <select wire:model.live="provider" id="ai_provider" class="mt-1 block w-full rounded-lg border-0 bg-surface-container-lowest px-3 py-2 font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-primary">
                @foreach (config('ai.providers') as $k => $p)<option value="{{ $k }}">{{ $p['label'] }}</option>@endforeach
            </select>
        </div>
        <div>
            <label for="ai_model" class="font-label-md text-label-md text-on-surface">Model</label>
            <input wire:model="model" id="ai_model" type="text" maxlength="80" class="mt-1 block w-full rounded-lg border-0 bg-surface-container-lowest px-3 py-2 font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-primary" autocomplete="off">
        </div>
        <div>
            <label for="ai_key" class="font-label-md text-label-md text-on-surface">API key</label>
            <input wire:model="api_key" id="ai_key" type="password" class="mt-1 block w-full rounded-lg border-0 bg-surface-container-lowest px-3 py-2 font-body-md text-body-md text-on-surface ring-1 ring-inset ring-outline-variant focus:ring-2 focus:ring-primary" autocomplete="off" placeholder="{{ $saved ? 'Saved ending in '.$saved->key_hint.'. Leave blank to keep it.' : 'Paste your key' }}">
            <p class="mt-1 font-body-sm text-body-sm text-outline">Stored encrypted and never shown again.</p>
        </div>

        @if ($problem)<p class="font-body-sm text-body-sm text-rose-600" role="alert">{{ $problem }}</p>@endif
        @if ($notice)<p class="font-body-sm text-body-sm text-emerald-700" role="status">{{ $notice }}</p>@endif

        <div class="flex flex-wrap items-center gap-space-sm">
            <button type="submit" class="rounded-lg bg-primary px-4 py-2 font-label-md text-label-md text-on-primary hover:opacity-90">Save connection</button>
            @if ($saved)
                <button type="button" wire:click="test" wire:loading.attr="disabled" class="rounded-lg px-4 py-2 font-label-md text-label-md text-secondary ring-1 ring-inset ring-outline-variant hover:bg-surface-container">Test connection</button>
                <button type="button" @click="$dispatch('confirm-action', { title: 'Remove your AI connection?', text: 'Your saved key is deleted. You can connect again at any time.', confirm: 'Remove', icon: 'link_off', run: () => $wire.remove() })" class="rounded-lg px-4 py-2 font-label-md text-label-md text-rose-700 hover:bg-rose-50">Remove</button>
            @endif
        </div>
    </form>
</section>

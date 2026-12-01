<div class="mt-space-lg">
    <p class="{{ $lbl }}">Usability Test · ISO/IEC 25010 Usability (Interaction Capability)</p>
    <label class="{{ $lbl }} mt-space-xs block" for="u-system">System under test</label>
    <input id="u-system" x-model="d.system" class="{{ $in }}">
</div>

<section class="{{ $card }}">
    <h2 class="{{ $h2 }}">Participant</h2>
    <div class="mt-space-sm grid grid-cols-1 gap-space-sm md:grid-cols-2">
        <label class="{{ $lbl }}">Participant name / code<input x-model="d.participant.name" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">Date<input type="date" x-model="d.participant.date" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">Participant role
            <select x-model="d.participant.role" class="{{ $in }} mt-1"><option value="">Choose a role</option><template x-for="r in d.roles" :key="r.name"><option :value="r.name" x-text="r.name"></option></template></select>
        </label>
        <label class="{{ $lbl }}">Device / browser used<input x-model="d.participant.device" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }} md:col-span-2">Facilitator / observer<input x-model="d.participant.facilitator" class="{{ $in }} mt-1"></label>
    </div>
    <label class="{{ $lbl }} mt-space-sm block">Purpose<textarea x-model="d.purpose" rows="3" class="{{ $in }} mt-1"></textarea></label>
</section>

<div class="mt-space-lg flex items-center justify-between"><h2 class="{{ $h2 }}">Task-based usability test and observer's record</h2>
    <button type="button" class="{{ $btn }}" @click="d.roles.push({ name: 'New role', prefix: String.fromCharCode(65 + d.roles.length), tasks: [{ id: String.fromCharCode(65 + d.roles.length) + '1', scenario: '', expected: '', result: '', difficulty: '', comments: '' }] })">+ Role</button></div>
<p class="mt-1 font-body-sm text-body-sm text-secondary">Present each task scenario without explaining the steps. Mark Completed if the expected outcome is reached without help; Assisted if help was needed; Not Completed if it was not reached.</p>

<template x-for="(role, ri) in d.roles" :key="ri">
    <section class="{{ $card }}">
        <div class="flex flex-wrap items-end gap-space-sm">
            <label class="{{ $lbl }}">Task prefix<input x-model="role.prefix" maxlength="3" class="{{ $in }} mt-1 w-20 uppercase"></label>
            <label class="{{ $lbl }} min-w-48 flex-1">Role (for example Class Adviser, Administrator)<input x-model="role.name" class="{{ $in }} mt-1"></label>
            <button type="button" class="pb-1 font-label-md text-label-md text-rose-600 hover:underline" x-show="d.roles.length > 1" @click="d.roles.splice(ri, 1)">Remove role</button>
        </div>
        <div class="mt-space-sm space-y-space-sm">
            <template x-for="(t, ti) in role.tasks" :key="ti">
                <div class="rounded-lg bg-surface-container-low p-space-sm">
                    <div class="grid grid-cols-1 gap-space-xs md:grid-cols-[6rem_1fr_1fr_auto]">
                        <label class="{{ $lbl }}">Task ID<input x-model="t.id" class="{{ $in }} mt-1 bg-surface"></label>
                        <label class="{{ $lbl }}">Task scenario<textarea x-model="t.scenario" rows="2" class="{{ $in }} mt-1 bg-surface"></textarea></label>
                        <label class="{{ $lbl }}">Expected outcome<textarea x-model="t.expected" rows="2" class="{{ $in }} mt-1 bg-surface"></textarea></label>
                        <button type="button" class="self-end pb-2 text-rose-600" x-show="role.tasks.length > 1" @click="role.tasks.splice(ti, 1)" aria-label="Remove task">✕</button>
                    </div>
                    <div class="mt-space-xs flex flex-wrap items-center gap-x-space-lg gap-y-1 font-label-md text-label-md text-on-surface">
                        <fieldset class="flex flex-wrap items-center gap-space-sm"><legend class="sr-only">Task result</legend>
                            <label class="inline-flex items-center gap-1"><input type="radio" value="completed" x-model="t.result" class="text-emerald-600 focus:ring-emerald-500">Completed</label>
                            <label class="inline-flex items-center gap-1"><input type="radio" value="assisted" x-model="t.result" class="text-amber-600 focus:ring-amber-500">Assisted</label>
                            <label class="inline-flex items-center gap-1"><input type="radio" value="not_completed" x-model="t.result" class="text-rose-600 focus:ring-rose-500">Not Completed</label>
                        </fieldset>
                        <fieldset class="flex items-center gap-space-sm"><legend class="sr-only">Navigation difficulty</legend><span class="text-secondary">Navigation difficulty?</span>
                            <label class="inline-flex items-center gap-1"><input type="radio" value="yes" x-model="t.difficulty" class="text-primary focus:ring-primary">Yes</label>
                            <label class="inline-flex items-center gap-1"><input type="radio" value="no" x-model="t.difficulty" class="text-primary focus:ring-primary">No</label>
                        </fieldset>
                    </div>
                    <label class="{{ $lbl }} mt-space-xs block">Observed difficulty / comments<input x-model="t.comments" class="{{ $in }} mt-1 bg-surface"></label>
                </div>
            </template>
        </div>
        <button type="button" class="{{ $btn }} mt-space-sm" @click="role.tasks.push({ id: role.prefix + (role.tasks.length + 1), scenario: '', expected: '', result: '', difficulty: '', comments: '' })">+ Task</button>
    </section>
</template>

<section class="{{ $card }}">
    <div class="flex items-center justify-between"><h2 class="{{ $h2 }}">Post-Test Usability Feedback</h2><button type="button" class="{{ $btn }}" @click="d.statements.push({ text: '', rating: null })">+ Statement</button></div>
    <p class="mt-1 font-body-sm text-body-sm text-secondary">5 – Strongly Agree · 4 – Agree · 3 – Neutral · 2 – Disagree · 1 – Strongly Disagree</p>
    <div class="mt-space-sm overflow-x-auto">
        <table class="w-full min-w-[34rem] text-left font-body-sm text-body-sm">
            <thead class="text-secondary"><tr><th class="w-8 py-1">No.</th><th>Usability statement</th><template x-for="n in [5,4,3,2,1]" :key="n"><th class="w-9 text-center" x-text="n"></th></template><th class="w-6"></th></tr></thead>
            <tbody>
                <template x-for="(s, i) in d.statements" :key="i">
                    <tr class="border-t border-outline-variant/40 align-middle">
                        <td class="py-1" x-text="i + 1"></td>
                        <td class="py-1 pr-2"><input x-model="s.text" aria-label="Statement" class="{{ $in }}"></td>
                        <template x-for="n in [5,4,3,2,1]" :key="n"><td class="text-center"><input type="radio" :name="'u-rate-' + i" :value="n" :checked="s.rating === n" @change="s.rating = n" :aria-label="'Rating ' + n + ' for statement ' + (i + 1)" class="text-primary focus:ring-primary"></td></template>
                        <td><button type="button" class="px-1 text-rose-600" @click="d.statements.splice(i, 1)" aria-label="Remove statement">✕</button></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
    <div class="mt-space-sm rounded-lg bg-surface-container-low p-space-sm font-body-md text-body-md text-on-surface">
        <strong>Weighted mean:</strong> <span x-text="m2(mean(d.statements.map(s => s.rating)))"></span> <span class="text-secondary" x-text="mean(d.statements.map(s => s.rating)) !== null ? '· ' + reading(mean(d.statements.map(s => s.rating))) : ''"></span>
        <div class="mt-1 text-secondary">Tasks: <span x-text="usabilityTasks().completed"></span> completed (<span x-text="pct(usabilityTasks().completed, usabilityTasks().n)"></span>), <span x-text="usabilityTasks().assisted"></span> assisted (<span x-text="pct(usabilityTasks().assisted, usabilityTasks().n)"></span>), <span x-text="usabilityTasks().not_completed"></span> not completed (<span x-text="pct(usabilityTasks().not_completed, usabilityTasks().n)"></span>)</div>
    </div>
</section>

<section class="{{ $card }}">
    <h2 class="{{ $h2 }}">Participant Comments and Suggestions</h2>
    <div class="mt-space-sm grid grid-cols-1 gap-space-sm">
        <label class="{{ $lbl }}">Which part of the system was easiest for you to use?<textarea x-model="d.comments.easiest" rows="2" class="{{ $in }} mt-1"></textarea></label>
        <label class="{{ $lbl }}">Which part was difficult or confusing?<textarea x-model="d.comments.difficult" rows="2" class="{{ $in }} mt-1"></textarea></label>
        <label class="{{ $lbl }}">What changes or improvements would you suggest?<textarea x-model="d.comments.improve" rows="2" class="{{ $in }} mt-1"></textarea></label>
        <label class="{{ $lbl }}">Other comments<textarea x-model="d.comments.other" rows="2" class="{{ $in }} mt-1"></textarea></label>
        <label class="{{ $lbl }}">Facilitator / observer notes<textarea x-model="d.notes" rows="2" class="{{ $in }} mt-1"></textarea></label>
    </div>
    <div class="mt-space-sm grid grid-cols-1 gap-space-sm md:grid-cols-4">
        <label class="{{ $lbl }}">Facilitator / observer<input x-model="d.signoff.facilitator" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">Date<input type="date" x-model="d.signoff.facilitator_date" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">Participant<input x-model="d.signoff.participant" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">Date<input type="date" x-model="d.signoff.participant_date" class="{{ $in }} mt-1"></label>
    </div>
</section>

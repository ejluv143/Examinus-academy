<div class="mt-space-lg">
    <p class="{{ $lbl }}">Functional Test Case Form</p>
    <label class="{{ $lbl }} mt-space-xs block" for="f-system">System under test</label>
    <input id="f-system" x-model="d.system" class="{{ $in }}">
    <label class="{{ $lbl }} mt-space-sm block" for="f-basis">Basis of the test cases</label>
    <textarea id="f-basis" x-model="d.basis" rows="2" class="{{ $in }}"></textarea>
</div>

<section class="{{ $card }}">
    <h2 class="{{ $h2 }}">Test Session Details</h2>
    <div class="mt-space-sm grid grid-cols-1 gap-space-sm md:grid-cols-2">
        <label class="{{ $lbl }}">Test date<input type="date" x-model="d.session.test_date" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">Tester/s<input x-model="d.session.testers" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">System version / build<input x-model="d.session.version" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">System URL<input x-model="d.session.url" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">Browser and device<input x-model="d.session.browser" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">Test data source<input x-model="d.session.test_data" class="{{ $in }} mt-1"></label>
    </div>
    <fieldset class="mt-space-sm"><legend class="{{ $lbl }}">Network condition</legend>
        <div class="mt-1 flex flex-wrap gap-x-space-lg gap-y-1 font-body-md text-body-md text-on-surface">
            @foreach (['School network (wired)', 'School Wi-Fi', 'Outside internet (e.g., mobile data)'] as $n)
                <label class="inline-flex items-center gap-2"><input type="checkbox" value="{{ $n }}" x-model="d.session.network" class="rounded border-outline text-primary focus:ring-primary">{{ $n }}</label>
            @endforeach
        </div>
    </fieldset>
</section>

<section class="{{ $card }}">
    <div class="flex items-center justify-between"><h2 class="{{ $h2 }}">Actual Test Setup</h2><button type="button" class="{{ $btn }}" @click="d.setup.push({ component: '', setup: '' })">+ Row</button></div>
    <div class="mt-space-sm space-y-space-xs">
        <template x-for="(row, i) in d.setup" :key="i">
            <div class="grid grid-cols-[1fr_2fr_auto] items-start gap-space-xs">
                <input x-model="row.component" aria-label="Component" placeholder="Component" class="{{ $in }}">
                <textarea x-model="row.setup" aria-label="Setup" rows="1" placeholder="Setup" class="{{ $in }}"></textarea>
                <button type="button" class="px-2 text-rose-600" @click="d.setup.splice(i, 1)" aria-label="Remove row">✕</button>
            </div>
        </template>
    </div>
</section>

<section class="{{ $card }}">
    <h2 class="{{ $h2 }}">Summary of Functional Testing <span class="font-body-sm text-body-sm font-normal text-secondary">(worked out for you)</span></h2>
    <div class="mt-space-sm overflow-x-auto">
        <table class="w-full min-w-[34rem] text-left font-body-sm text-body-sm">
            <thead class="text-secondary"><tr><th class="py-1 pr-2">Functional module</th><th class="px-2">Planned</th><th class="px-2">Passed</th><th class="px-2">Pass rate</th><th class="px-2">Outcome</th></tr></thead>
            <tbody>
                <template x-for="m in d.modules" :key="m.code + m.name">
                    <tr class="border-t border-outline-variant/40"><td class="py-1 pr-2" x-text="m.name + ' (' + m.code + ')'"></td><td class="px-2" x-text="counts(m).planned"></td><td class="px-2" x-text="counts(m).passed"></td><td class="px-2" x-text="rate(counts(m)) + '%'"></td><td class="px-2" x-text="outcome(counts(m))"></td></tr>
                </template>
                <tr class="border-t-2 border-outline-variant font-semibold"><td class="py-1 pr-2">Total</td><td class="px-2" x-text="totals().planned"></td><td class="px-2" x-text="totals().passed"></td><td class="px-2" x-text="rate(totals()) + '%'"></td><td class="px-2" x-text="outcome(totals())"></td></tr>
            </tbody>
        </table>
    </div>
</section>

<div class="mt-space-lg flex items-center justify-between"><h2 class="{{ $h2 }}">Test Cases</h2>
    <button type="button" class="{{ $btn }}" @click="d.modules.push({ code: 'MOD' + (d.modules.length + 1), name: 'New module', cases: [{ id: 'TC-MOD' + (d.modules.length + 1) + '-01', module: '', preconditions: '', steps: '', expected: '', actual: '', status: '', notes: '' }] })">+ Module</button></div>

<template x-for="(m, mi) in d.modules" :key="mi">
    <section class="{{ $card }}">
        <div class="flex flex-wrap items-end gap-space-sm">
            <label class="{{ $lbl }}">Code<input x-model="m.code" maxlength="8" class="{{ $in }} mt-1 w-24 uppercase"></label>
            <label class="{{ $lbl }} min-w-48 flex-1">Module name<input x-model="m.name" class="{{ $in }} mt-1"></label>
            <button type="button" class="px-2 pb-1 font-label-md text-label-md text-rose-600 hover:underline" x-show="d.modules.length > 1" @click="d.modules.splice(mi, 1)">Remove module</button>
        </div>
        <div class="mt-space-sm space-y-space-sm">
            <template x-for="(c, ci) in m.cases" :key="ci">
                <div class="rounded-lg bg-surface-container-low p-space-sm">
                    <div class="flex flex-wrap items-end gap-space-sm">
                        <label class="{{ $lbl }}">Test case ID<input x-model="c.id" class="{{ $in }} mt-1 w-36 bg-surface"></label>
                        <label class="{{ $lbl }} min-w-48 flex-1">Module / function tested<input x-model="c.module" class="{{ $in }} mt-1 bg-surface"></label>
                        <fieldset class="flex items-center gap-space-sm pb-1 font-label-md text-label-md text-on-surface"><legend class="sr-only">Status</legend>
                            <label class="inline-flex items-center gap-1"><input type="radio" value="pass" x-model="c.status" class="text-emerald-600 focus:ring-emerald-500">PASS</label>
                            <label class="inline-flex items-center gap-1"><input type="radio" value="fail" x-model="c.status" class="text-rose-600 focus:ring-rose-500">FAIL</label>
                            <button type="button" class="text-secondary hover:underline" x-show="c.status" @click="c.status = ''">clear</button>
                        </fieldset>
                        <button type="button" class="pb-1 text-rose-600" x-show="m.cases.length > 1" @click="m.cases.splice(ci, 1)" aria-label="Remove test case">✕</button>
                    </div>
                    <div class="mt-space-xs grid grid-cols-1 gap-space-xs md:grid-cols-2">
                        <label class="{{ $lbl }}">Preconditions<textarea x-model="c.preconditions" rows="2" class="{{ $in }} mt-1 bg-surface"></textarea></label>
                        <label class="{{ $lbl }}">Test steps<textarea x-model="c.steps" rows="2" class="{{ $in }} mt-1 bg-surface"></textarea></label>
                        <label class="{{ $lbl }}">Expected output<textarea x-model="c.expected" rows="2" class="{{ $in }} mt-1 bg-surface"></textarea></label>
                        <label class="{{ $lbl }}">Actual output<textarea x-model="c.actual" rows="2" class="{{ $in }} mt-1 bg-surface"></textarea></label>
                    </div>
                    <label class="{{ $lbl }} mt-space-xs block">Notes / fix (add the screenshot file name for a FAIL)<input x-model="c.notes" class="{{ $in }} mt-1 bg-surface"></label>
                </div>
            </template>
        </div>
        <button type="button" class="{{ $btn }} mt-space-sm" @click="m.cases.push({ id: 'TC-' + m.code + '-' + String(m.cases.length + 1).padStart(2, '0'), module: '', preconditions: '', steps: '', expected: '', actual: '', status: '', notes: '' })">+ Test case</button>
    </section>
</template>

<section class="{{ $card }}">
    <div class="flex items-center justify-between"><h2 class="{{ $h2 }}">Unit Testing Log by Development Iteration</h2><button type="button" class="{{ $btn }}" @click="d.log.push({ component: '', i1: '', i2: '', i3: '', notes: '' })">+ Row</button></div>
    <p class="mt-1 font-body-sm text-body-sm text-secondary">Write PASS or FAIL for each iteration. Use the notes column for the problem found and the fix applied.</p>
    <div class="mt-space-sm overflow-x-auto">
        <table class="w-full min-w-[40rem] text-left font-body-sm text-body-sm">
            <thead class="text-secondary"><tr><th class="py-1 pr-2">Component / function</th><th class="px-1">Iteration 1 (Prototype)</th><th class="px-1">Iteration 2 (Refinement)</th><th class="px-1">Iteration 3 (Final)</th><th class="px-1">Notes / fixes applied</th><th></th></tr></thead>
            <tbody>
                <template x-for="(r, i) in d.log" :key="i">
                    <tr class="align-top"><td class="py-1 pr-1"><input x-model="r.component" aria-label="Component" class="{{ $in }}"></td>
                        @foreach (['i1', 'i2', 'i3'] as $k)
                            <td class="px-1 py-1"><select x-model="r.{{ $k }}" aria-label="Iteration result" class="{{ $in }}"><option value=""></option><option value="PASS">PASS</option><option value="FAIL">FAIL</option></select></td>
                        @endforeach
                        <td class="px-1 py-1"><input x-model="r.notes" aria-label="Notes" class="{{ $in }}"></td>
                        <td class="py-1"><button type="button" class="px-2 text-rose-600" @click="d.log.splice(i, 1)" aria-label="Remove row">✕</button></td></tr>
                </template>
            </tbody>
        </table>
    </div>
</section>

<section class="{{ $card }}">
    <h2 class="{{ $h2 }}">Sign-Off</h2>
    <div class="mt-space-sm space-y-space-xs">
        <template x-for="(s, i) in d.signoff" :key="i">
            <div class="grid grid-cols-1 gap-space-xs md:grid-cols-[1.2fr_1.5fr_1fr_auto]">
                <input x-model="s.role" aria-label="Role" class="{{ $in }}"><input x-model="s.name" aria-label="Name" placeholder="Name" class="{{ $in }}"><input type="date" x-model="s.date" aria-label="Date" class="{{ $in }}">
                <button type="button" class="px-2 text-rose-600" @click="d.signoff.splice(i, 1)" aria-label="Remove row">✕</button>
            </div>
        </template>
        <button type="button" class="{{ $btn }}" @click="d.signoff.push({ role: '', name: '', date: '' })">+ Row</button>
    </div>
    <p class="mt-space-sm font-body-sm text-body-sm text-secondary">Signatures are added on the printed copy.</p>
</section>

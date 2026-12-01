<div class="mt-space-lg">
    <p class="{{ $lbl }}">Appendix E · Research Instruments</p>
    <label class="{{ $lbl }} mt-space-xs block" for="r-system">System under study</label>
    <input id="r-system" x-model="d.system" class="{{ $in }}">
</div>

<div role="tablist" aria-label="Instruments" class="mt-space-lg flex flex-wrap gap-space-xs">
    @foreach (['e1' => 'E.1 ISO/IEC 25010 questionnaire', 'e2' => 'E.2 Operational effectiveness', 'e3' => 'E.3 Transparency (Part A)', 'e4' => 'E.4 Audit trail (Part B)'] as $k => $label)
        <button type="button" role="tab" :aria-selected="tab === '{{ $k }}'" @click="tab = '{{ $k }}'" class="rounded-full px-space-md py-space-xs font-label-md text-label-md font-semibold" :class="tab === '{{ $k }}' ? 'bg-primary text-on-primary' : 'bg-surface-container text-on-surface hover:bg-surface-container-high'">{{ $label }}</button>
    @endforeach
</div>

{{-- E.1 and E.3: the same shape, a questionnaire in groups. --}}
@foreach (['e1' => ['E.1 ISO/IEC 25010 Software Quality Evaluation Questionnaire', 'Evaluate the developed system based on the functions you have tested.'], 'e3' => ['E.3 Transparency and Accountability Evaluation Tool, Part A: Questionnaire', 'Check the column that best describes your agreement with each statement about the system.']] as $k => [$heading, $help])
    <section class="{{ $card }}" x-show="tab === '{{ $k }}'" x-cloak role="tabpanel">
        <h2 class="{{ $h2 }}">{{ $heading }}</h2>
        <p class="mt-1 font-body-sm text-body-sm text-secondary">{{ $help }} 5 – Strongly Agree · 4 – Agree · 3 – Neutral · 2 – Disagree · 1 – Strongly Disagree</p>
        <div class="mt-space-sm grid grid-cols-1 gap-space-sm md:grid-cols-3">
            <label class="{{ $lbl }}">Respondent<input x-model="d.{{ $k }}.respondent" class="{{ $in }} mt-1"></label>
            <label class="{{ $lbl }}">Role (for example IT Expert, adviser)<input x-model="d.{{ $k }}.role" class="{{ $in }} mt-1"></label>
            <label class="{{ $lbl }}">Date<input type="date" x-model="d.{{ $k }}.date" class="{{ $in }} mt-1"></label>
        </div>

        <template x-for="(g, gi) in d.{{ $k }}.groups" :key="gi">
            <div class="mt-space-md">
                <div class="flex flex-wrap items-center gap-space-sm">
                    <input x-model="g.name" aria-label="Group name" class="{{ $in }} min-w-48 flex-1 font-semibold">
                    <span class="font-label-sm text-label-sm text-secondary" x-text="'Mean ' + m2(mean(g.statements.map(s => s.rating)))"></span>
                    <button type="button" class="font-label-md text-label-md text-rose-600 hover:underline" @click="d.{{ $k }}.groups.splice(gi, 1)">Remove group</button>
                </div>
                <div class="mt-space-xs overflow-x-auto">
                    <table class="w-full min-w-[34rem] text-left font-body-sm text-body-sm">
                        <thead class="text-secondary"><tr><th class="w-8 py-1">No.</th><th>Statement</th><template x-for="n in [5,4,3,2,1]" :key="n"><th class="w-9 text-center" x-text="n"></th></template><th class="w-6"></th></tr></thead>
                        <tbody>
                            <template x-for="(s, si) in g.statements" :key="si">
                                <tr class="border-t border-outline-variant/40">
                                    <td class="py-1" x-text="si + 1"></td>
                                    <td class="py-1 pr-2"><input x-model="s.text" aria-label="Statement" class="{{ $in }}"></td>
                                    <template x-for="n in [5,4,3,2,1]" :key="n"><td class="text-center"><input type="radio" :name="'{{ $k }}-' + gi + '-' + si" :value="n" :checked="s.rating === n" @change="s.rating = n" :aria-label="'Rating ' + n" class="text-primary focus:ring-primary"></td></template>
                                    <td><button type="button" class="px-1 text-rose-600" @click="g.statements.splice(si, 1)" aria-label="Remove statement">✕</button></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <button type="button" class="{{ $btn }} mt-space-xs" @click="g.statements.push({ text: '', rating: null })">+ Statement</button>
            </div>
        </template>

        <div class="mt-space-md flex flex-wrap items-center gap-space-sm">
            <button type="button" class="{{ $btn }}" @click="d.{{ $k }}.groups.push({ name: 'New group', statements: [{ text: '', rating: null }] })">+ Group</button>
            @if ($k === 'e1')
                <label class="{{ $lbl }} flex items-center gap-2">Add an ISO/IEC 25010 characteristic
                    <select class="{{ $in }} w-auto" @change="addIso($event.target.value); $event.target.value = ''"><option value="">Choose…</option><template x-for="name in Object.keys(isoExtra)" :key="name"><option :value="name" x-text="name"></option></template></select>
                </label>
            @endif
        </div>
        <div class="mt-space-md rounded-lg bg-surface-container-low p-space-sm font-body-md text-body-md text-on-surface"><strong>Overall mean:</strong> <span x-text="m2(mean(ratings(d.{{ $k }}.groups)))"></span> <span class="text-secondary" x-text="mean(ratings(d.{{ $k }}.groups)) !== null ? '· ' + reading(mean(ratings(d.{{ $k }}.groups))) : ''"></span></div>
        @if ($k === 'e3')<label class="{{ $lbl }} mt-space-sm block">Remarks<textarea x-model="d.e3.remarks" rows="2" class="{{ $in }} mt-1"></textarea></label>@endif
    </section>
@endforeach

{{-- E.2 Operational effectiveness comparison --}}
<section class="{{ $card }}" x-show="tab === 'e2'" x-cloak role="tabpanel">
    <h2 class="{{ $h2 }}">E.2 Operational Effectiveness Comparison Sheet</h2>
    <p class="mt-1 font-body-sm text-body-sm text-secondary">Perform each task using the same sample records, first with the previous manual procedure and then with the system. Record the time in seconds for each trial and the number of errors found when the output is checked against the verified values.</p>
    <div class="mt-space-sm grid grid-cols-1 gap-space-sm md:grid-cols-3">
        <label class="{{ $lbl }}">Respondent<input x-model="d.e2.respondent" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">Role<input x-model="d.e2.role" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">Date<input type="date" x-model="d.e2.date" class="{{ $in }} mt-1"></label>
    </div>
    <template x-for="(t, ti) in d.e2.tasks" :key="ti">
        <div class="mt-space-md rounded-lg bg-surface-container-low p-space-sm">
            <div class="flex flex-wrap items-end gap-space-sm">
                <label class="{{ $lbl }}">Code<input x-model="t.code" class="{{ $in }} mt-1 w-20 bg-surface"></label>
                <label class="{{ $lbl }} min-w-48 flex-1">Task<input x-model="t.task" class="{{ $in }} mt-1 bg-surface"></label>
                <button type="button" class="pb-1 text-rose-600" @click="d.e2.tasks.splice(ti, 1)" aria-label="Remove task">✕</button>
            </div>
            <div class="mt-space-xs overflow-x-auto">
                <table class="w-full min-w-[36rem] text-left font-body-sm text-body-sm">
                    <thead class="text-secondary"><tr><th class="py-1">Condition</th><th>Trial 1 (sec)</th><th>Trial 2 (sec)</th><th>Trial 3 (sec)</th><th>Mean (sec)</th><th>Errors</th><th>Outputs checked</th></tr></thead>
                    <tbody>
                        @foreach (['manual' => 'Manual', 'system' => 'System'] as $c => $cl)
                            <tr class="border-t border-outline-variant/40"><td class="py-1 pr-2">{{ $cl }}</td>
                                @foreach ([0, 1, 2] as $n)<td class="pr-1"><input type="number" min="0" step="any" x-model="t.{{ $c }}.t[{{ $n }}]" aria-label="{{ $cl }} trial {{ $n + 1 }}" class="{{ $in }} bg-surface"></td>@endforeach
                                <td class="pr-1" x-text="fmt(seconds(t.{{ $c }}.t))"></td>
                                <td class="pr-1"><input type="number" min="0" x-model="t.{{ $c }}.errors" aria-label="{{ $cl }} errors" class="{{ $in }} w-20 bg-surface"></td>
                                <td><input type="number" min="0" x-model="t.{{ $c }}.checked" aria-label="{{ $cl }} outputs checked" class="{{ $in }} w-24 bg-surface"></td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-1 font-label-md text-label-md text-on-surface">Time reduction: <strong x-text="fmt(reduction(t), '%')"></strong></p>
        </div>
    </template>
    <button type="button" class="{{ $btn }} mt-space-sm" @click="d.e2.tasks.push({ code: 'T' + (d.e2.tasks.length + 1), task: '', manual: { t: ['', '', ''], errors: '', checked: '' }, system: { t: ['', '', ''], errors: '', checked: '' } })">+ Task</button>
    <div class="mt-space-sm grid grid-cols-1 gap-space-sm md:grid-cols-2">
        <label class="{{ $lbl }}">Recorded by<input x-model="d.e2.recorded_by" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">Verified by<input x-model="d.e2.verified_by" class="{{ $in }} mt-1"></label>
    </div>
    <p class="mt-space-sm font-body-sm text-body-sm text-secondary">Mean task time = (Trial 1 + Trial 2 + Trial 3) ÷ 3 · Percentage reduction in time = [(Mean time, manual − Mean time, system) ÷ Mean time, manual] × 100 · Accuracy rate = (Number of correct outputs ÷ Total number of outputs checked) × 100</p>
</section>

{{-- E.4 Audit trail and access control --}}
<section class="{{ $card }}" x-show="tab === 'e4'" x-cloak role="tabpanel">
    <div class="flex items-center justify-between"><h2 class="{{ $h2 }}">E.4 Audit Trail and Access Control Verification Checklist</h2><button type="button" class="{{ $btn }}" @click="d.e4.rows.push({ transaction: '', by: '', expected: 'Logged', result: '', remarks: '' })">+ Row</button></div>
    <p class="mt-1 font-body-sm text-body-sm text-secondary">Perform each transaction or attempt, then check the audit log. For "Logged" rows, mark Yes if a log entry was created with the correct user, action, and date and time. For "Blocked" rows, mark Yes if the system blocked the attempt.</p>
    <div class="mt-space-sm overflow-x-auto">
        <table class="w-full min-w-[44rem] text-left font-body-sm text-body-sm">
            <thead class="text-secondary"><tr><th class="w-8 py-1">No.</th><th>Transaction / attempt</th><th>Performed by</th><th>Expected</th><th>Result</th><th>Remarks</th><th></th></tr></thead>
            <tbody>
                <template x-for="(r, i) in d.e4.rows" :key="i">
                    <tr class="border-t border-outline-variant/40 align-top">
                        <td class="py-1" x-text="i + 1"></td>
                        <td class="py-1 pr-1"><input x-model="r.transaction" aria-label="Transaction" class="{{ $in }}"></td>
                        <td class="pr-1 py-1"><input x-model="r.by" aria-label="Performed by" class="{{ $in }}"></td>
                        <td class="pr-1 py-1"><select x-model="r.expected" aria-label="Expected result" class="{{ $in }}"><option>Logged</option><option>Blocked</option></select></td>
                        <td class="pr-1 py-1"><select x-model="r.result" aria-label="Result" class="{{ $in }}"><option value=""></option><option value="yes">Yes</option><option value="no">No</option></select></td>
                        <td class="pr-1 py-1"><input x-model="r.remarks" aria-label="Remarks" class="{{ $in }}"></td>
                        <td class="py-1"><button type="button" class="px-1 text-rose-600" @click="d.e4.rows.splice(i, 1)" aria-label="Remove row">✕</button></td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
    <div class="mt-space-sm rounded-lg bg-surface-container-low p-space-sm font-body-md text-body-md text-on-surface">
        <div>Audit trail completeness: <strong x-text="auditRate(d.e4.rows, 'logged') ? auditRate(d.e4.rows, 'logged').yes + ' of ' + auditRate(d.e4.rows, 'logged').of + ' = ' + auditRate(d.e4.rows, 'logged').p + '%' : '–'"></strong></div>
        <div>Access control compliance: <strong x-text="auditRate(d.e4.rows, 'blocked') ? auditRate(d.e4.rows, 'blocked').yes + ' of ' + auditRate(d.e4.rows, 'blocked').of + ' = ' + auditRate(d.e4.rows, 'blocked').p + '%' : '–'"></strong></div>
    </div>
    <div class="mt-space-sm grid grid-cols-1 gap-space-sm md:grid-cols-2">
        <label class="{{ $lbl }}">Checked by<input x-model="d.e4.checked_by" class="{{ $in }} mt-1"></label>
        <label class="{{ $lbl }}">Verified by<input x-model="d.e4.verified_by" class="{{ $in }} mt-1"></label>
    </div>
</section>

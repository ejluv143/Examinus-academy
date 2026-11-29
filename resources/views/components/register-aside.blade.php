@php $domain = config('academy.school_email_domain'); $term = \App\Models\Term::current(); @endphp

{{-- A school ID that fills in as the person types. Reads the form by id, so it works without wiring to Livewire. --}}
<aside class="relative hidden overflow-hidden bg-[#16233A] p-space-xl text-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col lg:justify-between lg:self-start"
       aria-hidden="true"
       x-data="{
           role: new URLSearchParams(location.search).get('role') === 'adviser' ? 'adviser' : 'student',
           name: '', no: '', email: '', flip: false,
           get initials() { return this.name.trim().split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase() || '?'; },
           setRole(r) { if (r === this.role) return; this.role = r; this.flip = false; this.$nextTick(() => { this.flip = true; setTimeout(() => this.flip = false, 500); }); },
       }"
       @input.document="const t = $event.target; if (t.id === 'name') name = t.value; if (t.id === 'student_no') no = t.value; if (t.id === 'email') email = t.value;"
       @change.document="if ($event.target.name === 'type') setRole($event.target.value)">

    <div class="relative flex items-center gap-space-sm">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-container text-on-primary"><span class="material-symbols-outlined text-[24px]">school</span></span>
        <div class="leading-tight"><div class="font-heading text-[18px] font-semibold">Examinus</div><div class="font-label-sm text-label-sm text-white/60">Academy</div></div>
    </div>

    <div class="relative flex flex-col items-center py-space-md" style="perspective: 1200px">
        {{-- Lanyard slot --}}
        <div class="h-3 w-16 rounded-full bg-black/40 ring-1 ring-white/10"></div>

        <div class="-mt-1.5 w-[300px] -rotate-2 overflow-hidden rounded-[22px] bg-[#F7F8FB] text-[#16233A] shadow-[0_30px_60px_-20px_rgba(0,0,0,.6)]" :class="flip && 'id-card-flip'">
            <div class="px-6 pb-10 pt-5 transition-colors duration-300" :class="role === 'student' ? 'bg-[#2F5BEA]' : 'bg-[#0F766E]'">
                <div class="font-label-sm text-[12px] text-white/90">San Isidro College</div>
                <div class="font-label-md text-[12px] text-white/75">School of Information Technology</div>
                <div class="mt-1 text-[11px] font-semibold text-white/60">{{ $term?->label ?? config('academy.term_label') }}</div>
            </div>

            <div class="px-6 pb-5">
                <div class="-mt-8 flex h-[72px] w-[72px] items-center justify-center rounded-full border-4 border-[#F7F8FB] text-[26px] font-bold text-white transition-colors duration-300"
                     :class="role === 'student' ? 'bg-[#16233A]' : 'bg-[#134E4A]'" style="font-family: 'Plus Jakarta Sans Variable', sans-serif" x-text="initials"></div>

                <div class="mt-space-sm min-h-[40px] break-words text-[26px] font-extrabold leading-[1.1] tracking-tight" style="font-family: 'Plus Jakarta Sans Variable', sans-serif"
                     :class="name.trim() ? '' : 'text-[#16233A]/30'" x-text="name.trim() || 'Your name'"></div>

                <div class="mt-space-xs inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[12px] font-semibold text-white transition-colors duration-300" :class="role === 'student' ? 'bg-[#2F5BEA]' : 'bg-[#0F766E]'">
                    <span class="material-symbols-outlined text-[14px]" x-text="role === 'student' ? 'badge' : 'co_present'"></span>
                    <span x-text="role === 'student' ? 'Student' : 'Teacher / Adviser'"></span>
                </div>

                <dl class="mt-space-md space-y-2.5 text-[13px]">
                    <div x-show="role === 'student'">
                        <dt class="text-[#16233A]/55">ID number</dt>
                        <dd class="font-semibold tabular-nums" :class="no.trim() ? '' : 'text-[#16233A]/30'" x-text="no.trim() || '2026-00000'"></dd>
                    </div>
                    <div>
                        <dt class="text-[#16233A]/55">School email</dt>
                        <dd class="break-all font-semibold" :class="email.trim() ? '' : 'text-[#16233A]/30'" x-text="email.trim() || 'you\u0040{{ $domain }}'"></dd>
                    </div>
                </dl>

                <div class="mt-space-md flex h-7 items-stretch gap-[3px] opacity-70" aria-hidden="true">
                    @foreach ([3, 1, 2, 1, 4, 1, 1, 3, 2, 1, 3, 1, 2, 4, 1, 2, 1, 3, 1, 1, 2, 3, 1, 2] as $w)<span class="bg-[#16233A]" style="width: {{ $w }}px"></span>@endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="relative max-w-sm">
        <p class="font-heading text-[22px] font-semibold leading-snug" x-text="role === 'student' ? 'Make a team, write the proposal, send every deliverable to your adviser.' : 'Review drafts, log consultations and endorse your teams for defense.'"></p>
        <p class="mt-space-xs font-body-md text-body-md text-white/60" x-text="role === 'student' ? 'Your school email is your login.' : 'A coordinator assigns your teams after you register.'"></p>
    </div>
</aside>

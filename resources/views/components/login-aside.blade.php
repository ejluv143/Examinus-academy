@php $domain = config('academy.school_email_domain'); @endphp

{{-- The ID card lies face down until a school email is typed, then it turns over and greets the person. Client-side only: nothing is looked up. --}}
<aside class="relative hidden overflow-hidden bg-[#16233A] p-space-xl text-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col lg:justify-between lg:self-start"
       aria-hidden="true"
       x-data="{
           email: '', turning: false,
           init() { this.email = document.getElementById('email')?.value ?? ''; this.$watch('ready', () => { this.turning = false; this.$nextTick(() => { this.turning = true; setTimeout(() => this.turning = false, 500); }); }); },
           get ready() { return this.valid && this.name !== ''; },
           get valid() { return /^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/.test(this.email.trim()); },
           get name() {
               const local = this.email.trim().split('@')[0].replace(/[0-9]+/g, ' ');
               return local.split(/[._\-+\s]+/).filter(w => w.length > 1).slice(0, 3).map(w => w[0].toUpperCase() + w.slice(1).toLowerCase()).join(' ');
           },
           get initials() { return this.name.split(' ').slice(0, 2).map(w => w[0]).join('') || '?'; },
       }"
       @input.document="if ($event.target.id === 'email') email = $event.target.value">

    <div class="relative flex items-center gap-space-sm">
        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-container text-on-primary"><span class="material-symbols-outlined text-[24px]">school</span></span>
        <div class="leading-tight"><div class="font-heading text-[18px] font-semibold">Examinus</div><div class="font-label-sm text-label-sm text-white/60">Academy</div></div>
    </div>

    <div class="relative flex flex-col items-center py-space-md" style="perspective: 1200px">
        <div class="h-3 w-16 rounded-full bg-black/40 ring-1 ring-white/10"></div>

        <div class="relative -mt-1.5 h-[392px] w-[300px] -rotate-2" :class="turning && 'id-card-flip'">

            {{-- Back: what you see before you sign in --}}
            <div x-show="!ready" class="absolute inset-0 flex flex-col items-center justify-between overflow-hidden rounded-[22px] bg-[#0E1A2E] p-6 ring-1 ring-white/15 shadow-[0_30px_60px_-20px_rgba(0,0,0,.6)]">
                <div class="self-start font-label-sm text-[12px] text-white/50">San Isidro College</div>
                <div class="flex flex-col items-center text-center">
                    <span class="flex h-16 w-16 items-center justify-center rounded-2xl bg-primary-container text-on-primary"><span class="material-symbols-outlined text-[36px]">school</span></span>
                    <div class="mt-space-md font-heading text-[22px] font-extrabold tracking-tight" style="font-family: 'Plus Jakarta Sans Variable', sans-serif">Examinus Academy</div>
                    <div class="mt-1 max-w-[200px] font-body-sm text-[13px] text-white/60">Type your school email to turn this card over.</div>
                </div>
                <div class="flex h-7 items-stretch gap-[3px] opacity-40" aria-hidden="true">
                    @foreach ([3, 1, 2, 1, 4, 1, 1, 3, 2, 1, 3, 1, 2, 4, 1, 2, 1, 3, 1, 1, 2, 3, 1, 2] as $w)<span class="bg-white" style="width: {{ $w }}px"></span>@endforeach
                </div>
            </div>

            {{-- Front: turns up once there is a school email --}}
            <div x-show="ready" x-cloak class="absolute inset-0 overflow-hidden rounded-[22px] bg-[#F7F8FB] text-[#16233A] shadow-[0_30px_60px_-20px_rgba(0,0,0,.6)]">
                <div class="bg-[#2F5BEA] px-6 pb-10 pt-5">
                    <div class="font-label-sm text-[12px] text-white/90">San Isidro College</div>
                    <div class="font-label-md text-[12px] text-white/75">School of Information Technology</div>
                </div>
                <div class="px-6 pb-5">
                    <div class="-mt-8 flex h-[72px] w-[72px] items-center justify-center rounded-full border-4 border-[#F7F8FB] bg-[#16233A] text-[26px] font-bold text-white" style="font-family: 'Plus Jakarta Sans Variable', sans-serif" x-text="initials"></div>
                    <div class="mt-space-sm text-[13px] text-[#16233A]/55">Welcome back</div>
                    <div class="min-h-[40px] break-words text-[26px] font-extrabold leading-[1.1] tracking-tight" style="font-family: 'Plus Jakarta Sans Variable', sans-serif" x-text="name || ' '"></div>
                    <div class="mt-space-sm inline-flex items-center gap-1.5 rounded-full bg-[#16233A] px-3 py-1 text-[12px] font-semibold text-white"><span class="material-symbols-outlined text-[14px]">lock_open</span>Ready to sign in</div>
                    <dl class="mt-space-md text-[13px]">
                        <dt class="text-[#16233A]/55">School email</dt>
                        <dd class="break-all font-semibold" x-text="email.trim()"></dd>
                    </dl>
                    <div class="mt-space-md flex h-7 items-stretch gap-[3px] opacity-70" aria-hidden="true">
                        @foreach ([2, 1, 3, 1, 1, 4, 1, 2, 3, 1, 2, 1, 4, 1, 1, 3, 2, 1, 3, 1, 2, 1, 4, 2] as $w)<span class="bg-[#16233A]" style="width: {{ $w }}px"></span>@endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="relative max-w-sm">
        <p class="font-heading text-[22px] font-semibold leading-snug">Pick up where your team left off.</p>
        <p class="mt-space-xs font-body-md text-body-md text-white/60">Your proposal, files, journal and defense schedule are waiting.</p>
    </div>
</aside>

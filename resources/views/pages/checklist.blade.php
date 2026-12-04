@extends('layouts.noor-app')

@section('title', __('Daily').' · Rihla')

@php
    $navActive = 'daily';
    $weekStart = \Illuminate\Support\Carbon::today()->startOfWeek(\Carbon\Carbon::MONDAY);
    $activeDates = auth()->user()
        ->checklistLogs()
        ->whereBetween('log_date', [$weekStart->toDateString(), $weekStart->copy()->addDays(6)->toDateString()])
        ->distinct()
        ->pluck('log_date')
        ->map(fn ($d) => \Illuminate\Support\Carbon::parse($d)->toDateString())
        ->all();
@endphp

@section('content')
<div x-data="dailyPage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    <section class="noor-hero-panel">
        <header style="display: flex; align-items: flex-start; gap: 12px;">
            <div style="flex-grow: 1; display: flex; flex-direction: column; gap: 2px; min-width: 0;">
                <span class="noor-eyebrow" x-text="viewingLabel"></span>
                <h1 class="noor-display" style="margin: 0; font-size: 32px;">{{ __('Daily tasks') }}</h1>
            </div>
            <span class="noor-hero-chip"><x-app-icon name="flame" :size="16" /><span>{{ auth()->user()->currentStreak() }}</span></span>
        </header>

        <div style="display: flex; align-items: center; gap: 18px;">
            <div :style="'width: 92px; height: 92px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: conic-gradient(var(--np-hero-accent) ' + progressDeg + 'deg, rgba(255,255,255,0.14) ' + progressDeg + 'deg 360deg);'">
                <div style="width: 76px; height: 76px; border-radius: 50%; background: var(--np-hero); display: flex; flex-direction: column; align-items: center; justify-content: center;">
                    <span class="noor-display" style="font-size: 26px; line-height: 1;" x-text="doneCount"></span>
                    <span style="font-size: 13px; color: var(--np-on-hero-muted); font-weight: 600;" x-text="'/ ' + totalCount"></span>
                </div>
            </div>
            <div style="display: flex; flex-direction: column; gap: 6px; min-width: 0;">
                <span class="noor-display" style="font-size: 19px; line-height: 1.25;" x-text="doneCount === totalCount && totalCount > 0 ? (isToday ? t('All done today — MashaAllah!') : t('All done that day — MashaAllah!')) : (isToday ? t(':count tasks left today', { count: totalCount - doneCount }) : t(':count tasks not done that day', { count: totalCount - doneCount }))"></span>
                <p class="noor-hero-sub" style="font-size: 14px;">{{ __('Small steps every day. Tick a task when you do it.') }}</p>
            </div>
        </div>

        <div style="display: flex; justify-content: space-between; padding: 12px 10px; border-radius: 16px; background: var(--np-hero-fill);">
            @foreach (['M','T','W','T','F','S','S'] as $i => $label)
                @php $date = $weekStart->copy()->addDays($i); @endphp
                <button type="button" @click="viewDate('{{ $date->toDateString() }}')" @disabled($date->isFuture())
                        style="display: flex; flex-direction: column; align-items: center; gap: 6px; border: none; background: transparent; color: var(--np-on-hero-muted); font-size: 13px; font-weight: 700; padding: 0; min-width: 34px; cursor: {{ $date->isFuture() ? 'default' : 'pointer' }};">
                    <span>{{ $label }}</span>
                    <span :style="dayCellStyle('{{ $date->toDateString() }}', {{ $date->isFuture() ? 'true' : 'false' }})">
                        @if ($date->isToday())
                            <span>{{ $date->day }}</span>
                        @elseif (! $date->isFuture())
                            <span x-show="activeDates.includes('{{ $date->toDateString() }}')" style="display: flex;"><x-app-icon name="check" :size="14" /></span>
                        @endif
                    </span>
                </button>
            @endforeach
        </div>
    </section>

    <template x-if="!isToday">
        <button type="button" @click="viewDate(todayStr)" class="noor-card" style="align-self: flex-start; height: 36px; padding: 0 14px; border-radius: 999px; color: var(--np-primary-text); font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 6px; cursor: pointer;">
            <x-app-icon name="chevron-left" :size="14" />
            <span>{{ __('Back to today') }}</span>
        </button>
    </template>

    <section class="noor-card" style="border-radius: 16px; padding: 16px; display: flex; flex-direction: column;">
        <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 8px; padding-bottom: 8px; border-bottom: 1px solid var(--np-border);">
            <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Five daily prayers') }}</h2>
            <span style="font-size: 13px; font-weight: 700; color: var(--np-text-muted);" x-text="t(':count / 5 prayed', { count: prayedCount })"></span>
        </div>
        {{-- The five prayers side by side, one tile each. --}}
        <template x-if="loading">
            <div class="noor-prayer-row">
                <template x-for="i in 5" :key="i"><div class="noor-skeleton" style="height: 88px; border-radius: 14px;"></div></template>
            </div>
        </template>
        <div class="noor-prayer-row" x-show="!loading">
            <template x-for="item in prayers" :key="item.id">
                <button type="button" @click="toggle(item)" :disabled="!isToday" :aria-pressed="item.completed_today" class="noor-prayer-tile" :class="{ done: item.completed_today }">
                    <span class="noor-prayer-check"><x-app-icon name="check" :size="14" /></span>
                    <span class="noor-prayer-name" x-text="item.title"></span>
                </button>
            </template>
        </div>
    </section>

    <section class="noor-card" style="border-radius: 16px; padding: 16px; display: flex; flex-direction: column;">
        <div style="display: flex; align-items: baseline; justify-content: space-between; gap: 8px; padding-bottom: 8px; border-bottom: 1px solid var(--np-border);">
            <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Daily habits') }}</h2>
        </div>
        <template x-if="loading">
            <div style="display: flex; flex-direction: column; gap: 8px; padding-top: 12px;">
                <template x-for="i in 3" :key="i"><div class="noor-skeleton" style="height: 48px; border-radius: 12px;"></div></template>
            </div>
        </template>
        <template x-for="item in habits" :key="item.id">
            <div style="display: flex; align-items: center; gap: 8px;">
                <button type="button" @click="toggle(item)" :disabled="!isToday" :aria-pressed="item.completed_today" class="noor-check-row" style="flex-grow: 1; min-width: 0;">
                    <span class="noor-checkbox" :class="{ checked: item.completed_today }"><x-app-icon name="check" :size="14" /></span>
                    <span style="display: flex; flex-direction: column; gap: 2px; min-width: 0;">
                        <span style="font-size: 15px; font-weight: 700;" x-text="item.title"></span>
                        <span x-show="item.description" style="font-size: 13px; color: var(--np-text-muted);" x-text="item.description"></span>
                    </span>
                </button>
                {{-- Admin-linked guide (e.g. "Morning adhkar") for people who don't know it yet. --}}
                <template x-if="item.read_url">
                    <a :href="noorUrl(item.read_url)" :aria-label="t('Read about :task', { task: item.title })"
                       style="flex-shrink: 0; height: 36px; padding: 0 12px; border-radius: 999px; background: var(--np-accent-soft); color: var(--np-accent-text); font-size: 13px; font-weight: 800; display: flex; align-items: center; gap: 6px;">
                        <x-app-icon name="book-open" :size="15" />
                        <span x-text="t('Read')"></span>
                    </a>
                </template>
                {{-- Their own tasks can be removed. --}}
                <template x-if="item.is_custom">
                    <button type="button" @click="removeTask(item)" :aria-label="t('Delete :task', { task: item.title })"
                            style="flex-shrink: 0; width: 40px; height: 40px; border: 0; border-radius: 12px; background: var(--np-danger-soft); color: var(--np-danger); display: grid; place-items: center; cursor: pointer;">
                        <x-app-icon name="trash" :size="17" />
                    </button>
                </template>
            </div>
        </template>
    </section>

    <div style="display: flex; flex-direction: column; gap: 10px;">
        <template x-if="isToday && !addingTask">
            <button type="button" @click="addingTask = true" style="height: 56px; border-radius: 16px; border: 2px dashed var(--np-border); background: transparent; color: var(--np-primary-text); font-size: 15px; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer;">
                <x-app-icon name="plus" :size="18" style="color: var(--np-primary-text)" />
                <span>{{ __('Add your own task') }}</span>
            </button>
        </template>
        <template x-if="isToday && addingTask">
            <form @submit.prevent="addTask()" class="noor-card" style="border-radius: 16px; padding: 10px; display: flex; gap: 8px;">
                <input x-model="newTaskTitle" x-ref="newTaskInput" type="text" placeholder="{{ __('e.g. Call my mother') }}" style="flex-grow: 1; min-width: 0; height: 40px; border: none; outline: none; background: transparent; color: var(--np-text); font-family: inherit; font-size: 15px; padding: 0 6px;">
                <button type="submit" :disabled="!newTaskTitle.trim() || saving" :aria-busy="saving" class="noor-btn-primary" style="width: auto; height: 40px; padding: 0 16px; font-size: 14px;"><span x-show="saving" class="noor-spinner" aria-hidden="true"></span><span>{{ __('Add') }}</span></button>
            </form>
        </template>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function dailyPage() {
        const todayStr = {{ Js::from(\Illuminate\Support\Carbon::today()->toDateString()) }};

        return {
            items: [],
            loading: true,
            saving: false,
            pending: [],
            addingTask: false,
            newTaskTitle: '',
            todayStr,
            selectedDate: todayStr,
            activeDates: {{ Js::from($activeDates) }},
            get isToday() { return this.selectedDate === this.todayStr; },
            get prayers() { return this.items.filter(i => i.type === 'prayer'); },
            get habits() { return this.items.filter(i => i.type !== 'prayer'); },
            get doneCount() { return this.items.filter(i => i.completed_today).length; },
            get totalCount() { return this.items.length; },
            get prayedCount() { return this.prayers.filter(i => i.completed_today).length; },
            get progressDeg() { return this.totalCount > 0 ? Math.round((this.doneCount / this.totalCount) * 360) : 0; },
            get viewingLabel() {
                if (this.isToday) return t('Today') + ' · ' + this.formatDate(this.selectedDate);
                return this.formatDate(this.selectedDate);
            },
            formatDate(dateStr) {
                return new Date(dateStr + 'T00:00:00').toLocaleDateString(NOOR_INTL_LOCALE, { weekday: 'long', day: 'numeric', month: 'long' });
            },
            /** A day circle in the navy week strip: today gold, active days ticked, future days dashed. */
            dayCellStyle(dateStr, isFuture) {
                const base = 'width: 30px; height: 30px; box-sizing: border-box; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 800;';
                const isSelected = dateStr === this.selectedDate;
                const ring = isSelected ? ' box-shadow: 0 0 0 2px var(--np-hero), 0 0 0 4px var(--np-hero-accent);' : '';
                if (dateStr === this.todayStr) return base + ' background: var(--np-hero-accent); color: #061B1C;' + ring;
                if (isFuture) return base + ' border: 1.5px dashed rgba(255,255,255,0.28);';
                if (this.activeDates.includes(dateStr)) return base + ' background: rgba(255,255,255,0.14); color: var(--np-hero-accent);' + ring;
                return base + ' border: 1.5px solid rgba(255,255,255,0.2);' + ring;
            },
            async load() {
                this.loading = true;
                const date = this.selectedDate;
                try {
                    const res = await apiFetch('/api/v1/checklist/today?date=' + date);
                    if (date !== this.selectedDate) return; // ignore a slower, older day
                    // Ticks saved offline and not synced yet win over the (possibly cached) list.
                    for (const pending of noorOutbox.pending()) {
                        const m = pending.url.match(/\/checklist\/(\d+)\/toggle$/);
                        const body = m && pending.body ? JSON.parse(pending.body) : null;
                        const item = body && body.date === date ? res.data.find(i => i.id === Number(m[1])) : null;
                        if (item) item.completed_today = body.completed;
                    }
                    this.items = res.data;
                } catch (e) {
                    alert(noorErrorMessage(e));
                } finally {
                    this.loading = false;
                }
            },
            async viewDate(dateStr) {
                this.selectedDate = dateStr;
                await this.load();
            },
            async toggle(item) {
                if (!this.isToday || this.pending.includes(item.id)) return;
                this.pending.push(item.id);
                // Tick immediately; roll back if the server says no.
                const before = item.completed_today;
                item.completed_today = !before;
                let res;
                try {
                    // Send the day and the wanted state, so a tick saved offline syncs correctly later.
                    res = await apiFetch('/api/v1/checklist/' + item.id + '/toggle', {
                        method: 'POST',
                        body: JSON.stringify({ date: this.selectedDate, completed: !before }),
                        offline: { completed: !before },
                    });
                } catch (e) {
                    item.completed_today = before;
                    alert(noorErrorMessage(e));
                    return;
                } finally {
                    this.pending = this.pending.filter(id => id !== item.id);
                }
                item.completed_today = res.completed;
                if (res.completed && !this.activeDates.includes(this.todayStr)) {
                    this.activeDates.push(this.todayStr);
                }
            },
            async removeTask(item) {
                if (!confirm(t('":task" will be removed from your daily list. Days you already ticked keep their points.', { task: item.title }))) return;
                const index = this.items.indexOf(item);
                this.items = this.items.filter(i => i !== item);
                try {
                    await apiFetch('/api/v1/checklist/' + item.id, { method: 'DELETE', offline: { deleted: true } });
                } catch (e) {
                    this.items.splice(index, 0, item);
                    alert(noorErrorMessage(e));
                }
            },
            async addTask() {
                const title = this.newTaskTitle.trim();
                if (!title || this.saving) return;
                this.saving = true;
                try {
                    const item = await apiFetch('/api/v1/checklist', {
                        method: 'POST',
                        body: JSON.stringify({ title }),
                    });
                    this.items.push(item);
                    this.newTaskTitle = '';
                    this.addingTask = false;
                } catch (e) {
                    alert(noorErrorMessage(e));
                } finally {
                    this.saving = false;
                }
            },
        };
    }
</script>
@endsection

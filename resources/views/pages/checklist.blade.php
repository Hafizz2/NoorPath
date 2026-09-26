@extends('layouts.noor-app')

@section('title', __('Daily').' · Noor Path')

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

@section('blobs')
    <div class="noor-blob" style="left: 180px; top: -120px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-emerald), transparent 68%); opacity: 0.6;"></div>
    <div class="noor-blob" style="left: -170px; top: 260px; width: 380px; height: 380px; background: radial-gradient(circle at 40% 40%, var(--np-violet), transparent 68%); opacity: 0.75;"></div>
    <div class="noor-blob" style="left: 170px; top: 580px; width: 360px; height: 360px; background: radial-gradient(circle at 40% 40%, var(--np-gold), transparent 68%); opacity: 0.35;"></div>
@endsection

@section('content')
<div x-data="dailyPage()" x-init="load()" style="display: flex; flex-direction: column; gap: 18px;">

    <header style="display: flex; align-items: center; gap: 12px;">
        <div style="flex-grow: 1; display: flex; flex-direction: column; gap: 2px;">
            <span style="font-size: 13px; color: var(--np-text-muted); font-weight: 600;" x-text="viewingLabel"></span>
            <h1 class="noor-display" style="margin: 0; font-size: 30px;">{{ __('Daily tasks') }}</h1>
        </div>
        <div class="noor-chip noor-glass"><span style="display: flex; color: var(--np-flame);"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FF8A3D" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3c1 3 4 5 4 9a4 4 0 0 1-8 0c0-2 1-3 2-4 0 2 1 3 2 3 0-3-1-5 0-8z"></path></svg></span><span>{{ auth()->user()->current_streak_days }}</span></div>
    </header>

    <template x-if="!isToday">
        <button type="button" @click="viewDate(todayStr)" class="noor-glass" style="align-self: flex-start; height: 32px; padding: 0 14px; border-radius: 999px; border: none; color: var(--np-gold-soft); font-size: 12.5px; font-weight: 700; display: flex; align-items: center; gap: 6px; cursor: pointer;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 19l-7-7 7-7"></path></svg>
            <span>{{ __('Back to today') }}</span>
        </button>
    </template>

    <div style="display: flex; gap: 6px;">
        @foreach (['M','T','W','T','F','S','S'] as $i => $label)
            @php $date = $weekStart->copy()->addDays($i); @endphp
            <button type="button"
                    @click="viewDate('{{ $date->toDateString() }}')"
                    :disabled="{{ $date->isFuture() ? 'true' : 'false' }}"
                    :style="dayCellStyle('{{ $date->toDateString() }}', {{ $date->isFuture() ? 'true' : 'false' }})"
                    class="{{ $date->isFuture() ? '' : 'noor-glass' }}">
                <span>{{ $label }}</span>
            </button>
        @endforeach
    </div>

    <section class="noor-glass" style="border-radius: 28px; padding: 18px; display: flex; align-items: center; gap: 18px;">
        <div :style="'width: 112px; height: 112px; border-radius: 50%; flex-shrink: 0; display: flex; align-items: center; justify-content: center; background: conic-gradient(#34D399 0deg, #FFC857 ' + progressDeg + 'deg, rgba(255,255,255,0.12) ' + progressDeg + 'deg 360deg);'">
            <div style="width: 88px; height: 88px; border-radius: 50%; background: #16122E; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                <span class="noor-display" style="font-size: 28px; line-height: 1;"><span x-text="doneCount"></span><span style="font-size: 16px; color: var(--np-text-muted);" x-text="'/' + totalCount"></span></span>
                <span style="font-size: 11px; color: var(--np-text-muted); font-weight: 700;">{{ __('done') }}</span>
            </div>
        </div>
        <div style="display: flex; flex-direction: column; gap: 6px;">
            <span class="noor-display" style="font-size: 19px; line-height: 1.2;" x-text="doneCount === totalCount && totalCount > 0 ? (isToday ? t('All done today — MashaAllah!') : t('All done that day — MashaAllah!')) : (isToday ? t(':count tasks left today', { count: totalCount - doneCount }) : t(':count tasks not done that day', { count: totalCount - doneCount }))"></span>
            <span style="font-size: 14px; color: var(--np-text-muted); line-height: 1.4;">{{ __('Small steps every day. Tick a task when you do it.') }}</span>
        </div>
    </section>

    <div style="display: flex; align-items: baseline; justify-content: space-between;">
        <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Five daily prayers') }}</h2>
        <span style="font-size: 13px; font-weight: 700; color: var(--np-emerald-light-2);" x-text="t(':count / 5 prayed', { count: prayedCount })"></span>
    </div>
    <template x-if="loading">
        <div style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px;">
            <template x-for="i in 5" :key="i"><div class="noor-skeleton" style="height: 84px; border-radius: 20px;"></div></template>
        </div>
    </template>
    <div :style="{ display: (!loading) ? 'grid' : 'none' }" style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 8px;">
        <template x-for="item in prayers" :key="item.id">
            <button type="button" @click="toggle(item)" :disabled="!isToday" :aria-pressed="item.completed_today" class="noor-glass"
                    :style="'height: 84px; border-radius: 20px; color: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; cursor: pointer; padding: 0;' + (item.completed_today ? ' background: rgba(16,185,129,0.3); border-color: #34D399;' : '')">
                <span :style="'width: 26px; height: 26px; border-radius: 50%; border: 2px solid; box-sizing: border-box; flex-shrink: 0;' + (item.completed_today ? ' background: #059669; border-color: #34D399;' : ' border-color: rgba(255,255,255,0.4);')"></span>
                <span style="font-size: 13px; font-weight: 700;" x-text="item.title"></span>
            </button>
        </template>
    </div>

    <h2 class="noor-display" style="margin: 0; font-size: 20px;">{{ __('Daily habits') }}</h2>
    <template x-if="loading">
        <div style="display: flex; flex-direction: column; gap: 10px;">
            <template x-for="i in 3" :key="i"><div class="noor-skeleton" style="height: 66px; border-radius: 20px;"></div></template>
        </div>
    </template>
    <div :style="{ display: (!loading) ? 'flex' : 'none' }" style="display: flex; flex-direction: column; gap: 10px;">
        <template x-for="item in habits" :key="item.id">
            <div class="noor-glass" :style="'display: flex; align-items: center; gap: 8px; width: 100%; box-sizing: border-box; min-height: 66px; padding: 6px 8px 6px 0; border-radius: 20px;' + (item.completed_today ? ' background: rgba(16,185,129,0.3); border-color: #34D399;' : '')">
                <button type="button" @click="toggle(item)" :disabled="!isToday" :aria-pressed="item.completed_today"
                        style="display: flex; align-items: center; gap: 14px; flex-grow: 1; min-width: 0; min-height: 54px; padding: 4px 0 4px 14px; border: none; background: transparent; color: #fff; text-align: left; cursor: pointer;">
                    <span :style="'width: 26px; height: 26px; border-radius: 9px; border: 2px solid; box-sizing: border-box; flex-shrink: 0;' + (item.completed_today ? ' background: #059669; border-color: #34D399;' : ' border-color: rgba(255,255,255,0.45);')"></span>
                    <span style="display: flex; flex-direction: column; gap: 2px; min-width: 0;">
                        <span style="font-size: 15px; font-weight: 700;" x-text="item.title"></span>
                        <span x-show="item.description" style="font-size: 13px; color: var(--np-text-muted);" x-text="item.description"></span>
                    </span>
                </button>
                {{-- Admin-linked guide (e.g. "Morning adhkar") for people who don't know it yet. --}}
                <template x-if="item.read_url">
                    <a :href="noorUrl(item.read_url)" :aria-label="t('Read about :task', { task: item.title })"
                       style="flex-shrink: 0; height: 36px; padding: 0 12px; border-radius: 12px; background: rgba(255,200,87,0.16); border: 1px solid rgba(255,200,87,0.4); color: var(--np-gold-soft); font-size: 13px; font-weight: 800; display: flex; align-items: center; gap: 6px;">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h6a3 3 0 0 1 3 3v13a2 2 0 0 0-2-2H4z"></path><path d="M20 4h-6a3 3 0 0 0-3 3v13a2 2 0 0 1 2-2h7z"></path></svg>
                        <span x-text="t('Read')"></span>
                    </a>
                </template>
            </div>
        </template>

        <template x-if="isToday && !addingTask">
            <button type="button" @click="addingTask = true" style="height: 56px; border-radius: 20px; border: 2px dashed rgba(255,255,255,0.3); background: transparent; color: var(--np-gold-soft); font-size: 15px; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FDE68A" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"></path><path d="M5 12h14"></path></svg>
                <span>{{ __('Add your own task') }}</span>
            </button>
        </template>
        <template x-if="isToday && addingTask">
            <form @submit.prevent="addTask()" class="noor-glass" style="border-radius: 20px; padding: 10px; display: flex; gap: 8px;">
                <input x-model="newTaskTitle" x-ref="newTaskInput" type="text" placeholder="{{ __('e.g. Call my mother') }}" style="flex-grow: 1; min-width: 0; height: 40px; border: none; outline: none; background: transparent; color: #fff; font-family: inherit; font-size: 15px; padding: 0 6px;">
                <button type="submit" :disabled="!newTaskTitle.trim() || saving" :aria-busy="saving" class="noor-gold-btn" style="width: auto; height: 40px; padding: 0 16px; font-size: 14px;"><span x-show="saving" class="noor-spinner" aria-hidden="true"></span><span>{{ __('Add') }}</span></button>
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
            dayCellStyle(dateStr, isFuture) {
                const base = 'flex: 1 1 0; height: 58px; border-radius: 18px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 13px; border: none; cursor: ' + (isFuture ? 'default' : 'pointer') + ';' + (isFuture ? ' opacity: 0.4;' : '');

                const isToday = dateStr === this.todayStr;
                const isSelected = dateStr === this.selectedDate;
                const isDone = isToday ? this.doneCount > 0 : this.activeDates.includes(dateStr);

                if (isToday) {
                    return base + ' background: var(--np-gold); color: #1A1033; font-weight: 800;' + (isSelected ? ' box-shadow: 0 0 0 2px #fff inset;' : '');
                }
                if (isDone) {
                    return base + ' background: rgba(16,185,129,0.4); color: #fff;' + (isSelected ? ' box-shadow: 0 0 0 2px #34D399 inset;' : '');
                }
                return base + ' color: rgba(255,255,255,0.74);' + (isSelected ? ' box-shadow: 0 0 0 2px rgba(255,255,255,0.4) inset;' : '');
            },
            async load() {
                this.loading = true;
                const date = this.selectedDate;
                try {
                    const res = await apiFetch('/api/v1/checklist/today?date=' + date);
                    if (date === this.selectedDate) this.items = res.data; // ignore a slower, older day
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
                    res = await apiFetch('/api/v1/checklist/' + item.id + '/toggle', { method: 'POST' });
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

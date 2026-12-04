<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onMounted, onUnmounted, ref } from 'vue';

type Status = 'yes' | 'maybe' | 'no';
type Brush = Status | null;
type Player = { id: string; name: string };
type EventColor = 'violet' | 'blue' | 'green' | 'amber' | 'rose';
type CalendarEvent = { id: number; date: string; title: string; color: EventColor; repeatAnnually: boolean };
type Props = { players: Player[]; availability: Record<string, Status>; events: Record<string, CalendarEvent[]>; currentUserId: string; currentUserName: string };

const props = defineProps<Props>();
const players = props.players;
const selectedMemberIds = ref<string[]>([]);
const visiblePlayers = computed(() => selectedMemberIds.value.length
    ? players.filter((player) => selectedMemberIds.value.includes(player.id))
    : players);
const me = props.currentUserId;
const brush = ref<Brush>('yes');
const selected = ref('');
const viewMode = ref<'month' | 'week'>('month');
const viewDate = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1));
const availability = ref<Record<string, Status>>({ ...props.availability });
const eventRecords = ref<CalendarEvent[]>(Object.values(props.events).flat().map((event) => ({ ...event })));
const eventEdits = ref<Record<number, { title: string; color: EventColor }>>({});
const newEventTitle = ref('');
const newEventColor = ref<EventColor>('violet');
const eventSaving = ref(false);
const painting = ref(false);
const copied = ref(false);
const syncError = ref('');
const weekdays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
const brushOptions: { id: Brush; label: string; className: string }[] = [
    { id: 'yes', label: 'Available', className: 'brush-yes' },
    { id: 'maybe', label: 'Maybe', className: 'brush-maybe' },
    { id: 'no', label: 'Unavailable', className: 'brush-no' },
];

function dateKey(date: Date) {
    return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

const monthTitle = computed(() => viewDate.value.toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }));
const calendarTitle = computed(() => {
    if (viewMode.value === 'month') return monthTitle.value;
    const first = new Date(viewDate.value);
    first.setDate(first.getDate() - ((first.getDay() + 6) % 7));
    const last = new Date(first);
    last.setDate(first.getDate() + 6);
    const start = first.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
    const end = last.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
    return `${start} – ${end}`;
});
const cells = computed(() => {
    const first = viewMode.value === 'week'
        ? new Date(selectedDate.value ?? viewDate.value)
        : new Date(viewDate.value);
    if (viewMode.value === 'week') first.setDate(first.getDate() - ((first.getDay() + 6) % 7));
    else first.setDate(1 - ((first.getDay() + 6) % 7));
    const length = viewMode.value === 'week' ? 7 : 42;
    return Array.from({ length }, (_, index) => {
        const date = new Date(first);
        date.setDate(first.getDate() + index);
        return date;
    });
});
const selectedDate = computed(() => selected.value ? new Date(`${selected.value}T12:00:00`) : null);
const selectedTitle = computed(() => selectedDate.value?.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }) ?? 'Select a day');
const selectedEvents = computed(() => selected.value ? eventsForDate(selected.value) : []);
const fullyAvailableDays = computed(() => {
    const today = new Date();
    today.setHours(12, 0, 0, 0);
    const matches: { key: string; date: Date }[] = [];
    for (let index = 0; index < 30; index++) {
        const date = new Date(today);
        date.setDate(today.getDate() + index);
        const key = dateKey(date);
        let yes = 0;
        visiblePlayers.value.forEach((player) => {
            if (statusFor(player.id, key) === 'yes') yes++;
        });
        if (visiblePlayers.value.length > 0 && yes === visiblePlayers.value.length) matches.push({ key, date });
    }
    return matches;
});

function statusFor(userId: string, key: string): Status | 'none' {
    return availability.value[`${userId}:${key}`] ?? 'none';
}

function eventsForDate(key: string) {
    const monthAndDay = key.slice(5);
    return eventRecords.value.filter((event) => event.date === key || (event.repeatAnnually && event.date.slice(5) === monthAndDay));
}

function prepareEventEdits(key: string) {
    eventsForDate(key).forEach(getEventEdit);
}

function getEventEdit(event: CalendarEvent) {
    eventEdits.value[event.id] ??= { title: event.title, color: event.color };
    return eventEdits.value[event.id];
}

function daySummary(key: string) {
    const summary = visiblePlayers.value.reduce((result, player) => {
        const status = statusFor(player.id, key);
        if (status === 'yes') result.yes++;
        if (status === 'no') result.no++;
        if (status === 'maybe') result.maybe++;
        return result;
    }, { yes: 0, no: 0, maybe: 0 });
    return { ...summary, submitted: summary.yes + summary.maybe + summary.no };
}

function consensusForDay(key: string): Status | null {
    const summary = daySummary(key);
    if (summary.submitted === 0) return null;
    if (summary.no > 0) return 'no';
    if (summary.maybe > 0) return 'maybe';
    return 'yes';
}

function statusesForDay(key: string) {
    return visiblePlayers.value.map((player) => ({ player, status: statusFor(player.id, key) }));
}

function isMemberSelected(userId: string) {
    return selectedMemberIds.value.length === 0 || selectedMemberIds.value.includes(userId);
}

function toggleMember(userId: string) {
    const current = selectedMemberIds.value.length
        ? [...selectedMemberIds.value]
        : players.map((player) => player.id);
    const next = current.includes(userId)
        ? current.filter((id) => id !== userId)
        : [...current, userId];
    selectedMemberIds.value = next.length === players.length ? [] : next;
}

function showAllMembers() {
    selectedMemberIds.value = [];
}

function initial(name: string) {
    return name.trim()[0]?.toUpperCase() ?? '?';
}

function cellClasses(date: Date) {
    const key = dateKey(date);
    const myStatus = visiblePlayers.value.some((player) => player.id === me) ? statusFor(me, key) : 'none';
    return {
        outside: viewMode.value === 'month' && date.getMonth() !== viewDate.value.getMonth(),
        today: key === dateKey(new Date()),
        selected: key === selected.value,
        'personal-yes': myStatus === 'yes',
        'personal-maybe': myStatus === 'maybe',
        'personal-no': myStatus === 'no',
    };
}

async function applyBrush(key: string) {
    if (!brush.value) return;
    syncError.value = '';
    const entryKey = `${me}:${key}`;
    const previous = availability.value[entryKey];
    const chosen = brush.value;
    const shouldClear = previous === chosen;
    if (shouldClear) delete availability.value[entryKey];
    else availability.value[entryKey] = chosen;
    try {
        if (shouldClear) {
            await axios.delete(route('calendar.availability.clear'), { data: { date: key } });
        } else {
            await axios.put(route('calendar.availability.save'), { date: key, status: chosen });
        }
    } catch {
        if (previous) availability.value[entryKey] = previous;
        else delete availability.value[entryKey];
        syncError.value = 'Could not save availability. Please try again.';
    }
}

function paintStart(date: Date) {
    painting.value = true;
    selected.value = dateKey(date);
    prepareEventEdits(selected.value);
    if (brush.value) applyBrush(selected.value);
}

function paintMove(date: Date) {
    if (!painting.value) return;
    selected.value = dateKey(date);
    prepareEventEdits(selected.value);
    if (brush.value) applyBrush(selected.value);
}

function toggleBrush(status: Status) {
    brush.value = brush.value === status ? null : status;
}

function stopPainting() {
    painting.value = false;
}

function selectDay(date: Date) {
    selected.value = dateKey(date);
    prepareEventEdits(selected.value);
}

function changeMonth(offset: number) {
    if (viewMode.value === 'week') {
        const next = new Date(selectedDate.value ?? viewDate.value);
        next.setDate(next.getDate() + offset * 7);
        viewDate.value = next;
        selected.value = dateKey(next);
    } else {
        viewDate.value = new Date(viewDate.value.getFullYear(), viewDate.value.getMonth() + offset, 1);
    }
}

function setViewMode(mode: 'month' | 'week') {
    if (mode === viewMode.value) return;
    if (mode === 'week') {
        viewDate.value = selectedDate.value ?? new Date();
    } else {
        const anchor = selectedDate.value ?? viewDate.value;
        viewDate.value = new Date(anchor.getFullYear(), anchor.getMonth(), 1);
    }
    viewMode.value = mode;
}

function goToday() {
    const today = new Date();
    viewDate.value = new Date(today.getFullYear(), today.getMonth(), 1);
    selectDay(today);
}

async function saveEvent() {
    if (!selected.value) return;
    const date = selected.value;
    const title = newEventTitle.value.trim();
    if (!title) {
        syncError.value = 'Enter an event title first.';
        return;
    }
    syncError.value = '';
    eventSaving.value = true;
    try {
        const response = await axios.post(route('calendar.events.save'), {
            date,
            title,
            color: newEventColor.value,
        });
        eventRecords.value.push(response.data);
        eventEdits.value[response.data.id] = { title: response.data.title, color: response.data.color };
        newEventTitle.value = '';
    } catch {
        syncError.value = 'Could not add the event. Please try again.';
    } finally {
        eventSaving.value = false;
    }
}

async function updateEvent(event: CalendarEvent) {
    const date = selected.value;
    const edit = getEventEdit(event);
    if (!date || !edit.title.trim()) {
        syncError.value = 'Event titles can’t be blank.';
        return;
    }
    syncError.value = '';
    eventSaving.value = true;
    try {
        const response = await axios.put(route('calendar.events.update', event.id), {
            title: edit.title.trim(),
            color: edit.color,
        });
        const index = eventRecords.value.findIndex((savedEvent) => savedEvent.id === event.id);
        if (index >= 0) eventRecords.value[index] = response.data;
        delete eventEdits.value[event.id];
    } catch {
        syncError.value = 'Could not update the event. Please try again.';
    } finally {
        eventSaving.value = false;
    }
}

async function removeEvent(event: CalendarEvent) {
    const date = selected.value;
    if (!date) return;
    syncError.value = '';
    eventSaving.value = true;
    try {
        await axios.delete(route('calendar.events.delete', event.id));
        eventRecords.value = eventRecords.value.filter((savedEvent) => savedEvent.id !== event.id);
        delete eventEdits.value[event.id];
    } catch {
        syncError.value = 'Could not remove the event. Please try again.';
    } finally {
        eventSaving.value = false;
    }
}

function statusSymbol(status: Status | 'none' | null) {
    if (!status) return '';
    return { yes: '✓', maybe: '?', no: '✕', none: '–' }[status];
}

function jumpToSuggestion(key: string) {
    const date = new Date(`${key}T12:00:00`);
    viewDate.value = new Date(date.getFullYear(), date.getMonth(), 1);
    selectDay(date);
}

async function copyInvite() {
    try {
        await navigator.clipboard.writeText(window.location.href);
        copied.value = true;
        window.setTimeout(() => copied.value = false, 1800);
    } catch { copied.value = false; }
}

function loadSavedData() {
    const todayKey = dateKey(new Date());
    selected.value = todayKey;
    prepareEventEdits(todayKey);
}

onMounted(() => {
    loadSavedData();
    window.addEventListener('pointerup', stopPainting);
    window.addEventListener('pointercancel', stopPainting);
});
onUnmounted(() => {
    window.removeEventListener('pointerup', stopPainting);
    window.removeEventListener('pointercancel', stopPainting);
});

const breadcrumbs = [{ title: 'Gulag calendar', href: '/tools/calendar' }];
</script>

<template>
    <Head title="Gulag Calendar" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="gulag-calendar">
            <h1>Gulag Calendar</h1>
            <div class="sub">{{ props.currentUserName }}</div>

            <div class="bar brush">
                <button v-for="option in brushOptions" :key="option.id" :class="[option.className, { on: brush === option.id }]" :aria-pressed="brush === option.id" @click="toggleBrush(option.id)">{{ option.label }}</button>
                <span class="leg">{{ brush ? 'pick, then tap or drag across days' : 'tap a day to view it without changing availability' }}</span>

            </div>

            <div class="bar nav">
                <details class="member-filter">
                    <summary>Users <span>{{ selectedMemberIds.length ? `${visiblePlayers.length} selected` : 'All users' }}</span></summary>
                    <div class="member-options">
                        <label class="member-option"><input type="checkbox" :checked="selectedMemberIds.length === 0" @change="showAllMembers" /> All users</label>
                        <label v-for="player in players" :key="player.id" class="member-option"><input type="checkbox" :checked="isMemberSelected(player.id)" @change="toggleMember(player.id)" /> {{ player.name }}</label>
                    </div>
                </details>
                <div class="month-controls">
                    <button :aria-label="viewMode === 'week' ? 'Previous week' : 'Previous month'" @click="changeMonth(-1)">‹</button>
                    <b>{{ calendarTitle }}</b>
                    <button :aria-label="viewMode === 'week' ? 'Next week' : 'Next month'" @click="changeMonth(1)">›</button>
                    <button @click="goToday">Today</button>
                    <div class="view-toggle" role="group" aria-label="Calendar view">
                        <button :class="{ active: viewMode === 'month' }" :aria-pressed="viewMode === 'month'" @click="setViewMode('month')">Month</button>
                        <button :class="{ active: viewMode === 'week' }" :aria-pressed="viewMode === 'week'" @click="setViewMode('week')">Week</button>
                    </div>
                </div>
            </div>

            <div class="grid" :class="{ 'week-view': viewMode === 'week' }" @contextmenu.prevent>
                <div v-for="day in weekdays" :key="day" class="dow">{{ day }}</div>
                <button v-for="date in cells" :key="dateKey(date)" class="cell" :class="cellClasses(date)" :aria-label="`${date.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' })}: ${daySummary(dateKey(date)).yes} available, ${daySummary(dateKey(date)).submitted} responded`" @pointerdown.prevent="paintStart(date)" @pointerenter="paintMove(date)" @click="selectDay(date)">
                    <span class="weekday-label">{{ date.toLocaleDateString('en-GB', { weekday: 'long' }) }}</span>
                    <span class="n">{{ date.getDate() }}</span>
                    <span class="cnt">{{ daySummary(dateKey(date)).yes }}/{{ daySummary(dateKey(date)).submitted }}</span>
                    <span v-if="consensusForDay(dateKey(date))" class="consensus-mark" :class="`consensus-${consensusForDay(dateKey(date))}`">{{ statusSymbol(consensusForDay(dateKey(date))) }}</span>
                    <span v-for="event in eventsForDate(dateKey(date)).slice(0, 2)" :key="event.id" class="ev" :class="`event-${event.color}`" :title="event.title">{{ event.repeatAnnually ? '↻ ' : '' }}{{ event.title }}</span>
                    <span v-if="eventsForDate(dateKey(date)).length > 2" class="more-events">+{{ eventsForDate(dateKey(date)).length - 2 }} more</span>
                    <span class="chips">
                        <span v-for="{ player, status } in statusesForDay(dateKey(date))" :key="player.id" class="chip" :class="[`chip-${status}`, { me: player.id === me }]" :title="`${player.name}: ${status}`">{{ initial(player.name) }}</span>
                    </span>
                </button>
            </div>

            <div class="leg legend"></div>
            <div v-if="syncError" class="sync-error" role="alert">{{ syncError }}</div>


                <div class="two">
                    <section class="panel day-panel">
                        <h2>{{ selectedTitle }}</h2>
                        <div v-if="!selected" class="msg"></div>
                        <template v-else>
                            <div v-for="{ player, status } in statusesForDay(selected)" :key="player.id" class="row">
                                <span class="chip detail-chip" :class="`chip-${status}`">{{ statusSymbol(status) }}</span>
                                <span>{{ player.name }}<span v-if="player.id === me"> (you)</span></span>
                                <span class="status-name">{{ status === 'none' ? 'No answer' : status === 'yes' ? 'Free' : status === 'maybe' ? 'Maybe' : 'Busy' }}</span>
                            </div>
                            <div v-for="event in selectedEvents" :key="event.id" class="event-editor">
                                <input v-model="getEventEdit(event).title" type="text" :aria-label="`Event title: ${event.title}`" maxlength="160" />
                                <select v-model="getEventEdit(event).color" :aria-label="`Colour for ${event.title}`">
                                    <option value="violet">Event</option><option value="blue">D&amp;D</option><option value="green">Birthday</option><option value="amber">Other</option>
                                </select>
                                <button class="btn" :disabled="eventSaving" @click="updateEvent(event)">Update</button>
                                <button class="remove-btn" :disabled="eventSaving" @click="removeEvent(event)">Remove</button>
                            </div>
                            <div class="row event-row">
                                <input v-model="newEventTitle" type="text" placeholder="Add event" aria-label="New event title" maxlength="160" @keydown.enter="saveEvent" />
                                <select v-model="newEventColor" aria-label="New event colour">
                                    <option value="violet">Event</option><option value="blue">D&amp;D</option><option value="green">Birthday</option><option value="amber">Other</option>
                                </select>
                                <button class="btn" :disabled="eventSaving" @click="saveEvent">{{ eventSaving ? 'Saving…' : 'Add event' }}</button>
                            </div>
                        </template>
                    </section>
                    <section class="panel availability-panel">
                        <h2>Fully available days</h2>
                        <p class="msg">All available dates for {{ visiblePlayers.length }} selected {{ visiblePlayers.length === 1 ? 'user' : 'users' }} in the next 30 days.</p>
                        <ul v-if="fullyAvailableDays.length" class="available-days">
                            <li v-for="day in fullyAvailableDays" :key="day.key">{{ day.date.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' }) }}</li>
                        </ul>
                        <p v-else class="msg">No fully available days found.</p>
                    </section>
                </div>

        </main>
    </AppLayout>
</template>

<style scoped>
.gulag-calendar {
    --cal-bg: var(--background); --cal-card: var(--card); --cal-ink: var(--foreground); --cal-muted: var(--muted-foreground);
    --cal-line: var(--border); --cal-yes: #2e9e5b; --cal-maybe: #e0a526; --cal-no: #d64545;
    --cal-none: var(--secondary); --cal-accent: var(--primary); --cal-accent-foreground: var(--primary-foreground);
    box-sizing: border-box; width: 100%; min-height: 100%; margin: 0; padding: 14px;
    background: var(--cal-bg); color: var(--cal-ink); font: 15px/1.4 system-ui, -apple-system, 'Segoe UI', sans-serif;
}
.gulag-calendar * { box-sizing: border-box; }
.gulag-calendar h1 { margin: 0 0 2px; font: 700 22px Georgia, serif; }
.sub { margin-bottom: 12px; color: var(--cal-muted); font-size: 13px; }
.bar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 10px; }
.brush button, .nav button { border: 2px solid var(--cal-line); border-radius: 10px; padding: 8px 12px; background: var(--cal-card); color: var(--cal-ink); font: inherit; cursor: pointer; }
.brush button.on { border-color: var(--cal-ink); font-weight: 700; }
.brush .brush-yes { border-left: 8px solid var(--cal-yes); }.brush .brush-maybe { border-left: 8px solid var(--cal-maybe); }.brush .brush-no { border-left: 8px solid var(--cal-no); }
.brush .invite { margin-left: auto; border-color: var(--cal-accent); background: var(--cal-accent); color: var(--cal-accent-foreground); }
.nav { justify-content: space-between; }
.member-filter { position: relative; z-index: 2; }
.member-filter summary { display: flex; align-items: center; gap: 8px; list-style: none; border: 2px solid var(--cal-line); border-radius: 10px; padding: 8px 12px; background: var(--cal-card); color: var(--cal-ink); font: inherit; cursor: pointer; }
.member-filter summary::-webkit-details-marker { display: none; }
.member-filter summary span { color: var(--cal-muted); font-size: 12px; }
.member-options { position: absolute; top: calc(100% + 5px); left: 0; display: grid; min-width: 210px; max-height: 280px; overflow-y: auto; gap: 2px; border: 1px solid var(--cal-line); border-radius: 10px; padding: 6px; background: var(--cal-card); box-shadow: 0 8px 24px rgb(0 0 0 / 14%); }
.member-option { display: flex; align-items: center; gap: 8px; border-radius: 6px; padding: 7px; color: var(--cal-ink); font-size: 13px; cursor: pointer; }
.member-option:hover { background: var(--cal-bg); }
.month-controls { display: flex; flex-wrap: wrap; align-items: center; justify-content: flex-end; gap: 8px; }
.view-toggle { display: inline-flex; gap: 2px; border: 1px solid var(--cal-line); border-radius: 10px; padding: 2px; }
.view-toggle button { border: 0; border-radius: 7px; padding: 6px 9px; background: transparent; color: var(--cal-ink); font: inherit; font-size: 13px; cursor: pointer; }
.view-toggle button.active { background: var(--cal-accent); color: var(--cal-accent-foreground); }
.nav b { min-width: 170px; text-align: center; font-size: 17px; }
.nav button { min-width: 42px; font-size: 18px; }.nav button:last-child { font-size: 14px; }
.grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 4px; touch-action: pan-y; user-select: none; }
.dow { padding: 2px; color: var(--cal-muted); text-align: center; font-size: 12px; }
.weekday-label { display: none; color: var(--cal-muted); font-size: 12px; }
.cell { position: relative; min-width: 0; min-height: 84px; overflow: hidden; border: 2px solid var(--cal-line); border-radius: 10px; padding: 4px; background: var(--cal-card); color: var(--cal-ink); text-align: left; cursor: pointer; }
.cell.outside { opacity: .4; }.cell.selected { border-color: var(--cal-accent); }.cell.today .n { border-radius: 6px; padding: 0 5px; background: var(--cal-accent); color: var(--cal-accent-foreground); }
.cell.personal-yes { background: color-mix(in srgb, var(--cal-yes) 17%, var(--cal-card)); }.cell.personal-maybe { background: color-mix(in srgb, var(--cal-maybe) 20%, var(--cal-card)); }.cell.personal-no { background: color-mix(in srgb, var(--cal-no) 15%, var(--cal-card)); }
.n { font-size: 13px; font-weight: 700; }.cnt { position: absolute; right: 5px; bottom: 4px; color: var(--cal-muted); font-size: 10px; }
.consensus-mark { position: absolute; top: 3px; right: 5px; display: inline-flex; width: 18px; height: 18px; align-items: center; justify-content: center; border-radius: 50%; background: var(--cal-card); font-size: 13px; font-weight: 800; line-height: 1; }
.consensus-yes { color: var(--cal-yes); }.consensus-maybe { color: var(--cal-maybe); }.consensus-no { color: var(--cal-no); }
.ev { display: block; overflow: hidden; border-radius: 3px; padding: 0 3px; font-size: 10px; font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
.event-violet { background: #eee5fa; color: #633b92; }.event-blue { background: #e2efff; color: #285d9b; }.event-green { background: #e2f4e8; color: #267543; }.event-amber { background: #fff1d2; color: #8e6100; }.event-rose { background: #fde5e8; color: #a23448; }
.more-events { display: block; color: var(--cal-muted); font-size: 9px; line-height: 1.2; }
.chips { display: flex; flex-wrap: wrap; gap: 2px; margin-top: 3px; }
.chip { display: inline-flex; width: 18px; height: 18px; flex: none; align-items: center; justify-content: center; border-radius: 5px; color: white; font-size: 10px; font-weight: 700; }
.chip-yes { background: var(--cal-yes); }.chip-maybe { background: var(--cal-maybe); }.chip-no { background: var(--cal-no); }.chip-none { background: var(--cal-none); color: var(--cal-muted); }
.chip.me { outline: 2px solid var(--cal-ink); outline-offset: 1px; }
.leg { color: var(--cal-muted); font-size: 12px; }.legend { margin-top: 6px; margin-bottom: 10px; }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.panel { min-width: 0; margin-top: 2px; border: 2px solid var(--cal-line); border-radius: 12px; padding: 12px; background: var(--cal-card); }
.panel h2 { margin: 0 0 8px; font-size: 16px; }.row { display: flex; align-items: center; gap: 8px; padding: 3px 0; font-size: 14px; }
.availability-panel .msg { margin: 0 0 8px; }
.available-days { display: grid; grid-template-columns: 1fr; gap: 6px; margin: 0; padding: 0; list-style: none; }
.available-days li { border-radius: 7px; padding: 7px 9px; background: color-mix(in srgb, var(--cal-yes) 12%, var(--cal-card)); color: var(--cal-ink); font-size: 13px; }
.detail-chip { width: 22px; height: 22px; font-size: 12px; }.status-name { margin-left: auto; color: var(--cal-muted); font-size: 12px; }
.event-row { margin-top: 8px; }.event-row input { flex: 1; }.panel input[type='text'], .panel select { min-width: 0; border: 2px solid var(--cal-line); border-radius: 8px; padding: 7px 9px; background: var(--cal-bg); color: var(--cal-ink); font: inherit; }
.event-editor { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-top: 6px; padding-top: 6px; border-top: 1px solid var(--cal-line); }.event-editor input { flex: 1; }
.btn { border: 0; border-radius: 8px; padding: 7px 12px; background: var(--cal-accent); color: var(--cal-accent-foreground); font: inherit; cursor: pointer; }.suggestion .btn { min-width: 92px; }
.btn:disabled, .remove-btn:disabled { cursor: wait; opacity: .65; }.remove-btn { border: 1px solid var(--cal-line); border-radius: 8px; padding: 6px 9px; background: var(--cal-card); color: var(--cal-no); font: inherit; cursor: pointer; }
.msg { color: var(--cal-muted); font-size: 13px; }.suggestion { min-height: 38px; }
.sync-error { margin: 0 0 10px; color: var(--cal-no); font-size: 13px; }
@media (max-width: 640px) {
    .gulag-calendar { padding: 12px 8px; }.two { grid-template-columns: 1fr; }
    .brush button, .nav button { min-height: 44px; padding: 8px 10px; }
    .nav { align-items: stretch; gap: 8px; }.member-filter { align-self: flex-end; }
    .month-controls { justify-content: space-between; gap: 5px; }.nav b { min-width: 0; flex: 1; font-size: 14px; }
    .view-toggle { flex: none; }.view-toggle button { min-height: 38px; padding: 5px 7px; }
    .grid { gap: 2px; }.dow { padding: 2px 0; font-size: 10px; }
    .cell { min-height: 72px; padding: 3px 2px; border-width: 1px; border-radius: 6px; }
    .n { font-size: 12px; }.cnt { top: auto; right: 2px; bottom: 3px; font-size: 9px; }
    .consensus-mark { top: 2px; right: 2px; width: 15px; height: 15px; font-size: 11px; }
    .chips, .more-events { display: none; }
    .ev { height: 4px; margin-top: 3px; padding: 0; border-radius: 3px; font-size: 0; }
    .week-view { display: flex; overflow-x: auto; overscroll-behavior-x: contain; scroll-snap-type: x mandatory; touch-action: pan-x pan-y; padding-bottom: 6px; }
    .week-view .dow { display: none; }
    .week-view .cell { width: 82vw; min-width: 82vw; flex: 0 0 82vw; scroll-snap-align: start; }
    .week-view .cell { min-height: 220px; padding: 10px; border-width: 2px; border-radius: 10px; }
    .week-view .weekday-label { display: block; margin-bottom: 2px; }
    .week-view .n { font-size: 18px; }.week-view .cnt { right: 10px; bottom: 10px; font-size: 12px; }
    .week-view .consensus-mark { top: 9px; right: 10px; width: 22px; height: 22px; font-size: 15px; }
    .week-view .chips { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 8px; padding-right: 30px; }
    .week-view .chip { width: 28px; height: 28px; font-size: 12px; }
    .week-view .ev { width: fit-content; max-width: 100%; height: auto; min-height: 24px; margin-top: 7px; padding: 3px 7px; font-size: 12px; }
    .week-view .more-events { display: block; font-size: 11px; }
    .panel { padding: 10px; }.event-editor, .event-row { align-items: stretch; }
    .event-editor input, .event-row input { min-height: 42px; flex-basis: 100%; }
    .event-editor select, .event-row select, .event-editor .btn, .event-editor .remove-btn, .event-row .btn { min-height: 42px; }
    .status-name { font-size: 11px; }.brush .invite { margin-left: 0; }
}
</style>

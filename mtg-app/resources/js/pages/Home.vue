<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, CalendarDays, Layers3, Gavel, LucidePlayingCardsFan, LogOut, Swords } from '@lucide/vue';

const sections = [
    {
        title: 'Magic: The Gathering',
        description: 'Deck management and Match Tracker.',
        href: '/stats',
        label: 'Open MTG',
        icon: LucidePlayingCardsFan,
        accent: 'section-mtg',
        external: false,
    },
    {
        title: 'Warhammer',
        description: 'Army Organizer and Stat Tracking.',
        href: '/warhammer/stats',
        label: 'Open Warhammer',
        icon: Gavel,
        accent: 'section-warhammer',
        external: false,
    },
    {
        title: 'Tools.',
        description: 'Tools.',
        href: '/tools/calendar',
        label: 'Tools.',
        icon: CalendarDays,
        accent: 'section-tools',
        external: false,
    },
    {
        title: 'Foundry VTT',
        description: 'Virtual Tabletop Link',
        href: 'https://foundry.raynboez.com',
        label: 'Open Foundry VTT',
        icon: Swords,
        accent: 'section-foundry',
        external: true,
    },
];
</script>

<template>
    <Head title="Home" />
    <main class="home-page min-h-screen bg-background px-5 py-10 text-foreground sm:px-8 sm:py-16">
        <div class="mx-auto max-w-6xl">
            <header class="mb-12 flex items-start justify-between gap-6">
                <div>
                    <div class="mb-5 flex h-11 w-11 items-center justify-center rounded-xl bg-primary text-primary-foreground">
                        <Layers3 class="h-5 w-5" />
                    </div>
                    <p class="mb-2 text-sm font-semibold uppercase tracking-[0.16em] text-muted-foreground">Raynboez.com</p>
                    <h1 class="text-4xl font-bold tracking-tight sm:text-5xl">Choose a section</h1>
                    <p class="mt-3 max-w-2xl text-base leading-7 text-muted-foreground">Pick a section to get started. Written (poorly) by Ben</p>
                </div>
                <Link :href="route('logout')" method="post" as="button" class="inline-flex shrink-0 items-center gap-2 rounded-lg border border-border bg-card px-4 py-2.5 text-sm font-medium text-card-foreground transition-colors hover:bg-muted">
                    <LogOut class="h-4 w-4" />
                    Log out
                </Link>
            </header>

            <section class="grid gap-5 md:grid-cols-2 lg:grid-cols-4" aria-label="Site sections">
                <template v-for="section in sections" :key="section.title">
                    <a
                        v-if="section.external"
                        :href="section.href"
                        class="section-card group"
                    >
                        <div class="mb-8 flex h-12 w-12 items-center justify-center rounded-xl section-icon" :class="section.accent">
                            <component :is="section.icon" class="h-6 w-6" />
                        </div>
                        <h2 class="text-xl font-semibold tracking-tight">{{ section.title }}</h2>
                        <p class="mt-2 min-h-14 text-sm leading-6 text-muted-foreground">{{ section.description }}</p>
                        <span class="mt-7 inline-flex items-center gap-2 text-sm font-semibold">
                            {{ section.label }}
                            <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                        </span>
                    </a>

                    <Link v-else :href="section.href" class="section-card group">
                        <div class="mb-8 flex h-12 w-12 items-center justify-center rounded-xl section-icon" :class="section.accent">
                            <component :is="section.icon" class="h-6 w-6" />
                        </div>
                        <h2 class="text-xl font-semibold tracking-tight">{{ section.title }}</h2>
                        <p class="mt-2 min-h-14 text-sm leading-6 text-muted-foreground">{{ section.description }}</p>
                        <span class="mt-7 inline-flex items-center gap-2 text-sm font-semibold">
                            {{ section.label }}
                            <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-1" />
                        </span>
                    </Link>
                </template>
            </section>
        </div>
    </main>
</template>

<style scoped>
.section-card {
    display: flex;
    min-height: 270px;
    flex-direction: column;
    border: 1px solid var(--border);
    border-radius: 1rem;
    padding: 1.5rem;
    background: var(--card);
    color: var(--card-foreground);
    box-shadow: 0 1px 2px rgb(15 23 42 / 5%);
    transition: border-color .18s ease, box-shadow .18s ease, transform .18s ease;
}
.section-card:hover { transform: translateY(-3px); border-color: var(--ring); box-shadow: 0 12px 28px rgb(15 23 42 / 9%); }
.section-icon { background: var(--secondary); color: var(--secondary-foreground); }
.section-mtg { background: color-mix(in srgb, #ec4899 13%, var(--card)); color: #be185d; }
.section-warhammer { background: color-mix(in srgb, #ea580c 13%, var(--card)); color: #c2410c; }
.section-tools { background: color-mix(in srgb, #2563eb 13%, var(--card)); color: #1d4ed8; }
.section-foundry { background: color-mix(in srgb, #df6705 13%, var(--card)); color: #dd8136; }
</style>
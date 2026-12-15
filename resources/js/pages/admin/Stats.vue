<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { computed, ref } from 'vue';
import ClicksChart from '@/components/links/ClicksChart.vue';
import Pagination from '@/components/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index } from '@/routes/admin/stats';
import { show } from '@/routes/links';
import type {
    AppStatsSummary,
    LinkUsage,
    Paginated,
    StatsFilters,
    UserUsage,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Estadísticas', href: index() }],
    },
});

const props = defineProps<{
    summary: AppStatsSummary;
    links: Paginated<LinkUsage> | null;
    users: Paginated<UserUsage> | null;
    filters: StatsFilters;
}>();

const search = ref(props.filters.search);

const ranges = [
    { value: 7, label: '7 días' },
    { value: 30, label: '30 días' },
    { value: 90, label: '90 días' },
    { value: 365, label: '1 año' },
];

const tabs: { value: StatsFilters['tab']; label: string }[] = [
    { value: 'links', label: 'Por link' },
    { value: 'users', label: 'Por usuario' },
];

const sorts = computed<{ value: StatsFilters['sort']; label: string }[]>(() => [
    { value: 'period', label: 'Clics del período' },
    { value: 'total', label: 'Clics totales' },
    {
        value: 'recent',
        label: props.filters.tab === 'users' ? 'Último link' : 'Último clic',
    },
]);

const cards = computed(() => {
    const s = props.summary;

    return [
        {
            label: 'Clics en el período',
            value: s.period_clicks,
            detail: `${number(s.total_clicks)} en total`,
        },
        {
            label: 'Visitantes únicos',
            value: s.unique_visitors,
            detail: 'en el período',
        },
        {
            label: 'Links',
            value: s.links,
            detail: `${number(s.new_links)} ${s.new_links === 1 ? 'nuevo' : 'nuevos'} en el período`,
        },
        {
            label: 'Usuarios',
            value: s.users,
            detail: `${number(s.new_users)} ${s.new_users === 1 ? 'nuevo' : 'nuevos'} · ${number(s.pending_users)} ${s.pending_users === 1 ? 'pendiente' : 'pendientes'}`,
        },
    ];
});

// Cambiar de pestaña, orden o búsqueda no toca las tarjetas ni el gráfico.
function visit(changes: Partial<StatsFilters>) {
    const next = {
        ...props.filters,
        search: search.value.trim(),
        ...changes,
    };

    router.get(
        index.url({
            query: {
                days: next.days,
                tab: next.tab,
                sort: next.sort,
                ...(next.search ? { search: next.search } : {}),
            },
        }),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only:
                changes.days === undefined ? ['links', 'users', 'filters'] : [],
        },
    );
}

function changeTab(tab: StatsFilters['tab']) {
    search.value = '';
    visit({ tab });
}

const numberFormat = new Intl.NumberFormat('es-AR');

function number(value: number | null) {
    return numberFormat.format(value ?? 0);
}

function displayUrl(url: string) {
    return url.replace(/^https?:\/\//, '');
}

function formatDate(value: string | null) {
    return value
        ? new Date(value).toLocaleDateString('es-AR', {
              day: '2-digit',
              month: 'short',
              year: 'numeric',
          })
        : '—';
}
</script>

<template>
    <Head title="Estadísticas" />

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 px-4 py-6">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
        >
            <h1 class="text-2xl font-semibold tracking-tight">Estadísticas</h1>
            <div
                class="flex gap-1 rounded-lg bg-muted p-1"
                role="group"
                aria-label="Período"
            >
                <button
                    v-for="range in ranges"
                    :key="range.value"
                    type="button"
                    class="flex-1 rounded-md px-3 py-1 text-sm whitespace-nowrap transition-colors sm:flex-none"
                    :class="
                        filters.days === range.value
                            ? 'bg-background font-medium shadow-sm'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    :aria-pressed="filters.days === range.value"
                    @click="visit({ days: range.value })"
                >
                    {{ range.label }}
                </button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            <div
                v-for="card in cards"
                :key="card.label"
                class="min-w-0 rounded-2xl border bg-card p-4"
            >
                <p class="text-sm text-muted-foreground">{{ card.label }}</p>
                <p class="mt-1 text-3xl font-semibold tabular-nums">
                    {{ number(card.value) }}
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ card.detail }}
                </p>
            </div>
        </div>

        <section class="rounded-2xl border bg-card p-4 md:p-6">
            <h2 class="mb-6 font-medium">Clics por día</h2>
            <ClicksChart :days="summary.per_day" />
        </section>

        <section class="flex min-w-0 flex-col gap-4">
            <div
                class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"
            >
                <div
                    class="flex gap-1 rounded-lg bg-muted p-1"
                    role="group"
                    aria-label="Ver estadísticas"
                >
                    <button
                        v-for="tab in tabs"
                        :key="tab.value"
                        type="button"
                        class="flex-1 rounded-md px-3 py-1.5 text-sm transition-colors lg:flex-none"
                        :class="
                            filters.tab === tab.value
                                ? 'bg-background font-medium shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        :aria-pressed="filters.tab === tab.value"
                        @click="changeTab(tab.value)"
                    >
                        {{ tab.label }}
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="text-muted-foreground">Ordenar por</span>
                    <div
                        class="flex flex-wrap gap-1 rounded-lg bg-muted p-1"
                        role="group"
                        aria-label="Ordenar por"
                    >
                        <button
                            v-for="sort in sorts"
                            :key="sort.value"
                            type="button"
                            class="rounded-md px-3 py-1.5 transition-colors"
                            :class="
                                filters.sort === sort.value
                                    ? 'bg-background font-medium shadow-sm'
                                    : 'text-muted-foreground hover:text-foreground'
                            "
                            :aria-pressed="filters.sort === sort.value"
                            @click="visit({ sort: sort.value })"
                        >
                            {{ sort.label }}
                        </button>
                    </div>
                </div>
            </div>

            <form
                class="flex min-w-0 gap-2"
                role="search"
                @submit.prevent="visit({})"
            >
                <div class="relative min-w-0 flex-1">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="search"
                        type="search"
                        :placeholder="
                            filters.tab === 'users'
                                ? 'Buscar por nombre o email'
                                : 'Buscar por código, URL o dueño'
                        "
                        aria-label="Buscar"
                        class="pl-9"
                    />
                </div>
                <Button type="submit" variant="outline">Buscar</Button>
            </form>

            <p
                v-if="(links ?? users)?.data.length === 0"
                class="rounded-2xl border bg-card p-8 text-center text-muted-foreground"
            >
                {{
                    filters.search
                        ? 'No hay resultados para la búsqueda.'
                        : 'Todavía no hay datos.'
                }}
            </p>

            <template v-else-if="links">
                <!-- Desktop: tabla -->
                <div
                    class="hidden overflow-hidden rounded-2xl border bg-card md:block"
                >
                    <table class="w-full table-fixed text-sm">
                        <thead
                            class="border-b bg-muted/50 text-left text-muted-foreground"
                        >
                            <tr>
                                <th class="w-[36%] px-4 py-3 font-medium">
                                    Link
                                </th>
                                <th class="w-[24%] px-4 py-3 font-medium">
                                    Dueño
                                </th>
                                <th
                                    class="w-[13%] px-4 py-3 text-right font-medium"
                                >
                                    Clics del período
                                </th>
                                <th
                                    class="w-[12%] px-4 py-3 text-right font-medium"
                                >
                                    Clics totales
                                </th>
                                <th
                                    class="w-[15%] px-4 py-3 text-right font-medium"
                                >
                                    Último clic
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="link in links.data" :key="link.id">
                                <td class="px-4 py-3">
                                    <Link
                                        :href="show(link.code)"
                                        class="block truncate font-medium hover:underline"
                                        >{{ displayUrl(link.short_url) }}</Link
                                    >
                                    <p
                                        class="truncate text-muted-foreground"
                                        :title="link.original_url"
                                    >
                                        {{ link.original_url }}
                                    </p>
                                </td>
                                <td class="px-4 py-3">
                                    <p class="truncate">{{ link.user.name }}</p>
                                    <p
                                        class="truncate text-muted-foreground"
                                        :title="link.user.email"
                                    >
                                        {{ link.user.email }}
                                    </p>
                                </td>
                                <td
                                    class="px-4 py-3 text-right font-medium tabular-nums"
                                >
                                    {{ number(link.period_clicks) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">
                                    {{ number(link.clicks_count) }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right text-muted-foreground"
                                >
                                    {{ formatDate(link.last_clicked_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile: tarjetas -->
                <ul class="flex flex-col gap-3 md:hidden">
                    <li
                        v-for="link in links.data"
                        :key="link.id"
                        class="rounded-2xl border bg-card p-4"
                    >
                        <Link
                            :href="show(link.code)"
                            class="block truncate font-medium hover:underline"
                            >{{ displayUrl(link.short_url) }}</Link
                        >
                        <p class="mt-1 truncate text-sm text-muted-foreground">
                            → {{ link.original_url }}
                        </p>
                        <p class="mt-2 truncate text-sm">
                            {{ link.user.name }}
                            <span class="text-muted-foreground"
                                >· {{ link.user.email }}</span
                            >
                        </p>
                        <dl class="mt-3 grid grid-cols-3 gap-2 text-sm">
                            <div>
                                <dt class="text-muted-foreground">Período</dt>
                                <dd class="font-medium tabular-nums">
                                    {{ number(link.period_clicks) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">Total</dt>
                                <dd class="tabular-nums">
                                    {{ number(link.clicks_count) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">
                                    Último clic
                                </dt>
                                <dd>{{ formatDate(link.last_clicked_at) }}</dd>
                            </div>
                        </dl>
                    </li>
                </ul>

                <Pagination :links="links.links" />
            </template>

            <template v-else-if="users">
                <!-- Desktop: tabla -->
                <div
                    class="hidden overflow-hidden rounded-2xl border bg-card md:block"
                >
                    <table class="w-full table-fixed text-sm">
                        <thead
                            class="border-b bg-muted/50 text-left text-muted-foreground"
                        >
                            <tr>
                                <th class="w-[32%] px-4 py-3 font-medium">
                                    Usuario
                                </th>
                                <th
                                    class="w-[10%] px-4 py-3 text-right font-medium"
                                >
                                    Links
                                </th>
                                <th
                                    class="w-[16%] px-4 py-3 text-right font-medium"
                                >
                                    Con clics en el período
                                </th>
                                <th
                                    class="w-[14%] px-4 py-3 text-right font-medium"
                                >
                                    Clics del período
                                </th>
                                <th
                                    class="w-[12%] px-4 py-3 text-right font-medium"
                                >
                                    Clics totales
                                </th>
                                <th
                                    class="w-[16%] px-4 py-3 text-right font-medium"
                                >
                                    Último link
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="user in users.data" :key="user.id">
                                <td class="px-4 py-3">
                                    <p class="truncate font-medium">
                                        {{ user.name }}
                                    </p>
                                    <p
                                        class="truncate text-muted-foreground"
                                        :title="user.email"
                                    >
                                        {{ user.email }}
                                    </p>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">
                                    {{ number(user.links_count) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">
                                    {{ number(user.clicked_links_count) }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right font-medium tabular-nums"
                                >
                                    {{ number(user.period_clicks) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">
                                    {{ number(user.total_clicks) }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right text-muted-foreground"
                                >
                                    {{ formatDate(user.last_link_at) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile: tarjetas -->
                <ul class="flex flex-col gap-3 md:hidden">
                    <li
                        v-for="user in users.data"
                        :key="user.id"
                        class="rounded-2xl border bg-card p-4"
                    >
                        <p class="truncate font-medium">{{ user.name }}</p>
                        <p class="truncate text-sm text-muted-foreground">
                            {{ user.email }}
                        </p>
                        <dl
                            class="mt-3 grid grid-cols-2 gap-x-2 gap-y-3 text-sm"
                        >
                            <div>
                                <dt class="text-muted-foreground">
                                    Clics del período
                                </dt>
                                <dd class="font-medium tabular-nums">
                                    {{ number(user.period_clicks) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">
                                    Clics totales
                                </dt>
                                <dd class="tabular-nums">
                                    {{ number(user.total_clicks) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">
                                    Links (con clics)
                                </dt>
                                <dd class="tabular-nums">
                                    {{ number(user.links_count) }} ({{
                                        number(user.clicked_links_count)
                                    }})
                                </dd>
                            </div>
                            <div>
                                <dt class="text-muted-foreground">
                                    Último link
                                </dt>
                                <dd>{{ formatDate(user.last_link_at) }}</dd>
                            </div>
                        </dl>
                    </li>
                </ul>

                <Pagination :links="users.links" />
            </template>
        </section>
    </div>
</template>

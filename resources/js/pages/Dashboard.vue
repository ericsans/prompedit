<script setup lang="ts">
import { computed, onBeforeUnmount, ref, Teleport, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    Coins,
    History,
    LayoutGrid,
    List,
    Loader2,
    Plus,
    Search,
    Sparkles,
    X,
} from '@lucide/vue';
import { dashboard } from '@/routes';

export interface ImageRecord {
    id: number | string;
    user_id: number;
    prompt: string;
    size?: string | null;
    resolution?: string | null;
    quality?: string | null;
    reference_image?: string | null;
    image_url?: string | null;
    status?: string | null;
    created_at?: string;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface PaginatedImages {
    data: ImageRecord[];
    links?: PaginationLink[];
    from?: number | null;
    to?: number | null;
    total?: number;
}

export interface DashboardFilters {
    search?: string;
    status?: string;
}

interface AuthUser {
    id: number;
    name: string;
    email: string;
    balance?: string | number | null;
}

const props = withDefaults(
    defineProps<{
        images?: ImageRecord[] | PaginatedImages;
        filters?: DashboardFilters;
    }>(),
    {
        images: () => [],
        filters: () => ({
            search: '',
            status: 'all',
        }),
    },
);

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const page = usePage<{
    auth?: {
        user?: AuthUser | null;
    };
}>();

const balanceDisplay = computed(() => {
    const rawBalance = page.props.auth?.user?.balance;
    if (rawBalance === null || rawBalance === undefined || rawBalance === '') {
        return '0.00';
    }

    const numeric = Number(rawBalance);
    return Number.isNaN(numeric) ? String(rawBalance) : numeric.toFixed(2);
});

const searchQuery = ref(props.filters?.search ?? '');
const statusFilter = ref(props.filters?.status || 'all');
const viewMode = ref<'grid' | 'list'>('grid');
const isTopUpOpen = ref(false);
const selectedPackage = ref(500);
const toppingUp = ref(false);

const creditPackages = [
    { amount: 500, label: '500¢', sublabel: '$5.00' },
    { amount: 1000, label: '1,000¢', sublabel: '$10.00' },
    { amount: 2500, label: '2,500¢', sublabel: '$25.00' },
    { amount: 5000, label: '5,000¢', sublabel: '$50.00' },
];

const statusOptions = [
    { value: 'all', label: 'All statuses' },
    { value: 'pending', label: 'Pending' },
    { value: 'processing', label: 'Processing' },
    { value: 'completed', label: 'Completed' },
    { value: 'failed', label: 'Failed' },
];

let debounceTimer: ReturnType<typeof setTimeout> | null = null;

function applyBackendFilters(options?: { immediate?: boolean }): void {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
        debounceTimer = null;
    }

    const runRequest = () => {
        const params: Record<string, string> = {};
        const trimmedSearch = searchQuery.value.trim();

        if (trimmedSearch !== '') {
            params.search = trimmedSearch;
        }

        if (statusFilter.value && statusFilter.value !== 'all') {
            params.status = statusFilter.value;
        }

        router.get(dashboard(), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    if (options?.immediate) {
        runRequest();
        return;
    }

    debounceTimer = setTimeout(runRequest, 300);
}

function handleBuyCredits() {
    if (toppingUp.value) return;

    router.post(
        '/credits/top-up',
        { amount: selectedPackage.value },
        {
            preserveScroll: true,
            onStart: () => {
                toppingUp.value = true;
            },
            onSuccess: () => {
                isTopUpOpen.value = false;
            },
            onFinish: () => {
                toppingUp.value = false;
            },
        },
    );
}

watch(searchQuery, () => {
    applyBackendFilters();
});

watch(statusFilter, () => {
    applyBackendFilters({ immediate: true });
});

onBeforeUnmount(() => {
    if (debounceTimer) {
        clearTimeout(debounceTimer);
    }
});

const isPaginated = computed(
    () => !Array.isArray(props.images) && Array.isArray(props.images?.data),
);

const imageItems = computed<ImageRecord[]>(() => {
    if (Array.isArray(props.images)) {
        return props.images;
    }

    return props.images?.data ?? [];
});

const paginationLinks = computed<PaginationLink[]>(() => {
    if (!isPaginated.value || !props.images || Array.isArray(props.images)) {
        return [];
    }

    const links = props.images.links ?? [];
    return links.length > 3 ? links : [];
});

const hasActiveFilter = computed(
    () =>
        searchQuery.value.trim() !== '' ||
        (statusFilter.value !== '' && statusFilter.value !== 'all'),
);
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col bg-neutral-950 px-5 py-4 text-foreground">
        <!-- Top Bar -->
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="text-sm font-semibold text-neutral-100">History</h1>

                <!-- Credit Balance Badge -->
                <div
                    class="inline-flex items-center gap-2 rounded-lg border border-[#a3e635]/30 bg-[#a3e635]/10 py-1 pr-1.5 pl-3 text-xs"
                >
                    <Coins class="size-3.5 text-[#a3e635]" />
                    <span class="text-neutral-400">Balance:</span>
                    <span class="font-mono font-semibold text-[#a3e635]">
                        {{ balanceDisplay }}
                    </span>

                    <button
                        type="button"
                        class="ml-1 inline-flex items-center gap-1 rounded-md bg-[#a3e635] px-2 py-0.5 text-[11px] font-bold text-black transition hover:bg-[#bef264] active:scale-[0.97]"
                        @click="isTopUpOpen = true"
                    >
                        <Plus class="size-3" />
                        <span>Buy</span>
                    </button>

                    <Link
                        href="/images/usage"
                        class="inline-flex items-center gap-1 rounded-md border border-[#a3e635]/30 bg-neutral-900/80 px-2 py-0.5 text-[11px] font-medium text-neutral-200 transition hover:border-[#a3e635]/60 hover:bg-neutral-800 hover:text-white"
                    >
                        <History class="size-3" />
                        <span>Usage</span>
                    </Link>
                </div>
            </div>

            <!-- Buy Credits Modal -->
            <Teleport to="body">
                <div
                    v-if="isTopUpOpen"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4 backdrop-blur-xs"
                    @click.self="isTopUpOpen = false"
                >
                    <div class="w-full max-w-md space-y-5 rounded-2xl border border-neutral-800 bg-neutral-950 p-6 shadow-2xl">
                        <div class="flex items-center justify-between">
                            <div>
                                <h2 class="text-base font-semibold text-neutral-100">Buy Credits</h2>
                                <p class="text-xs text-neutral-400">
                                    Select a top-up package to add to your balance.
                                </p>
                            </div>
                            <button
                                type="button"
                                class="rounded-lg p-1.5 text-neutral-400 transition hover:bg-neutral-900 hover:text-white"
                                @click="isTopUpOpen = false"
                            >
                                <X class="size-4" />
                            </button>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <button
                                v-for="pkg in creditPackages"
                                :key="pkg.amount"
                                type="button"
                                class="flex flex-col items-start rounded-xl border p-3.5 text-left transition"
                                :class="
                                    selectedPackage === pkg.amount
                                        ? 'border-[#a3e635] bg-[#a3e635]/10 text-white'
                                        : 'border-neutral-800 bg-neutral-900/40 text-neutral-300 hover:border-neutral-700'
                                "
                                @click="selectedPackage = pkg.amount"
                            >
                                <span class="font-mono text-sm font-bold text-[#a3e635]">
                                    {{ pkg.label }}
                                </span>
                                <span class="mt-0.5 text-xs text-neutral-400">
                                    {{ pkg.sublabel }}
                                </span>
                            </button>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button
                                type="button"
                                class="rounded-xl border border-neutral-800 px-4 py-2 text-xs font-medium text-neutral-300 transition hover:bg-neutral-900"
                                @click="isTopUpOpen = false"
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                :disabled="toppingUp"
                                class="rounded-xl bg-[#a3e635] px-4 py-2 text-xs font-bold tracking-wider text-black uppercase transition hover:bg-[#bef264] disabled:opacity-50"
                                @click="handleBuyCredits"
                            >
                                {{ toppingUp ? 'Processing...' : 'Continue' }}
                            </button>
                        </div>
                    </div>
                </div>
            </Teleport>

            <div class="flex flex-wrap items-center gap-2.5">
                <div class="flex items-center rounded-lg border border-neutral-800 bg-neutral-900/70 p-0.5">
                    <button
                        type="button"
                        aria-label="Grid view"
                        :class="[
                            'rounded-md p-1.5 transition',
                            viewMode === 'grid'
                                ? 'bg-neutral-800 text-neutral-100'
                                : 'text-neutral-500 hover:text-neutral-300',
                        ]"
                        @click="viewMode = 'grid'"
                    >
                        <LayoutGrid class="size-3.5" />
                    </button>
                    <button
                        type="button"
                        aria-label="List view"
                        :class="[
                            'rounded-md p-1.5 transition',
                            viewMode === 'list'
                                ? 'bg-neutral-800 text-neutral-100'
                                : 'text-neutral-500 hover:text-neutral-300',
                        ]"
                        @click="viewMode = 'list'"
                    >
                        <List class="size-3.5" />
                    </button>
                </div>

                <div class="relative w-48 sm:w-56">
                    <Search class="pointer-events-none absolute top-1/2 left-3 size-3.5 -translate-y-1/2 text-neutral-500" />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search prompts..."
                        class="w-full rounded-lg border border-neutral-800 bg-neutral-900/60 py-1.5 pr-3 pl-8 text-xs text-neutral-200 placeholder:text-neutral-500 focus:border-neutral-700 focus:outline-none"
                    />
                </div>

                <select
                    v-model="statusFilter"
                    aria-label="Filter by status"
                    class="rounded-lg border border-neutral-800 bg-neutral-900/60 px-2.5 py-1.5 text-xs text-neutral-200 focus:border-neutral-700 focus:outline-none"
                >
                    <option
                        v-for="option in statusOptions"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
            </div>
        </div>

        <!-- Empty State -->
        <div
            v-if="imageItems.length === 0"
            class="flex min-h-65 w-full flex-col items-center justify-center rounded-xl border border-neutral-800/80 bg-neutral-900/30 px-6 py-16 text-center"
        >
            <Sparkles class="mb-3 size-5 text-[#a3e635]" />
            <h2 class="text-sm font-semibold text-neutral-100">
                {{ hasActiveFilter ? 'No matching generations' : 'No generations yet' }}
            </h2>
            <p class="mt-1.5 max-w-sm text-xs leading-relaxed text-neutral-400">
                {{
                    hasActiveFilter
                        ? 'Try another search term or status filter to see matching prompts.'
                        : 'Write a prompt in the composer and press Generate. Every result shows up here first.'
                }}
            </p>
        </div>

        <!-- Saved Generations -->
        <div
            v-else
            :class="[
                viewMode === 'grid'
                    ? 'grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4'
                    : 'flex flex-col gap-3',
            ]"
        >
            <Link
                v-for="item in imageItems"
                :key="item.id"
                :href="`/images/${item.id}`"
                class="group block overflow-hidden rounded-xl border border-neutral-800 bg-neutral-900/40 transition hover:border-neutral-700 hover:bg-neutral-900/70 focus-visible:ring-2 focus-visible:ring-[#a3e635] focus-visible:outline-none"
            >
                <div
                    :class="[
                        viewMode === 'grid'
                            ? 'flex flex-col'
                            : 'flex items-center justify-between gap-4 p-3',
                    ]"
                >
                    <!-- Thumbnail or Placeholder -->
                    <div
                        :class="[
                            'overflow-hidden bg-neutral-900',
                            viewMode === 'grid'
                                ? 'aspect-square w-full'
                                : 'size-14 shrink-0 rounded-lg',
                        ]"
                    >
                        <img
                            v-if="item.image_url"
                            :src="item.image_url"
                            :alt="item.prompt"
                            class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]"
                        />

                        <!-- Empty / Pending / Failed Placeholder -->
                        <div
                            v-else
                            class="flex h-full w-full flex-col items-center justify-center gap-2 bg-neutral-900/80 p-3 text-center"
                        >
                            <template v-if="item.status === 'failed'">
                                <AlertCircle class="size-5 text-red-400" />
                                <span v-if="viewMode === 'grid'" class="text-xs font-medium text-red-400">
                                    Generation failed
                                </span>
                            </template>

                            <template v-else>
                                <Loader2 class="size-5 animate-spin text-neutral-400" />
                                <span v-if="viewMode === 'grid'" class="text-xs font-medium text-neutral-400">
                                    Processing...
                                </span>
                            </template>
                        </div>
                    </div>

                    <div :class="viewMode === 'grid' ? 'p-3.5' : 'min-w-0 flex-1'">
                        <p class="line-clamp-2 text-xs font-medium text-neutral-100 transition group-hover:text-white">
                            {{ item.prompt }}
                        </p>

                        <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-neutral-400">
                            <span v-if="item.size || item.resolution">
                                {{ item.size || item.resolution }}
                            </span>
                            <span v-if="item.quality" class="capitalize">
                                · {{ item.quality }}
                            </span>
                            <span
                                v-if="item.status"
                                class="rounded px-1.5 py-0.5 text-[10px] capitalize"
                                :class="{
                                    'bg-emerald-500/10 text-emerald-400': item.status === 'succeeded',
                                    'bg-amber-500/10 text-amber-400': item.status === 'processing',
                                    'bg-sky-500/10 text-sky-400': item.status === 'queued',
                                    'bg-red-500/10 text-red-400': item.status === 'failed',
                                    'bg-neutral-800 text-neutral-300': !['queued', 'processing', 'succeeded', 'failed'].includes(item.status),
                                }"
                            >
                                {{ item.status }}
                            </span>
                        </div>
                    </div>
                </div>
            </Link>
        </div>

        <!-- Pagination Bar -->
        <div
            v-if="paginationLinks.length > 0 && !Array.isArray(props.images)"
            class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-neutral-800/80 pt-4 text-xs text-neutral-400"
        >
            <span v-if="props.images?.total !== undefined">
                Showing {{ props.images.from ?? 0 }}–{{ props.images.to ?? 0 }} of {{ props.images.total }}
            </span>

            <nav aria-label="Pagination" class="flex flex-wrap items-center gap-1">
                <template v-for="(link, index) in paginationLinks" :key="index">
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        preserve-scroll
                        :class="[
                            'rounded-lg border px-2.5 py-1.5 text-xs font-medium transition',
                            link.active
                                ? 'border-[#a3e635]/50 bg-[#a3e635]/15 text-[#a3e635]'
                                : 'border-neutral-800 bg-neutral-900/50 text-neutral-300 hover:bg-neutral-800/70 hover:text-neutral-100',
                        ]"
                    >
                        <span v-html="link.label" />
                    </Link>
                    <span
                        v-else
                        :class="[
                            'cursor-not-allowed rounded-lg border border-neutral-800/60 bg-neutral-900/20 px-2.5 py-1.5 text-xs text-neutral-600',
                        ]"
                    >
                        <span v-html="link.label" />
                    </span>
                </template>
            </nav>
        </div>
    </div>
</template>

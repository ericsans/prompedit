<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import { logout } from '@/routes/admin';
import { Head, Link } from '@inertiajs/vue3';
import { Coins, Image as ImageIcon, LogOut, ShieldCheck, Sparkles, Users } from '@lucide/vue';
import { computed } from 'vue';

interface CustomerItem {
    id: number;
    name: string;
    email: string;
    balance: string;
    created_at?: string;
}

interface AdminImageItem {
    id: number | string;
    user_id: number;
    prompt: string;
    size?: string | null;
    quality?: string | null;
    status?: string | null;
    image_url?: string | null;
    usage_total_tokens?: number | null;
    rate_total?: string | number | null;
    created_at?: string;
    user?: {
        id: number;
        name: string;
        email: string;
    } | null;
}

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

interface Paginator<T> {
    data: T[];
    links?: PaginationLink[];
}

interface DashboardStats {
    customersCount: number;
    totalCustomerBalance: string;
    imagesCount: number;
    totalTokens: number;
    totalBilling: string;
}

const props = withDefaults(
    defineProps<{
        stats?: DashboardStats;
        customers?: Paginator<CustomerItem>;
        recentImages?: Paginator<AdminImageItem>;
    }>(),
    {
        stats: () => ({
            customersCount: 0,
            totalCustomerBalance: '0.00',
            imagesCount: 0,
            totalTokens: 0,
            totalBilling: '0.00',
        }),
        customers: () => ({ data: [], links: [] }),
        recentImages: () => ({ data: [], links: [] }),
    },
);

defineOptions({
    layout: AdminLayout,
});

function visibleLinks(links?: PaginationLink[]): PaginationLink[] {
    if (!links || links.length <= 3) {
        return [];
    }

    return links;
}

function formatBilled(rateTotal: string | number | null | undefined): string {
    const numeric = Number(rateTotal ?? 0);
    return Number.isNaN(numeric) ? '0.00' : (numeric * 1.25).toFixed(7);
}
</script>

<template>
    <Head title="Admin Dashboard" />

    <div class="min-h-screen bg-[#0a0a0a] px-6 py-6 text-[#EDEDEC]">
        <div class="mx-auto max-w-7xl space-y-6">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-neutral-800 pb-4">
                <div>
                    <div class="mb-1.5 inline-flex items-center gap-2 rounded-sm border border-[#FF4433]/30 bg-[#1D0002] px-2.5 py-0.5 text-xs font-medium text-[#FF4433]">
                        <ShieldCheck class="size-3.5" />
                        <span>Admin Control Center</span>
                    </div>
                    <h1 class="text-lg font-semibold text-neutral-100">Admin Dashboard</h1>
                </div>

                <div class="flex items-center gap-3">
                    <Link
                        :href="logout()"
                        method="post"
                        as="button"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-800 bg-neutral-900 px-3 py-1.5 text-xs font-medium text-neutral-300 transition hover:border-red-500/40 hover:bg-red-950/30 hover:text-red-300"
                    >
                        <LogOut class="size-3.5" />
                        <span>Sign out</span>
                    </Link>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-neutral-800 bg-[#161615] p-4">
                    <div class="flex items-center justify-between text-xs text-neutral-400">
                        <span>Customers</span>
                        <Users class="size-4 text-neutral-500" />
                    </div>
                    <p class="mt-2 text-xl font-semibold text-neutral-100">
                        {{ props.stats.customersCount }}
                    </p>
                </div>

                <div class="rounded-xl border border-neutral-800 bg-[#161615] p-4">
                    <div class="flex items-center justify-between text-xs text-neutral-400">
                        <span>Total Customer Balance</span>
                        <Coins class="size-4 text-[#a3e635]" />
                    </div>
                    <p class="mt-2 text-xl font-semibold text-[#a3e635]">
                        {{ props.stats.totalCustomerBalance }}
                    </p>
                </div>

                <div class="rounded-xl border border-neutral-800 bg-[#161615] p-4">
                    <div class="flex items-center justify-between text-xs text-neutral-400">
                        <span>Generations</span>
                        <ImageIcon class="size-4 text-neutral-500" />
                    </div>
                    <p class="mt-2 text-xl font-semibold text-neutral-100">
                        {{ props.stats.imagesCount }}
                    </p>
                </div>

                <div class="rounded-xl border border-neutral-800 bg-[#161615] p-4">
                    <div class="flex items-center justify-between text-xs text-neutral-400">
                        <span>Total Tokens / Billing</span>
                        <Sparkles class="size-4 text-neutral-500" />
                    </div>
                    <p class="mt-2 text-sm font-semibold text-neutral-100">
                        {{ props.stats.totalTokens }} tokens
                    </p>
                    <p class="mt-0.5 text-xs text-neutral-400">
                        Rate total: {{ props.stats.totalBilling }}
                    </p>
                </div>
            </div>

            <!-- Customers & Balance Table -->
            <section class="rounded-xl border border-neutral-800 bg-[#161615] p-4 sm:p-5">
                <h2 class="mb-4 text-sm font-semibold text-neutral-100">Customers & Balances</h2>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-neutral-800 text-neutral-400">
                            <tr>
                                <th class="pb-2.5 font-medium">Name</th>
                                <th class="pb-2.5 font-medium">Email</th>
                                <th class="pb-2.5 text-right font-medium">Balance</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-800/70">
                            <tr v-for="customer in props.customers.data" :key="customer.id">
                                <td class="py-2.5 font-medium text-neutral-100">{{ customer.name }}</td>
                                <td class="py-2.5 text-neutral-400">{{ customer.email }}</td>
                                <td class="py-2.5 text-right font-mono text-[#a3e635]">
                                    {{ customer.balance }}
                                </td>
                            </tr>
                            <tr v-if="props.customers.data.length === 0">
                                <td colspan="3" class="py-6 text-center text-neutral-500">
                                    No customer accounts found.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <nav
                    v-if="visibleLinks(props.customers.links).length > 0"
                    class="mt-4 flex flex-wrap gap-1"
                >
                    <template v-for="(link, idx) in visibleLinks(props.customers.links)" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            :class="[
                                'rounded-md border px-2.5 py-1 text-xs transition',
                                link.active
                                    ? 'border-[#a3e635]/50 bg-[#a3e635]/15 text-[#a3e635]'
                                    : 'border-neutral-800 bg-neutral-900 text-neutral-300 hover:bg-neutral-800',
                            ]"
                        >
                            <span v-html="link.label" />
                        </Link>
                    </template>
                </nav>
            </section>

            <!-- Recent Generations -->
            <section class="rounded-xl border border-neutral-800 bg-[#161615] p-4 sm:p-5">
                <h2 class="mb-4 text-sm font-semibold text-neutral-100">Recent Generations</h2>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-neutral-800 text-neutral-400">
                            <tr>
                                <th class="pb-2.5 font-medium">Prompt</th>
                                <th class="pb-2.5 font-medium">User</th>
                                <th class="pb-2.5 font-medium">Status</th>
                                <th class="pb-2.5 text-right font-medium">Tokens</th>
                                <th class="pb-2.5 text-right font-medium">Rate Total</th>
                                <th class="pb-2.5 text-right font-medium">Billed</th>
                                <th class="pb-2.5 text-right font-medium">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-800/70">
                            <tr v-for="img in props.recentImages.data" :key="img.id">
                                <td class="max-w-xs truncate py-2.5 font-medium text-neutral-100">
                                    {{ img.prompt }}
                                </td>
                                <td class="py-2.5 text-neutral-400">
                                    {{ img.user?.name ?? `User #${img.user_id}` }}
                                </td>
                                <td class="py-2.5">
                                    <span class="rounded bg-neutral-800 px-1.5 py-0.5 text-[11px] text-neutral-300">
                                        {{ img.status ?? 'queued' }}
                                    </span>
                                </td>
                                <td class="py-2.5 text-right font-mono text-neutral-300">
                                    {{ img.usage_total_tokens ?? 0 }}
                                </td>
                                <td class="py-2.5 text-right font-mono text-neutral-300">
                                    {{ img.rate_total ?? '0.00' }}
                                </td>
                                <td class="py-2.5 text-right font-mono font-semibold text-[#a3e635]">
                                    {{ formatBilled(img.rate_total) }}
                                </td>
                                <td class="py-2.5 text-right">
                                    <Link
                                        :href="`/admin/images/${img.id}`"
                                        class="inline-flex items-center gap-1 rounded-md border border-neutral-800 bg-neutral-900 px-2.5 py-1 text-[11px] font-medium text-neutral-200 transition hover:border-neutral-700 hover:bg-neutral-800 hover:text-white"
                                    >
                                        <span>View</span>
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="props.recentImages.data.length === 0">
                                <td colspan="5" class="py-6 text-center text-neutral-500">
                                    No generations recorded yet.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <nav
                    v-if="visibleLinks(props.recentImages.links).length > 0"
                    class="mt-4 flex flex-wrap gap-1"
                >
                    <template v-for="(link, idx) in visibleLinks(props.recentImages.links)" :key="idx">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            preserve-scroll
                            :class="[
                                'rounded-md border px-2.5 py-1 text-xs transition',
                                link.active
                                    ? 'border-[#a3e635]/50 bg-[#a3e635]/15 text-[#a3e635]'
                                    : 'border-neutral-800 bg-neutral-900 text-neutral-300 hover:bg-neutral-800',
                            ]"
                        >
                            <span v-html="link.label" />
                        </Link>
                    </template>
                </nav>
            </section>
        </div>
    </div>
</template>

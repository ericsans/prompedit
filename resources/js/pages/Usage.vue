<script setup lang="ts">
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BrainCircuit,
    Image as ImageIcon,
    Sparkles,
    Type,
} from '@lucide/vue';
import { dashboard } from '@/routes';
import type { PixelforgePricing } from '@/components/ui/sidebar/SidebarGenerateContent.vue';
import AdminLayout from '@/layouts/AdminLayout.vue';

export interface DailyUsageRow {
    date: string;
    total_images: number | string;
    total_input_text_tokens: number | string;
    total_input_image_tokens: number | string;
    total_output_tokens: number | string;
    total_reasoning_tokens: number | string;
    amount: number | string;
}

const props = withDefaults(
    defineProps<{
        dailyUsage?: DailyUsageRow[];
        period?: {
            from: string;
            to: string;
        };
    }>(),
    {
        dailyUsage: () => [],
    },
);

defineOptions({
    layout: AdminLayout,
});

const page = usePage<{
    pixelforge_pricing?: PixelforgePricing | null;
}>();

const rateCards = computed(() => {
    const rates = page.props.pixelforge_pricing?.rates;
    const markup = 1.25;

    return [
        {
            label: 'Input Text',
            rate: Number(rates?.input_text_tokens ?? 5) * markup,
            unit: 'per 1M tokens',
            icon: Type,
        },
        {
            label: 'Input Image',
            rate: Number(rates?.input_image_tokens ?? 10) * markup,
            unit: 'per 1M tokens',
            icon: ImageIcon,
        },
        {
            label: 'Output',
            rate: Number(rates?.output_tokens ?? 40) * markup,
            unit: 'per 1M tokens',
            icon: Sparkles,
        },
        {
            label: 'Reasoning',
            rate: Number(rates?.reasoning_tokens ?? 12.5) * markup,
            unit: 'per 1M tokens',
            icon: BrainCircuit,
        },
    ];
});

const totals = computed(() => {
    return props.dailyUsage.reduce(
        (acc, row) => {
            acc.images += Number(row.total_images ?? 0);
            acc.inputText += Number(row.total_input_text_tokens ?? 0);
            acc.inputImage += Number(row.total_input_image_tokens ?? 0);
            acc.output += Number(row.total_output_tokens ?? 0);
            acc.reasoning += Number(row.total_reasoning_tokens ?? 0);
            acc.amount += Number(row.amount ?? 0);
            return acc;
        },
        {
            images: 0,
            inputText: 0,
            inputImage: 0,
            output: 0,
            reasoning: 0,
            amount: 0,
        },
    );
});

function formatDate(dateStr: string): string {
    if (!dateStr) return '—';
    return new Date(`${dateStr}T00:00:00`).toLocaleDateString(undefined, {
        dateStyle: 'medium',
    });
}

function formatNumber(val: number | string | null | undefined): string {
    return Number(val ?? 0).toLocaleString();
}

function formatDecimal(val: number | string | null | undefined): string {
    const num = Number(val ?? 0);
    return Number.isNaN(num) ? '0.0000000' : num.toFixed(7);
}
</script>

<template>
    <Head title="Usage History" />

    <div class="space-y-6 p-4 sm:p-6">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <Link
                    :href="dashboard()"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-800 bg-neutral-900/40 px-3 py-1.5 text-xs font-medium text-neutral-300 transition hover:border-neutral-700 hover:text-white"
                >
                    <ArrowLeft class="size-3.5" />
                    <span>Dashboard</span>
                </Link>

                <div>
                    <h1 class="text-base font-semibold text-neutral-100">Usage History</h1>
                    <p v-if="period" class="text-xs text-neutral-400">
                        {{ period.from }} to {{ period.to }} (Last 30 days)
                    </p>
                </div>
            </div>
        </div>

        <!-- 4 Pricing Rate Cards -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div
                v-for="card in rateCards"
                :key="card.label"
                class="rounded-xl border border-neutral-800 bg-neutral-900/40 p-4"
            >
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-neutral-400">
                        {{ card.label }}
                    </span>
                    <component :is="card.icon" class="size-4 text-neutral-500" />
                </div>

                <div class="mt-2 flex items-baseline gap-1.5">
                    <span class="font-mono text-xl font-bold text-neutral-100">
                        ${{ Number(card.rate).toFixed(2) }}
                    </span>
                    <span class="text-[11px] text-neutral-500">
                        {{ card.unit }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Daily Usage Table -->
        <div class="overflow-hidden rounded-xl border border-neutral-800 bg-neutral-900/40">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-neutral-800 bg-neutral-900/60 text-neutral-400">
                        <tr>
                            <th class="px-4 py-3 font-medium">Date</th>
                            <th class="px-4 py-3 text-right font-medium">Generations</th>
                            <th class="px-4 py-3 text-right font-medium">Input Text</th>
                            <th class="px-4 py-3 text-right font-medium">Input Image</th>
                            <th class="px-4 py-3 text-right font-medium">Output</th>
                            <th class="px-4 py-3 text-right font-medium">Reasoning</th>
                            <th class="px-4 py-3 text-right font-medium">Billed</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-neutral-800/70">
                        <tr
                            v-for="row in dailyUsage"
                            :key="row.date"
                            class="transition hover:bg-neutral-900/60"
                        >
                            <td class="px-4 py-3 font-medium whitespace-nowrap text-neutral-100">
                                {{ formatDate(row.date) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-neutral-200">
                                {{ formatNumber(row.total_images) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-neutral-300">
                                {{ formatNumber(row.total_input_text_tokens) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-neutral-300">
                                {{ formatNumber(row.total_input_image_tokens) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-neutral-300">
                                {{ formatNumber(row.total_output_tokens) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-neutral-300">
                                {{ formatNumber(row.total_reasoning_tokens) }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-[#a3e635]">
                                {{ formatDecimal(row.amount) }}
                            </td>
                        </tr>

                        <tr v-if="dailyUsage.length === 0">
                            <td colspan="7" class="py-10 text-center text-neutral-500">
                                No succeeded generations in the last 30 days.
                            </td>
                        </tr>
                    </tbody>

                    <tfoot
                        v-if="dailyUsage.length > 0"
                        class="border-t border-neutral-800 bg-neutral-900/50 font-semibold"
                    >
                        <tr>
                            <td class="px-4 py-3 text-neutral-200">30-Day Total</td>
                            <td class="px-4 py-3 text-right font-mono text-neutral-100">
                                {{ totals.images.toLocaleString() }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-neutral-200">
                                {{ totals.inputText.toLocaleString() }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-neutral-200">
                                {{ totals.inputImage.toLocaleString() }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-neutral-200">
                                {{ totals.output.toLocaleString() }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-neutral-200">
                                {{ totals.reasoning.toLocaleString() }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-[#a3e635]">
                                {{ totals.amount.toFixed(7) }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</template>

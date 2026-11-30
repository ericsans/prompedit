<script setup lang="ts">
import AdminLayout from '@/layouts/AdminLayout.vue';
import admin from '@/routes/admin';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

export interface ImageDetail {
    id: number | string;
    user_id: number;
    user?: {
        id: number;
        name: string;
        email: string;
    } | null;
    generation_id: string | null;
    prompt: string;
    size: string;
    quality: string;
    status: string;
    image_url: string | null;
    image_url_expires_at: string | null;
    usage_input_text_tokens: number | null;
    usage_input_image_tokens: number | null;
    usage_output_tokens: number | null;
    usage_reasoning_tokens: number | null;
    usage_total_tokens: number | null;
    rate_input_text_tokens: string | number | null;
    rate_input_image_tokens: string | number | null;
    rate_output_tokens: string | number | null;
    rate_reasoning_tokens: string | number | null;
    rate_total?: string | number | null;
    created_at: string;
    completed_at: string | null;
}

defineOptions({
    layout: AdminLayout,
});

const props = defineProps<{
    image: ImageDetail;
}>();

function formatDecimal(value: string | number | null | undefined): string {
    if (value === null || value === undefined || value === '') {
        return '0.00';
    }
    const numeric = Number(value);
    return Number.isNaN(numeric) ? '0.00' : numeric.toFixed(7);
}

const billedTotal = computed(() => {
    const base = Number(props.image.rate_total ?? 0);
    if (Number.isNaN(base)) {
        return '0.00';
    }
    return (base * 1.25).toFixed(7);
});
</script>

<template>
    <div class="mx-auto max-w-5xl space-y-6 p-6">
        <div class="flex items-center justify-between">
            <Link
                :href="admin.dashboard()"
                class="text-sm text-neutral-400 transition hover:text-foreground"
            >
                ← Back to Gallery
            </Link>

            <span
                class="rounded-full px-3 py-1 text-xs font-medium uppercase"
                :class="{
                    'bg-emerald-500/10 text-emerald-400': image.status === 'succeeded',
                    'bg-amber-500/10 text-amber-400': image.status === 'processing',
                    'bg-sky-500/10 text-sky-400': image.status === 'queued',
                    'bg-red-500/10 text-red-400': image.status === 'failed',
                    'bg-neutral-800 text-neutral-300': !['queued', 'processing', 'succeeded', 'failed'].includes(image.status),
                }"
            >
                {{ image.status }}
            </span>
        </div>

        <div class="grid gap-8 lg:grid-cols-3">
            <!-- Image Preview -->
            <div class="overflow-hidden rounded-2xl border border-neutral-800 bg-neutral-900/40 lg:col-span-2">
                <img
                    v-if="image.image_url"
                    :src="image.image_url"
                    :alt="image.prompt"
                    class="h-auto w-full object-contain"
                />
                <div
                    v-else
                    class="flex aspect-square items-center justify-center text-sm text-neutral-500"
                >
                    {{ image.status === 'failed' ? 'Generation failed.' : 'Image is still generating...' }}
                </div>
            </div>

            <!-- Metadata, Usage & Rate Breakdown -->
            <div class="space-y-6 rounded-2xl border border-neutral-800 bg-neutral-900/40 p-5">
                <!-- Customer Info (Admin) -->
                <div v-if="image.user" class="space-y-1 border-b border-neutral-800 pb-4">
                    <h2 class="text-xs font-medium tracking-wider text-neutral-400 uppercase">Customer</h2>
                    <p class="text-sm font-medium text-foreground">{{ image.user.name }}</p>
                    <p class="text-xs text-neutral-400">{{ image.user.email }}</p>
                </div>

                <!-- Prompt -->
                <div class="space-y-1.5">
                    <h2 class="text-xs font-medium tracking-wider text-neutral-400 uppercase">Prompt</h2>
                    <p class="text-sm leading-relaxed text-foreground">{{ image.prompt }}</p>
                </div>

                <!-- Basic Specs -->
                <div class="grid grid-cols-2 gap-4 border-t border-neutral-800 pt-4 text-sm">
                    <div>
                        <span class="block text-xs text-neutral-400">Size</span>
                        <span class="font-medium">{{ image.size }}</span>
                    </div>
                    <div>
                        <span class="block text-xs text-neutral-400">Quality</span>
                        <span class="font-medium capitalize">{{ image.quality }}</span>
                    </div>
                    <div class="col-span-2">
                        <span class="block text-xs text-neutral-400">Generation ID</span>
                        <span class="block truncate font-mono text-xs text-neutral-400">
                            {{ image.generation_id || '—' }}
                        </span>
                    </div>
                </div>

                <!-- Usage & Rate Breakdown -->
                <div class="space-y-2.5 border-t border-neutral-800 pt-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-medium tracking-wider text-neutral-400 uppercase">
                            Usage & Rates
                        </h3>
                        <span class="font-mono text-xs text-neutral-400">per 1M tokens</span>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-neutral-800 bg-neutral-950/50 text-xs">
                        <table class="w-full text-left">
                            <thead class="border-b border-neutral-800 bg-neutral-900/60 text-[11px] text-neutral-400">
                                <tr>
                                    <th class="px-3 py-2 font-medium">Type</th>
                                    <th class="px-3 py-2 text-right font-medium">Tokens</th>
                                    <th class="px-3 py-2 text-right font-medium">Rate</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-800/70">
                                <tr>
                                    <td class="px-3 py-2 text-neutral-300">Input Text</td>
                                    <td class="px-3 py-2 text-right font-mono text-neutral-200">
                                        {{ (image.usage_input_text_tokens ?? 0).toLocaleString() }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono text-neutral-400">
                                        ${{ formatDecimal(image.rate_input_text_tokens) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="px-3 py-2 text-neutral-300">Input Image</td>
                                    <td class="px-3 py-2 text-right font-mono text-neutral-200">
                                        {{ (image.usage_input_image_tokens ?? 0).toLocaleString() }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono text-neutral-400">
                                        ${{ formatDecimal(image.rate_input_image_tokens) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="px-3 py-2 text-neutral-300">Output</td>
                                    <td class="px-3 py-2 text-right font-mono text-neutral-200">
                                        {{ (image.usage_output_tokens ?? 0).toLocaleString() }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono text-neutral-400">
                                        ${{ formatDecimal(image.rate_output_tokens) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="px-3 py-2 text-neutral-300">Reasoning</td>
                                    <td class="px-3 py-2 text-right font-mono text-neutral-200">
                                        {{ (image.usage_reasoning_tokens ?? 0).toLocaleString() }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono text-neutral-400">
                                        ${{ formatDecimal(image.rate_reasoning_tokens) }}
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot class="border-t border-neutral-800 bg-neutral-900/40 font-medium">
                                <tr>
                                    <td class="px-3 py-2 text-neutral-200">Total</td>
                                    <td class="px-3 py-2 text-right font-mono text-neutral-100">
                                        {{ (image.usage_total_tokens ?? 0).toLocaleString() }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono text-[#a3e635]">
                                        {{ image.rate_total }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <!-- Billed -->
                <div class="grid grid-cols-2 gap-4 border-t border-neutral-800 pt-4">
                    <div>
                        <span class="block text-xs font-medium tracking-wider text-neutral-400 uppercase">
                            Billed
                        </span>
                        <span class="mt-1 block font-mono text-2xl font-bold text-[#a3e635]">
                            {{ billedTotal }}
                        </span>
                    </div>
                </div>

                <a
                    v-if="image.image_url"
                    :href="image.image_url"
                    download
                    target="_blank"
                    class="block w-full rounded-xl bg-[#a3e635] px-4 py-2.5 text-center text-xs font-bold tracking-wider text-black uppercase transition hover:bg-[#bef264]"
                >
                    Download Image
                </a>
            </div>
        </div>
    </div>
</template>

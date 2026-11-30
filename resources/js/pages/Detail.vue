<script setup lang="ts">
import { dashboard } from '@/routes';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

export interface ImageDetail {
    id: number;
    generation_id: string;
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

const props = defineProps<{
    image: ImageDetail;
}>();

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
                :href="dashboard()"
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

            <!-- Metadata & Token Breakdown -->
            <div class="space-y-6 rounded-2xl border border-neutral-800 bg-neutral-900/40 p-5">
                <div class="space-y-1.5">
                    <h2 class="text-xs font-medium tracking-wider text-neutral-400 uppercase">Prompt</h2>
                    <p class="text-sm leading-relaxed text-foreground">{{ image.prompt }}</p>
                </div>

                <div class="grid grid-cols-2 gap-4 border-t border-neutral-800 pt-4 text-sm">
                    <div>
                        <span class="block text-xs text-neutral-400">Size</span>
                        <span class="font-medium">{{ image.size }}</span>
                    </div>
                    <div>
                        <span class="block text-xs text-neutral-400">Quality</span>
                        <span class="font-medium capitalize">{{ image.quality }}</span>
                    </div>
                    <div>
                        <span class="block text-xs text-neutral-400">Total Tokens</span>
                        <span class="font-medium">{{ image.usage_total_tokens ?? 0 }}</span>
                    </div>
                    <div>
                        <span class="block text-xs text-neutral-400">Generation ID</span>
                        <span class="block truncate font-mono text-xs text-neutral-400">{{ image.generation_id }}</span>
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

                <!-- Usage & Rate Breakdown -->
                <div class="border-t border-neutral-800 pt-4 text-xs">
                    <h3 class="pb-2.5 font-medium text-neutral-400">Token usage</h3>

                    <dl class="divide-y divide-neutral-800/80 border-t border-neutral-800/80">
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-neutral-200">Input text tokens</dt>
                            <dd class="font-mono text-neutral-100">
                                {{ (image.usage_input_text_tokens ?? 0).toLocaleString() }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-neutral-200">Input image tokens</dt>
                            <dd class="font-mono text-neutral-100">
                                {{ (image.usage_input_image_tokens ?? 0).toLocaleString() }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-neutral-200">Output tokens</dt>
                            <dd class="font-mono text-neutral-100">
                                {{ (image.usage_output_tokens ?? 0).toLocaleString() }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between py-2.5">
                            <dt class="text-neutral-200">Reasoning tokens</dt>
                            <dd class="font-mono text-neutral-100">
                                {{ (image.usage_reasoning_tokens ?? 0).toLocaleString() }}
                            </dd>
                        </div>
                        <div class="flex items-center justify-between pt-2.5 font-semibold">
                            <dt class="text-white">Total</dt>
                            <dd class="font-mono text-white">
                                {{ (image.usage_total_tokens ?? 0).toLocaleString() }}
                            </dd>
                        </div>
                    </dl>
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
            </div>
        </div>
    </div>
</template>

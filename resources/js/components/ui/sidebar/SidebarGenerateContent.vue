<script setup lang="ts">
import { computed, ref } from 'vue';
import {
    AlertCircle,
    ChevronDown,
    Maximize2,
    Plus,
    Trash2,
} from '@lucide/vue';
import { usePage } from '@inertiajs/vue3';

export interface GenerationFormPayload {
    referenceImages: string[];
    prompt: string;
    size: string;
    quality: string;
}

export interface PixelforgePricing {
    object: string;
    currency: string;
    unit: string;
    rates: {
        input_text_tokens: string;
        input_image_tokens: string;
        output_tokens: string;
        reasoning_tokens: string;
    };
    tokens: {
        characters_per_text_token: number;
        text_token_variance: number;
        per_reference_image: number;
        output: Record<string, Record<string, number>>;
        reasoning: Record<string, { min: number; max: number }>;
    };
}

const props = withDefaults(
    defineProps<{
        errors?: Record<string, string>;
        processing?: boolean;
        pricing?: PixelforgePricing | null;
    }>(),
    {
        errors: () => ({}),
        processing: false,
        pricing: null,
    },
);

const page = usePage<{
    auth?: {
        user?: {
            balance?: string | number | null;
        } | null;
    };
}>();

const emit = defineEmits<{
    generate: [payload: GenerationFormPayload];
    elements: [];
}>();

const MAX_REFERENCE_IMAGES = 4;
const sizeOptions = ['1024x1024', '1536x1024', '1024x1536'];
const qualityOptions = ['low', 'medium', 'high'];

const referenceImages = ref<string[]>([]);
const prompt = ref('');
const size = ref('1024x1024');
const quality = ref('medium');
const isExpanded = ref(false);

const validReferenceImages = computed(() =>
    referenceImages.value.map((url) => url.trim()).filter((url) => url !== ''),
);

const estimatedCostInCents = computed(() => {
    if (!props.pricing) {
        return null;
    }

    const { rates, tokens } = props.pricing;
    const PER_MILLION = 1_000_000;
    const MARKUP = 1.25;

    // 1. Prompt: ceil(characters / 4) * (rates.input_text_tokens + 25%)
    const charsPerToken = tokens.characters_per_text_token || 4;
    const promptTokens = Math.ceil(prompt.value.length / charsPerToken);
    const inputTextRate = parseFloat(rates.input_text_tokens) * MARKUP;
    const promptCost = (promptTokens / PER_MILLION) * inputTextRate;

    // 2. Reference Image: (count * per_reference_image) * (rates.input_image_tokens + 25%)
    const imageCount = validReferenceImages.value.length;
    const imageTokens = imageCount * (tokens.per_reference_image || 765);
    const inputImageRate = parseFloat(rates.input_image_tokens) * MARKUP;
    const imageCost = (imageTokens / PER_MILLION) * inputImageRate;

    // 3. Output: tokens.output[quality][size] * (rates.output_tokens + 25%)
    const outputTokens = tokens.output?.[quality.value]?.[size.value] ?? 0;
    const outputRate = parseFloat(rates.output_tokens) * MARKUP;
    const outputCost = (outputTokens / PER_MILLION) * outputRate;

    // 4. Reasoning: tokens.reasoning[quality].max * (rates.reasoning_tokens + 25%)
    const reasoningTokens = tokens.reasoning?.[quality.value]?.max ?? 0;
    const reasoningRate = parseFloat(rates.reasoning_tokens) * MARKUP;
    const reasoningCost = (reasoningTokens / PER_MILLION) * reasoningRate;

    // Sum points 1–4 and convert USD to cents
    const totalUsd = promptCost + imageCost + outputCost + reasoningCost;

    return totalUsd;
});

const formattedCost = computed(() => {
    if (estimatedCostInCents.value === null) {
        return '—';
    }

    const cents = estimatedCostInCents.value;
    return `${cents.toFixed(7)}¢`;
});

const userBalance = computed(() => {
    const raw = page.props.auth?.user?.balance;
    const num = Number(raw ?? 0);
    return Number.isNaN(num) ? 0 : num;
});

const hasInsufficientBalance = computed(() => {
    if (estimatedCostInCents.value === null) {
        return false;
    }
    return userBalance.value < estimatedCostInCents.value;
});

const balanceWarning = computed(() => {
    if (props.errors?.prompt) {
        return props.errors.prompt;
    }
    if (hasInsufficientBalance.value && estimatedCostInCents.value !== null) {
        return `Insufficient balance (${userBalance.value.toFixed(2)}¢ available, ${estimatedCostInCents.value.toFixed(2)}¢ required).`;
    }
    return null;
});

function addReferenceImage() {
    if (referenceImages.value.length < MAX_REFERENCE_IMAGES) {
        referenceImages.value.push('');
    }
}

function removeReferenceImage(index: number) {
    referenceImages.value.splice(index, 1);
}

function resetForm() {
    referenceImages.value = [];
    prompt.value = '';
    size.value = '1024x1024';
    quality.value = 'medium';
    isExpanded.value = false;
}

function handleGenerate() {
    if (props.processing) return;
    emit('generate', {
        referenceImages: validReferenceImages.value,
        prompt: prompt.value,
        size: size.value,
        quality: quality.value,
    });
}

defineExpose({
    resetForm,
});
</script>

<template>
    <div class="flex h-full flex-col justify-between">
        <!-- Scrollable Controls -->
        <div class="flex-1 space-y-4 overflow-y-auto px-3 py-2">
            <!-- Reference Images (Max 14) -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label class="block text-[11px] font-medium tracking-wider text-muted-foreground uppercase">
                        Reference Images ({{ referenceImages.length }}/{{ MAX_REFERENCE_IMAGES }})
                    </label>

                    <button
                        v-if="referenceImages.length < MAX_REFERENCE_IMAGES"
                        type="button"
                        class="inline-flex items-center gap-1 rounded-md border border-neutral-800 bg-neutral-900/60 px-2 py-1 text-[11px] font-medium text-neutral-300 transition hover:border-neutral-700 hover:text-white"
                        @click="addReferenceImage"
                    >
                        <Plus class="size-3" />
                        <span>Add</span>
                    </button>
                </div>

                <div v-if="referenceImages.length > 0" class="space-y-2">
                    <div
                        v-for="(_, index) in referenceImages"
                        :key="index"
                        class="space-y-1"
                    >
                        <div class="flex items-center gap-1.5">
                            <input
                                v-model="referenceImages[index]"
                                type="url"
                                :placeholder="`Image URL #${index + 1}`"
                                class="w-full rounded-lg border bg-neutral-900/40 px-3 py-2 text-xs text-foreground placeholder:text-neutral-500 focus:outline-none"
                                :class="
                                    errors?.[`referenceImages.${index}`]
                                        ? 'border-red-500/70 focus:border-red-500'
                                        : 'border-neutral-800 focus:border-neutral-700'
                                "
                            />

                            <button
                                type="button"
                                :aria-label="`Remove reference image ${index + 1}`"
                                class="shrink-0 rounded-lg border border-neutral-800 bg-neutral-900/40 p-2 text-neutral-400 transition hover:border-red-500/40 hover:text-red-400"
                                @click="removeReferenceImage(index)"
                            >
                                <Trash2 class="size-3.5" />
                            </button>
                        </div>

                        <p v-if="errors?.[`referenceImages.${index}`]" class="text-[11px] text-red-400">
                            {{ errors[`referenceImages.${index}`] }}
                        </p>
                    </div>
                </div>

                <p v-if="errors?.referenceImages" class="text-xs text-red-400">
                    {{ errors.referenceImages }}
                </p>
            </div>

            <!-- Prompt Box -->
            <div class="space-y-2">
                <label
                    for="sidebar-prompt"
                    class="block text-[11px] font-medium tracking-wider text-muted-foreground uppercase"
                >
                    Prompt
                </label>

                <div class="rounded-xl border border-neutral-800 bg-neutral-900/40 p-3 focus-within:border-neutral-700">
                    <textarea
                        id="sidebar-prompt"
                        v-model="prompt"
                        :rows="isExpanded ? 8 : 4"
                        placeholder="Describe the shot — subject, surface, light, lens."
                        class="w-full resize-none bg-transparent text-sm text-foreground placeholder:text-neutral-500 focus:outline-none"
                        @keydown.ctrl.enter.prevent="handleGenerate"
                    />

                    <div class="mt-2 flex items-center justify-end">
                        <button
                            type="button"
                            aria-label="Expand prompt editor"
                            class="rounded-md p-1.5 text-neutral-500 transition hover:bg-neutral-800 hover:text-foreground"
                            @click="isExpanded = !isExpanded"
                        >
                            <Maximize2 class="size-3.5" />
                        </button>
                    </div>
                </div>
            </div>

            <!-- Size -->
            <div class="space-y-2">
                <label
                    for="sidebar-aspect-ratio"
                    class="block text-[11px] font-medium tracking-wider text-muted-foreground uppercase"
                >
                    Size
                </label>

                <div class="relative flex items-center">
                    <select
                        id="sidebar-aspect-ratio"
                        v-model="size"
                        class="w-full appearance-none rounded-lg border border-neutral-800 bg-neutral-900/40 py-2 pr-8 pl-3 text-sm text-foreground focus:border-neutral-700 focus:outline-none"
                    >
                        <option v-for="sizeOption in sizeOptions" :key="sizeOption" :value="sizeOption" class="bg-neutral-900">
                            {{ sizeOption }}
                        </option>
                    </select>
                    <ChevronDown class="pointer-events-none absolute right-2.5 size-4 text-neutral-500" />
                </div>
            </div>

            <!-- Quality -->
            <div class="space-y-2">
                <label
                    for="sidebar-resolution"
                    class="block text-[11px] font-medium tracking-wider text-muted-foreground uppercase"
                >
                    Quality
                </label>

                <div class="relative flex items-center">
                    <select
                        id="sidebar-resolution"
                        v-model="quality"
                        class="w-full appearance-none rounded-lg border border-neutral-800 bg-neutral-900/40 py-2 pr-8 pl-3 text-sm text-foreground focus:border-neutral-700 focus:outline-none"
                    >
                        <option v-for="qualityOption in qualityOptions" :key="qualityOption" :value="qualityOption" class="bg-neutral-900">
                            {{ qualityOption }}
                        </option>
                    </select>
                    <ChevronDown class="pointer-events-none absolute right-2.5 size-4 text-neutral-500" />
                </div>
            </div>
        </div>

        <!-- Generation Trigger Bottom Panel -->
        <div class="space-y-3 border-t border-neutral-800 bg-background/95 px-3 py-3.5 backdrop-blur-md">
            <div
                v-if="balanceWarning"
                class="flex items-start gap-2 rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-xs leading-relaxed text-red-400"
            >
                <AlertCircle class="mt-0.5 size-3.5 shrink-0" />
                <span>{{ balanceWarning }}</span>
            </div>

            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-1.5 text-sm font-medium text-neutral-300">
                    <span class="text-neutral-400">≈</span>
                    <span :class="{ 'text-red-400': hasInsufficientBalance }">
                        {{ formattedCost }}
                    </span>
                </div>

                <button
                    type="button"
                    :disabled="processing || hasInsufficientBalance"
                    class="inline-flex items-center gap-2 rounded-xl bg-[#a3e635] px-4 py-2.5 text-xs font-bold tracking-wider text-black uppercase shadow-md transition hover:bg-[#bef264] active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50"
                    @click="handleGenerate"
                >
                    <span>{{ processing ? 'Generating...' : 'Generate' }}</span>
                </button>
            </div>
        </div>
    </div>
</template>

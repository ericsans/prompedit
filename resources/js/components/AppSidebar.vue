<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import {
    Sidebar,
    SidebarGenerateContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { GenerationFormPayload, PixelforgePricing } from './ui/sidebar/SidebarGenerateContent.vue';

const page = usePage<{ pixelforge_pricing?: PixelforgePricing | null }>();
const pricing = computed(() => page.props.pixelforge_pricing ?? null);
const formRef = ref<InstanceType<typeof SidebarGenerateContent> | null>(null);
const processing = ref(false);
const validationErrors = ref<Record<string, string>>({});

function handleGenerate(payload: GenerationFormPayload) {
    validationErrors.value = {};

    router.post('/images', { ...payload }, {
        preserveScroll: true,
        onStart: () => {
            processing.value = true;
        },
        onSuccess: () => {
            formRef.value?.resetForm();
        },
        onError: (errors) => {
            validationErrors.value = errors;
        },
        onFinish: () => {
            processing.value = false;
        },
    });
}
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarGenerateContent
            ref="formRef"
            :errors="validationErrors"
            :processing="processing"
            :pricing="pricing"
            @generate="handleGenerate"
        />
    </Sidebar>
    <slot />
</template>

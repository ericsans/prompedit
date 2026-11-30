<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ShieldCheck, Sparkles, User } from '@lucide/vue';
import { dashboard, login, register } from '@/routes';
import { login as adminLogin } from '@/routes/admin';
</script>

<template>
    <Head title="Welcome">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>

    <div
        class="flex min-h-screen flex-col items-center bg-[#FDFDFC] p-6 text-[#1b1b18] lg:justify-center lg:p-8 dark:bg-[#0a0a0a] dark:text-[#EDEDEC]"
    >
        <div
            class="flex w-full items-center justify-center opacity-100 transition-opacity duration-750 lg:grow starting:opacity-0"
        >
            <main
                class="flex w-full max-w-83.75 flex-col overflow-hidden rounded-lg lg:max-w-4xl lg:flex-row"
            >
                <!-- Left: User Login & Register -->
                <section
                    class="flex flex-1 flex-col justify-between bg-white p-6 pb-8 text-[13px] leading-5 shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] lg:rounded-l-lg lg:p-12 dark:bg-[#161615] dark:text-[#EDEDEC] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]"
                >
                    <div>
                        <div class="mb-4 inline-flex items-center gap-2 rounded-sm border border-[#19140020] bg-[#FDFDFC] px-2.5 py-1 text-xs font-medium text-[#706f6c] dark:border-[#3E3E3A] dark:bg-[#0a0a0a] dark:text-[#A1A09A]">
                            <User class="size-3.5 text-[#a3e635]" />
                            <span>Creator & User Access</span>
                        </div>

                        <h1 class="mb-2 text-lg font-medium tracking-tight">
                            Client Workspace
                        </h1>
                        <p class="mb-6 text-[#706f6c] dark:text-[#A1A09A]">
                            Sign in to your account to manage prompts, track image generations, or create a new account.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <Link
                            v-if="$page.props.auth.user"
                            :href="dashboard()"
                            class="inline-flex items-center gap-2 rounded-sm bg-[#a3e635] px-5 py-2 text-xs font-semibold text-black transition hover:bg-[#bef264]"
                        >
                            <Sparkles class="size-3.5" />
                            <span>Go to Dashboard</span>
                        </Link>
                        <template v-else>
                            <Link
                                :href="login()"
                                class="inline-flex items-center justify-center rounded-sm bg-[#a3e635] px-5 py-2 text-xs font-semibold text-black transition hover:bg-[#bef264]"
                            >
                                User Log in
                            </Link>
                            <Link
                                :href="register()"
                                class="inline-flex items-center justify-center rounded-sm border border-[#19140035] px-5 py-2 text-xs font-medium text-[#1b1b18] transition hover:border-[#1915014a] hover:bg-black/5 dark:border-[#3E3E3A] dark:text-[#EDEDEC] dark:hover:border-[#62605b] dark:hover:bg-white/5"
                            >
                                Create Account
                            </Link>
                        </template>
                    </div>
                </section>

                <!-- Right: Admin Login -->
                <section
                    class="flex w-full shrink-0 flex-col justify-between bg-[#fff2f2] p-6 pb-8 text-[13px] leading-5 shadow-[inset_0px_0px_0px_1px_rgba(26,26,0,0.16)] lg:-ml-px lg:w-96 lg:rounded-r-lg lg:p-10 dark:bg-[#1D0002] dark:text-[#EDEDEC] dark:shadow-[inset_0px_0px_0px_1px_#fffaed2d]"
                >
                    <div>
                        <div class="mb-4 inline-flex items-center gap-2 rounded-sm border border-[#f53003]/25 bg-white/70 px-2.5 py-1 text-xs font-medium text-[#f53003] dark:border-[#FF4433]/30 dark:bg-[#0a0a0a]/60 dark:text-[#FF4433]">
                            <ShieldCheck class="size-3.5" />
                            <span>Administration</span>
                        </div>

                        <h2 class="mb-2 text-lg font-medium tracking-tight">
                            Admin Portal
                        </h2>
                        <p class="mb-6 text-[#706f6c] dark:text-[#A1A09A]">
                            Restricted sign-in for administrators managing users, credits, and system settings.
                        </p>
                    </div>

                    <div>
                        <Link
                            :href="adminLogin()"
                            class="inline-flex w-full items-center justify-center rounded-sm border border-[#19140035] bg-white/80 px-5 py-2 text-xs font-medium text-[#1b1b18] transition hover:bg-white dark:border-[#3E3E3A] dark:bg-[#161615] dark:text-[#EDEDEC] dark:hover:border-[#62605b]"
                        >
                            Admin Log in
                        </Link>
                    </div>
                </section>
            </main>
        </div>

        <div class="hidden h-14.5 lg:block"></div>
    </div>
</template>

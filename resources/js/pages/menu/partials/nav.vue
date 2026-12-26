<template>
    <nav class="flex items-center justify-between gap-2 bg-primary px-4 py-1 max-[400px]:px-3">
        <img class="h-14 w-14 shrink-0 rounded-full max-[400px]:h-11 max-[400px]:w-11" :src="settings.app_logo ?? ''" alt="Logo" />
        <div class="flex min-w-0 items-center gap-3 max-[400px]:gap-2">
            <p class="max-w-45 min-w-0 truncate text-2xl font-semibold text-white max-[400px]:text-lg" :title="props.tableName">
                {{ props.tableName }}
            </p>

            <div v-if="props.tableId && props.sauceRecipes?.length" class="dropdown dropdown-end shrink-0">
                <!-- A div, because iOS Safari does not focus a button on tap, so the dropdown would not open. -->
                <div
                    tabindex="0"
                    role="button"
                    aria-label="Công thức pha mắm"
                    class="flex min-h-10 items-center gap-1 rounded-xl border border-white/60 px-2 py-1 text-white active:bg-white/15"
                >
                    <span class="text-[11px] leading-tight font-semibold whitespace-nowrap">Công thức<br />pha mắm</span>
                    <ChevronDownIcon class="size-3.5 shrink-0" />
                </div>
                <ul
                    tabindex="0"
                    class="dropdown-content menu z-50 mt-2 max-h-[60vh] w-52 flex-nowrap overflow-y-auto rounded-box border border-base-300 bg-base-100 p-2 text-base-content shadow-xl"
                >
                    <li v-for="recipe in props.sauceRecipes" :key="recipe.id">
                        <Link class="py-2.5 font-medium" :href="route('customer-menu.sauce-recipes', { tableId: props.tableId, recipe: recipe.id })">
                            {{ recipe.name }}
                        </Link>
                    </li>
                </ul>
            </div>

            <div v-if="user" class="dropdown dropdown-end shrink-0">
                <div tabindex="0" role="button" class="btn avatar btn-circle btn-ghost">
                    <div class="w-10 rounded-full border-2 border-white">
                        <img v-if="user.avatar_url" :src="user.avatar_url" alt="Avatar" />
                    </div>
                </div>
                <ul tabindex="0" class="dropdown-content menu z-50 mt-3 w-52 menu-sm rounded-box bg-base-100 p-2 shadow">
                    <li>
                        <a class="font-bold">Chào mừng: {{ user.name || user.username }}</a>
                    </li>
                    <li>
                        <a class="font-bold">Điểm: {{ user.points }}</a>
                    </li>
                    <li><button class="font-bold" @click="goToVouchers">Kho Voucher</button></li>
                    <li><button class="font-bold" @click="goToHistory">Lịch sử đơn</button></li>
                    <ThemeMenuGroup />
                    <li><Link href="/logout" method="post" as="button">Đăng xuất</Link></li>
                </ul>
            </div>

            <div v-else class="dropdown dropdown-end shrink-0">
                <div tabindex="0" role="button" class="placeholder btn avatar btn-circle btn-ghost">
                    <div class="bg-neutral-focus flex w-10 items-center justify-center rounded-full border-2 border-white text-neutral-content">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="1.5"
                            stroke="currentColor"
                            class="h-6 w-6"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"
                            />
                        </svg>
                    </div>
                </div>
                <ul tabindex="0" class="dropdown-content menu z-50 mt-3 w-52 menu-sm rounded-box bg-base-100 p-2 text-base-content shadow">
                    <li><Link href="/login">Đăng nhập</Link></li>
                    <li><Link href="/register">Đăng ký</Link></li>
                    <ThemeMenuGroup />
                </ul>
            </div>
        </div>
    </nav>
</template>

<script setup lang="ts">
import { AppSettings, Auth } from '@/types';
import { ChevronDownIcon } from '@heroicons/vue/24/outline';
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ThemeMenuGroup from '../../components/ThemeMenuGroup.vue';

const page = usePage();
const settings = computed(() => page.props.app_settings as AppSettings);
const user = computed(() => (page.props.auth as Auth).user);

interface Props {
    tableName?: string;
    tableNumber: number;
    tableId?: string;
    sauceRecipes?: { id: number; name: string }[];
}

const props = defineProps<Props>();

const goToHistory = () => {
    const currentUrl = window.location.href;
    if (currentUrl.includes('/menu/')) {
        const currentTableId = currentUrl.split('/menu/')[1];
        localStorage.setItem('tableId', currentTableId);
    }
    router.visit(route('history.index'));
};

const goToVouchers = () => {
    const currentUrl = window.location.href;
    if (currentUrl.includes('/menu/')) {
        const currentTableId = currentUrl.split('/menu/')[1];
        if (currentTableId) {
            localStorage.setItem('tableId', currentTableId);
        }
    }
    router.visit(route('vouchers.index'));
};
</script>

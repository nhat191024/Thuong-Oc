<template>
    <div class="flex h-dvh w-dvw flex-col bg-base-100">
        <header class="flex flex-none items-center gap-2 bg-primary px-3 py-2 text-white">
            <Link class="flex min-h-10 shrink-0 items-center gap-1 rounded-xl pr-2 text-sm font-semibold active:bg-white/15" :href="menuUrl">
                <ArrowLeftIcon class="size-5" />
                Về menu
            </Link>
            <h1 class="min-w-0 flex-1 truncate text-right text-base font-bold">Công thức pha mắm</h1>
        </header>

        <div v-if="recipes.length" class="flex-none shadow-sm">
            <div role="tablist" class="no-scrollbar flex gap-2 overflow-x-auto px-4 py-3">
                <button
                    v-for="recipe in recipes"
                    :key="recipe.id"
                    :ref="(el) => setTabRef(el, recipe.id)"
                    type="button"
                    role="tab"
                    :aria-selected="recipe.id === activeId"
                    class="btn flex-nowrap rounded-full border-none font-normal whitespace-nowrap btn-sm"
                    :class="recipe.id === activeId ? 'bg-primary text-white shadow-md' : 'bg-base-200 text-base-content/70'"
                    @click="selectRecipe(recipe.id)"
                >
                    {{ recipe.name }}
                </button>
            </div>
        </div>

        <main ref="content" class="flex-1 overflow-y-auto px-4 py-4">
            <article v-if="activeRecipe" :key="activeRecipe.id" class="mx-auto flex max-w-md flex-col gap-4">
                <h2 class="text-xl font-bold">{{ activeRecipe.name }}</h2>

                <img v-if="activeRecipe.image" class="w-full rounded-2xl" :src="activeRecipe.image" :alt="activeRecipe.name" />

                <!-- Padding keeps the ratio on the old Android browsers the build targets, which lack aspect-ratio. -->
                <div v-if="activeRecipe.video" class="mx-auto w-full" :class="{ 'max-w-80': activeRecipe.video.is_vertical }">
                    <div
                        class="relative overflow-hidden rounded-2xl bg-black"
                        :class="activeRecipe.video.is_vertical ? 'pt-[177.78%]' : 'pt-[56.25%]'"
                    >
                        <iframe
                            class="absolute inset-0 h-full w-full border-0"
                            :src="activeRecipe.video.url"
                            :title="`Video ${activeRecipe.name}`"
                            allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                            referrerpolicy="strict-origin-when-cross-origin"
                            allowfullscreen
                        ></iframe>
                    </div>
                </div>
            </article>

            <p v-else class="py-16 text-center text-base-content/60">Chưa có công thức nào.</p>
        </main>
    </div>
</template>

<script setup lang="ts">
import { ArrowLeftIcon } from '@heroicons/vue/24/outline';
import { Link, router } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

interface SauceRecipe {
    id: number;
    name: string;
    image: string;
    video: { url: string; is_vertical: boolean } | null;
}

const props = defineProps<{
    tableId: string;
    recipes: SauceRecipe[];
    selectedId: number | null;
}>();

const activeId = ref(props.selectedId);
const activeRecipe = computed(() => props.recipes.find((recipe) => recipe.id === activeId.value));
const menuUrl = route('customer-menu.index', props.tableId);
const content = ref<HTMLElement | null>(null);
const tabRefs = new Map<number, HTMLElement>();

onMounted(() => scrollTabIntoView());

function setTabRef(el: unknown, id: number) {
    if (el) {
        tabRefs.set(id, el as HTMLElement);
    }
}

function scrollTabIntoView() {
    if (activeId.value !== null) {
        tabRefs.get(activeId.value)?.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
    }
}

/**
 * Switch recipe without a request, keeping the address in step so a reload stays on it.
 */
function selectRecipe(id: number) {
    activeId.value = id;
    content.value?.scrollTo(0, 0);
    scrollTabIntoView();

    router.replace({
        url: route('customer-menu.sauce-recipes', { tableId: props.tableId, recipe: id }),
        props: (current) => ({ ...current, selectedId: id }),
        preserveState: true,
        preserveScroll: true,
    });
}
</script>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>

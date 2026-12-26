<template>
    <li>
        <h2 class="menu-title">Giao diện</h2>
        <ul>
            <li v-for="option in themeOptions" :key="option.value">
                <button
                    type="button"
                    :class="{ 'menu-active': preference === option.value }"
                    :aria-pressed="preference === option.value"
                    @click="setPreference(option.value)"
                >
                    <component :is="option.icon" class="size-4" />
                    {{ option.label }}
                    <CheckIcon v-if="preference === option.value" class="ml-auto size-4" />
                </button>
            </li>
        </ul>
    </li>
</template>

<script setup lang="ts">
import { themeOptions, useTheme } from '@/composables/useTheme';
import { CheckIcon } from '@heroicons/vue/24/outline';

const { preference, setPreference } = useTheme();
</script>

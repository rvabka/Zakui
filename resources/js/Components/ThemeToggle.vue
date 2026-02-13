<script setup>
import { computed } from "vue";
import { Sun, Moon, Monitor } from "lucide-vue-next";
import { useDarkMode } from "@/Composables/useDarkMode";

const props = defineProps({
    showLabel: {
        type: Boolean,
        default: false,
    },
    variant: {
        type: String,
        default: "icon", // 'icon' | 'dropdown' | 'toggle'
    },
});

const { theme, isDark, setTheme, toggleDark, cycleTheme } = useDarkMode();

const themeIcon = computed(() => {
    if (theme.value === "system") return Monitor;
    return isDark.value ? Moon : Sun;
});

const themeLabel = computed(() => {
    const labels = {
        light: "Jasny",
        dark: "Ciemny",
        system: "Systemowy",
    };
    return labels[theme.value];
});

const themes = [
    { id: "light", label: "Jasny", icon: Sun },
    { id: "dark", label: "Ciemny", icon: Moon },
    { id: "system", label: "Systemowy", icon: Monitor },
];
</script>

<template>
    <!-- Simple toggle button -->
    <button
        v-if="variant === 'icon'"
        @click="toggleDark"
        class="p-2 rounded-lg transition-colors bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700"
        :title="isDark ? 'Przełącz na jasny motyw' : 'Przełącz na ciemny motyw'"
    >
        <Sun v-if="!isDark" :size="20" />
        <Moon v-else :size="20" />
    </button>

    <!-- Cycle through themes button -->
    <button
        v-else-if="variant === 'toggle'"
        @click="cycleTheme"
        class="flex items-center gap-2 px-3 py-2 rounded-lg transition-colors bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700"
        :title="themeLabel"
    >
        <component :is="themeIcon" :size="18" />
        <span v-if="showLabel" class="text-sm font-medium">{{
            themeLabel
        }}</span>
    </button>

    <!-- Dropdown with all options -->
    <div v-else-if="variant === 'dropdown'" class="relative">
        <div class="flex gap-1 p-1 bg-gray-100 dark:bg-gray-800 rounded-lg">
            <button
                v-for="t in themes"
                :key="t.id"
                @click="setTheme(t.id)"
                :class="[
                    'p-2 rounded-md transition-all',
                    theme === t.id
                        ? 'bg-white dark:bg-gray-700 shadow text-indigo-600 dark:text-indigo-400'
                        : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-300',
                ]"
                :title="t.label"
            >
                <component :is="t.icon" :size="16" />
            </button>
        </div>
    </div>
</template>

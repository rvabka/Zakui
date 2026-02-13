<script setup>
import { computed } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
    Trophy,
    Lock,
    Check,
    Flame,
    BookOpen,
    Brain,
    Target,
    Clock,
    Star,
} from "lucide-vue-next";

const props = defineProps({
    achievements: Object,
    stats: Object,
});

const categoryLabels = {
    streak: { name: "Streak", icon: Flame, color: "orange" },
    uploads: { name: "Materiały", icon: BookOpen, color: "indigo" },
    flashcards: { name: "Fiszki", icon: Brain, color: "purple" },
    quizzes: { name: "Quizy", icon: Target, color: "green" },
    focus: { name: "Focus", icon: Clock, color: "blue" },
    special: { name: "Specjalne", icon: Star, color: "amber" },
};

const categoryOrder = [
    "streak",
    "uploads",
    "flashcards",
    "quizzes",
    "focus",
    "special",
];

const sortedCategories = computed(() => {
    return categoryOrder.filter((cat) => props.achievements[cat]);
});
</script>

<template>
    <Head title="Odznaki" />

    <DashboardLayout>
        <div class="max-w-4xl mx-auto space-y-6">
            <!-- Header -->
            <div class="flex items-center justify-between">
                <div>
                    <h1
                        class="text-2xl font-semibold text-gray-900 dark:text-white"
                    >
                        Twoje odznaki
                    </h1>
                    <p
                        class="text-sm text-gray-500 dark:text-gray-400 font-light mt-1"
                    >
                        Zdobywaj odznaki za postępy w nauce
                    </p>
                </div>
                <div class="text-right">
                    <p
                        class="text-3xl font-bold text-indigo-600 dark:text-indigo-400"
                    >
                        {{ stats.unlocked }}/{{ stats.total }}
                    </p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ stats.percentage }}% odblokowanych
                    </p>
                </div>
            </div>

            <!-- Progress bar -->
            <div
                class="bg-white dark:bg-gray-800 rounded-2xl border-2 border-gray-200 dark:border-gray-700 p-5"
            >
                <div class="flex items-center justify-between mb-2">
                    <span
                        class="text-sm font-medium text-gray-700 dark:text-gray-300"
                        >Postęp ogólny</span
                    >
                    <span
                        class="text-sm font-bold text-indigo-600 dark:text-indigo-400"
                        >{{ stats.percentage }}%</span
                    >
                </div>
                <div
                    class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-3"
                >
                    <div
                        class="bg-indigo-700 dark:bg-indigo-500 h-3 rounded-full transition-all duration-500"
                        :style="{ width: `${stats.percentage}%` }"
                    ></div>
                </div>
            </div>

            <!-- Categories -->
            <div
                v-for="category in sortedCategories"
                :key="category"
                class="space-y-3"
            >
                <div class="flex items-center gap-2">
                    <div
                        :class="[
                            'w-8 h-8 rounded-lg flex items-center justify-center',
                            `bg-${categoryLabels[category].color}-50 dark:bg-${categoryLabels[category].color}-900/30`,
                        ]"
                    >
                        <component
                            :is="categoryLabels[category].icon"
                            :size="18"
                            :class="`text-${categoryLabels[category].color}-600 dark:text-${categoryLabels[category].color}-400`"
                        />
                    </div>
                    <h2
                        class="text-lg font-semibold text-gray-900 dark:text-white"
                    >
                        {{ categoryLabels[category].name }}
                    </h2>
                </div>

                <div
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4"
                >
                    <div
                        v-for="achievement in achievements[category]"
                        :key="achievement.id"
                        :class="[
                            'relative rounded-2xl border-2 p-5 transition-all',
                            achievement.is_unlocked
                                ? 'bg-white dark:bg-gray-800 border-green-200 dark:border-green-800 shadow-sm'
                                : 'bg-gray-50 dark:bg-gray-800/50 border-gray-200 dark:border-gray-700 opacity-75',
                        ]"
                    >
                        <!-- Unlocked badge -->
                        <div
                            v-if="achievement.is_unlocked"
                            class="absolute top-3 right-3"
                        >
                            <div
                                class="w-6 h-6 rounded-full bg-green-100 dark:bg-green-900/50 flex items-center justify-center"
                            >
                                <Check
                                    :size="14"
                                    class="text-green-600 dark:text-green-400"
                                />
                            </div>
                        </div>

                        <!-- Icon -->
                        <div class="text-4xl mb-3">
                            {{ achievement.icon }}
                        </div>

                        <!-- Content -->
                        <h3
                            :class="[
                                'font-semibold mb-1',
                                achievement.is_unlocked
                                    ? 'text-gray-900 dark:text-white'
                                    : 'text-gray-600 dark:text-gray-400',
                            ]"
                        >
                            {{ achievement.name }}
                        </h3>
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400 mb-3"
                        >
                            {{ achievement.description }}
                        </p>

                        <!-- Progress -->
                        <div v-if="!achievement.is_unlocked">
                            <div
                                class="flex items-center justify-between text-xs text-gray-500 dark:text-gray-400 mb-1"
                            >
                                <span
                                    >{{ achievement.current }}/{{
                                        achievement.threshold
                                    }}</span
                                >
                                <span>{{ achievement.progress }}%</span>
                            </div>
                            <div
                                class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-1.5"
                            >
                                <div
                                    class="bg-indigo-500 h-1.5 rounded-full transition-all"
                                    :style="{
                                        width: `${achievement.progress}%`,
                                    }"
                                ></div>
                            </div>
                        </div>

                        <!-- Unlocked date -->
                        <p
                            v-else
                            class="text-xs text-green-600 dark:text-green-400"
                        >
                            Odblokowano
                            {{
                                new Date(
                                    achievement.unlocked_at,
                                ).toLocaleDateString("pl-PL")
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Empty state -->
            <div
                v-if="Object.keys(achievements).length === 0"
                class="text-center py-12"
            >
                <Trophy
                    :size="48"
                    class="mx-auto text-gray-300 dark:text-gray-600 mb-4"
                />
                <h3
                    class="text-lg font-semibold text-gray-900 dark:text-white mb-1"
                >
                    Brak odznak
                </h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Zacznij się uczyć aby zdobywać odznaki!
                </p>
            </div>
        </div>
    </DashboardLayout>
</template>

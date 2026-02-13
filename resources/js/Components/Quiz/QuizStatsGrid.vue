<script setup>
import { Check, X, Target, Clock } from "lucide-vue-next";

defineProps({
    correctCount: {
        type: Number,
        required: true,
    },
    incorrectCount: {
        type: Number,
        required: true,
    },
    passingScore: {
        type: Number,
        default: 60,
    },
    timeSpent: {
        type: Number,
        default: null,
    },
    compact: {
        type: Boolean,
        default: false,
    },
});

const formatTime = (seconds) => {
    if (!seconds) return "-";
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${mins}m ${secs}s`;
};
</script>

<template>
    <div
        :class="[
            'grid gap-3',
            timeSpent !== null ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-3',
        ]"
    >
        <!-- Correct -->
        <div
            :class="[
                'bg-white dark:bg-gray-800 rounded-xl border-2 border-gray-200 dark:border-gray-700 text-center',
                compact ? 'p-3' : 'p-4',
            ]"
        >
            <div
                :class="[
                    'mx-auto mb-2 rounded-lg bg-green-50 dark:bg-green-900/30 flex items-center justify-center',
                    compact ? 'w-8 h-8' : 'w-10 h-10',
                ]"
            >
                <Check
                    :size="compact ? 14 : 18"
                    class="text-green-600 dark:text-green-400"
                />
            </div>
            <p
                :class="[
                    'font-semibold text-gray-900 dark:text-white',
                    compact ? 'text-lg' : 'text-xl',
                ]"
            >
                {{ correctCount }}
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400">poprawnych</p>
        </div>

        <!-- Incorrect -->
        <div
            :class="[
                'bg-white dark:bg-gray-800 rounded-xl border-2 border-gray-200 dark:border-gray-700 text-center',
                compact ? 'p-3' : 'p-4',
            ]"
        >
            <div
                :class="[
                    'mx-auto mb-2 rounded-lg bg-red-50 dark:bg-red-900/30 flex items-center justify-center',
                    compact ? 'w-8 h-8' : 'w-10 h-10',
                ]"
            >
                <X
                    :size="compact ? 14 : 18"
                    class="text-red-600 dark:text-red-400"
                />
            </div>
            <p
                :class="[
                    'font-semibold text-gray-900 dark:text-white',
                    compact ? 'text-lg' : 'text-xl',
                ]"
            >
                {{ incorrectCount }}
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400">błędnych</p>
        </div>

        <!-- Passing Score -->
        <div
            :class="[
                'bg-white dark:bg-gray-800 rounded-xl border-2 border-gray-200 dark:border-gray-700 text-center',
                compact ? 'p-3' : 'p-4',
            ]"
        >
            <div
                :class="[
                    'mx-auto mb-2 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center',
                    compact ? 'w-8 h-8' : 'w-10 h-10',
                ]"
            >
                <Target
                    :size="compact ? 14 : 18"
                    class="text-indigo-600 dark:text-indigo-400"
                />
            </div>
            <p
                :class="[
                    'font-semibold text-gray-900 dark:text-white',
                    compact ? 'text-lg' : 'text-xl',
                ]"
            >
                {{ passingScore }}%
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400">próg</p>
        </div>

        <!-- Time (optional) -->
        <div
            v-if="timeSpent !== null"
            :class="[
                'bg-white dark:bg-gray-800 rounded-xl border-2 border-gray-200 dark:border-gray-700 text-center',
                compact ? 'p-3' : 'p-4',
            ]"
        >
            <div
                :class="[
                    'mx-auto mb-2 rounded-lg bg-amber-50 dark:bg-amber-900/30 flex items-center justify-center',
                    compact ? 'w-8 h-8' : 'w-10 h-10',
                ]"
            >
                <Clock
                    :size="compact ? 14 : 18"
                    class="text-amber-600 dark:text-amber-400"
                />
            </div>
            <p
                :class="[
                    'font-semibold text-gray-900 dark:text-white',
                    compact ? 'text-lg' : 'text-xl',
                ]"
            >
                {{ formatTime(timeSpent) }}
            </p>
            <p class="text-xs text-gray-500 dark:text-gray-400">czas</p>
        </div>
    </div>
</template>

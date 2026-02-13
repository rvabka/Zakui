<script setup>
import { Trophy } from "lucide-vue-next";

defineProps({
    percentage: {
        type: Number,
        required: true,
    },
    isPassed: {
        type: Boolean,
        default: true,
    },
    title: {
        type: String,
        default: null,
    },
    subtitle: {
        type: String,
        default: null,
    },
    compact: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div
        :class="[
            'bg-white dark:bg-gray-800 rounded-2xl border-2 border-gray-200 dark:border-gray-700 text-center',
            compact ? 'p-5' : 'p-8',
        ]"
    >
        <div
            :class="[
                'mx-auto mb-4 rounded-2xl flex items-center justify-center',
                compact ? 'w-12 h-12' : 'w-16 h-16',
                isPassed
                    ? 'bg-green-50 dark:bg-green-900/30'
                    : 'bg-red-50 dark:bg-red-900/30',
            ]"
        >
            <Trophy
                :size="compact ? 22 : 28"
                :class="
                    isPassed
                        ? 'text-green-600 dark:text-green-400'
                        : 'text-red-600 dark:text-red-400'
                "
            />
        </div>

        <h2
            :class="[
                'font-semibold text-gray-900 dark:text-white mb-1',
                compact ? 'text-lg' : 'text-xl',
            ]"
        >
            {{ title || (isPassed ? "Gratulacje!" : "Próbuj dalej!") }}
        </h2>
        <p
            v-if="subtitle !== false"
            class="text-sm text-gray-500 dark:text-gray-400 font-light mb-6"
        >
            {{
                subtitle ||
                (isPassed
                    ? "Świetnie Ci poszło!"
                    : "Możesz spróbować ponownie.")
            }}
        </p>

        <!-- Score -->
        <div
            :class="[
                'inline-flex items-baseline gap-1 rounded-xl',
                compact ? 'px-4 py-2' : 'px-6 py-3',
                isPassed
                    ? 'bg-green-50 dark:bg-green-900/30'
                    : 'bg-red-50 dark:bg-red-900/30',
            ]"
        >
            <span
                :class="[
                    'font-bold tabular-nums',
                    compact ? 'text-3xl' : 'text-4xl',
                    isPassed
                        ? 'text-green-600 dark:text-green-400'
                        : 'text-red-600 dark:text-red-400',
                ]"
            >
                {{ Math.round(percentage) }}
            </span>
            <span
                :class="[
                    'font-medium',
                    compact ? 'text-lg' : 'text-xl',
                    isPassed
                        ? 'text-green-500 dark:text-green-400'
                        : 'text-red-500 dark:text-red-400',
                ]"
                >%</span
            >
        </div>
    </div>
</template>

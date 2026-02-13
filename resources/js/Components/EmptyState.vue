<script setup>
import { computed } from "vue";
import * as Icons from "lucide-vue-next";

const props = defineProps({
    icon: {
        type: String,
        default: "AlertCircle",
    },
    title: {
        type: String,
        required: true,
    },
    description: {
        type: String,
        default: "",
    },
});

const IconComponent = computed(() => {
    return Icons[props.icon] || Icons.AlertCircle;
});
</script>

<template>
    <div
        class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-12 text-center"
    >
        <div
            class="mx-auto mb-4 flex h-20 w-20 items-center justify-center rounded-full bg-gray-100 dark:bg-gray-700"
        >
            <component
                :is="IconComponent"
                :size="40"
                class="text-gray-400 dark:text-gray-500"
            />
        </div>

        <h3 class="mb-2 text-xl font-semibold text-gray-900 dark:text-white">
            {{ title }}
        </h3>

        <p
            v-if="description"
            class="mb-6 text-sm text-gray-600 dark:text-gray-400 max-w-md mx-auto"
        >
            {{ description }}
        </p>

        <div v-if="$slots.default" class="mt-6">
            <slot />
        </div>
    </div>
</template>

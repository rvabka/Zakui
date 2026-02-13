<script setup>
import { computed } from "vue";

const props = defineProps({
    variant: {
        type: String,
        default: "default",
    },
    padding: {
        type: String,
        default: "default",
    },
    clickable: {
        type: Boolean,
        default: false,
    },
});

const cardClasses = computed(() => {
    const base = "rounded-xl bg-white dark:bg-gray-800 transition-all";

    const variants = {
        default: "border border-gray-200 dark:border-gray-700",
        hover: "border border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-600 hover:shadow-md cursor-pointer",
        bordered: "border-2 border-gray-200 dark:border-gray-700 shadow-sm",
        gradient:
            "border border-gray-200 dark:border-gray-700 bg-gradient-to-br from-white to-gray-50 dark:from-gray-800 dark:to-gray-900",
    };

    const paddings = {
        none: "",
        sm: "p-3 sm:p-4",
        default: "p-4 sm:p-6",
        lg: "p-6 sm:p-8",
    };

    return [
        base,
        variants[props.variant],
        paddings[props.padding],
        props.clickable && "cursor-pointer hover:shadow-md",
    ]
        .filter(Boolean)
        .join(" ");
});
</script>

<template>
    <div :class="cardClasses">
        <slot />
    </div>
</template>

<script setup>
import Card from '@/Components/Card.vue';

const props = defineProps({
    title: String,
    value: String,
    icon: {
        type: [Object, Function],
        required: true,
    },
    trend: String,
    trendValue: String,
    disabled: Boolean,
});
</script>

<template>
    <Card
        :variant="disabled ? 'default' : 'bordered'"
        padding="default"
        :class="disabled && 'opacity-60'"
    >
        <div class="flex flex-col space-y-4">
            <!-- Header z ikoną -->
            <div class="flex items-start justify-between">
                <p class="text-sm font-medium text-gray-600">{{ title }}</p>
                <div
                    :class="[
                        'rounded-lg p-2',
                        disabled ? 'bg-gray-100' : 'bg-indigo-50',
                    ]"
                >
                    <component
                        :is="icon"
                        :size="20"
                        :class="disabled ? 'text-gray-400' : 'text-indigo-600'"
                    />
                </div>
            </div>

            <!-- Wartość -->
            <div>
                <p class="text-2xl font-semibold text-gray-900 sm:text-3xl">
                    {{ value }}
                </p>

                <!-- Trend -->
                <p
                    v-if="trendValue && !disabled"
                    :class="[
                        'mt-1 flex items-center text-xs font-medium sm:text-sm',
                        trend === 'up' ? 'text-green-600' : 'text-gray-600',
                    ]"
                >
                    <svg
                        v-if="trend === 'up'"
                        class="mr-1 h-3 w-3 sm:h-4 sm:w-4"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"
                        />
                    </svg>
                    {{ trendValue }}
                </p>

                <!-- Disabled state -->
                <p v-if="disabled" class="mt-1 text-xs text-gray-500">
                    Wkrótce dostępne
                </p>
            </div>
        </div>
    </Card>
</template>
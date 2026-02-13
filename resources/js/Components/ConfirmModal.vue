<script setup>
import { AlertTriangle, Loader, X } from "lucide-vue-next";

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: "Potwierdź akcję" },
    message: { type: String, default: "Czy na pewno chcesz wykonać tę akcję?" },
    confirmText: { type: String, default: "Potwierdź" },
    cancelText: { type: String, default: "Anuluj" },
    isLoading: { type: Boolean, default: false },
    variant: { type: String, default: "danger" }, // danger, warning, info
    icon: { type: Object, default: null },
});

const emit = defineEmits(["close", "confirm"]);

const variantStyles = {
    danger: {
        bg: "bg-red-50 dark:bg-red-900/30",
        text: "text-red-600 dark:text-red-400",
        button: "bg-red-600 hover:bg-red-700",
    },
    warning: {
        bg: "bg-amber-50 dark:bg-amber-900/30",
        text: "text-amber-600 dark:text-amber-400",
        button: "bg-amber-600 hover:bg-amber-700",
    },
    info: {
        bg: "bg-indigo-50 dark:bg-indigo-900/30",
        text: "text-indigo-600 dark:text-indigo-400",
        button: "bg-indigo-600 hover:bg-indigo-700",
    },
};
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition-opacity duration-150"
            enter-from-class="opacity-0"
            leave-active-class="transition-opacity duration-150"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                @click="emit('close')"
            >
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-black/40 backdrop-blur-sm"
                ></div>

                <!-- Modal -->
                <div
                    class="relative bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden"
                    @click.stop
                >
                    <!-- Close Button -->
                    <button
                        @click="emit('close')"
                        class="absolute top-3 right-3 p-1.5 rounded-lg text-gray-400 dark:text-gray-500 hover:text-gray-600 dark:hover:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                    >
                        <X :size="18" />
                    </button>

                    <div class="p-6 pt-8">
                        <!-- Icon -->
                        <div
                            :class="[
                                'mx-auto w-12 h-12 rounded-xl flex items-center justify-center mb-4',
                                variantStyles[variant].bg,
                            ]"
                        >
                            <component
                                :is="icon || AlertTriangle"
                                :size="24"
                                :class="variantStyles[variant].text"
                            />
                        </div>

                        <!-- Content -->
                        <h3
                            class="text-lg font-semibold text-gray-900 dark:text-white text-center mb-2"
                        >
                            {{ title }}
                        </h3>
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400 text-center leading-relaxed"
                        >
                            {{ message }}
                        </p>
                    </div>

                    <!-- Actions -->
                    <div
                        class="flex border-t border-gray-100 dark:border-gray-700"
                    >
                        <button
                            @click="emit('close')"
                            :disabled="isLoading"
                            class="flex-1 px-4 py-3 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors disabled:opacity-50 border-r border-gray-100 dark:border-gray-700"
                        >
                            {{ cancelText }}
                        </button>
                        <button
                            @click="emit('confirm')"
                            :disabled="isLoading"
                            class="flex-1 px-4 py-3 text-sm font-medium text-white transition-colors disabled:opacity-50 flex items-center justify-center gap-2"
                            :class="variantStyles[variant].button"
                        >
                            <Loader
                                v-if="isLoading"
                                :size="16"
                                class="animate-spin"
                            />
                            {{ confirmText }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { ref } from "vue";
import Modal from "@/Components/Modal.vue";
import { AlertTriangle, Loader, Trash2 } from "lucide-vue-next";

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: "Usuń element" },
    message: {
        type: String,
        default:
            "Czy na pewno chcesz usunąć ten element? Tej akcji nie można cofnąć.",
    },
    confirmText: { type: String, default: "Usuń" },
    cancelText: { type: String, default: "Anuluj" },
    isDeleting: { type: Boolean, default: false },
});

const emit = defineEmits(["close", "confirm"]);
</script>

<template>
    <Modal :show="show" max-width="md" @close="emit('close')">
        <div class="p-6">
            <!-- Icon -->
            <div
                class="mx-auto w-14 h-14 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center mb-4"
            >
                <AlertTriangle
                    :size="28"
                    class="text-red-600 dark:text-red-400"
                />
            </div>

            <!-- Content -->
            <h3
                class="text-lg font-semibold text-gray-900 dark:text-white text-center mb-2"
            >
                {{ title }}
            </h3>
            <p
                class="text-sm text-gray-500 dark:text-gray-400 text-center mb-6"
            >
                {{ message }}
            </p>

            <!-- Actions -->
            <div class="flex gap-3">
                <button
                    @click="emit('close')"
                    :disabled="isDeleting"
                    class="flex-1 px-4 py-2.5 rounded-xl border-2 border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 text-sm font-medium hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors disabled:opacity-50"
                >
                    {{ cancelText }}
                </button>
                <button
                    @click="emit('confirm')"
                    :disabled="isDeleting"
                    class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-red-600 text-white text-sm font-medium hover:bg-red-700 transition-colors disabled:opacity-50"
                >
                    <Loader v-if="isDeleting" :size="16" class="animate-spin" />
                    <Trash2 v-else :size="16" />
                    {{ confirmText }}
                </button>
            </div>
        </div>
    </Modal>
</template>

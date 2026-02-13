<script setup>
import { ref, watch, computed } from "vue";
import { X, Save, AlertCircle } from "lucide-vue-next";

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    flashcard: {
        type: Object,
        default: null,
    },
    uploadId: {
        type: [Number, String],
        default: null,
    },
    isLoading: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["close", "save"]);

const form = ref({
    question: "",
    answer: "",
    category: "",
    difficulty: "medium",
});

const errors = ref({});

const isEditing = computed(() => props.flashcard !== null);
const title = computed(() =>
    isEditing.value ? "Edytuj fiszkę" : "Nowa fiszka",
);

// Initialize form when flashcard changes
watch(
    () => props.flashcard,
    (newFlashcard) => {
        if (newFlashcard) {
            form.value = {
                question: newFlashcard.question || "",
                answer: newFlashcard.answer || "",
                category: newFlashcard.category || "",
                difficulty: newFlashcard.difficulty || "medium",
            };
        } else {
            form.value = {
                question: "",
                answer: "",
                category: "",
                difficulty: "medium",
            };
        }
        errors.value = {};
    },
    { immediate: true },
);

// Reset form when modal opens/closes
watch(
    () => props.show,
    (isShown) => {
        if (!isShown) {
            errors.value = {};
        }
    },
);

const validate = () => {
    errors.value = {};

    if (!form.value.question.trim()) {
        errors.value.question = "Pytanie jest wymagane";
    } else if (form.value.question.length > 2000) {
        errors.value.question = "Pytanie może mieć max 2000 znaków";
    }

    if (!form.value.answer.trim()) {
        errors.value.answer = "Odpowiedź jest wymagana";
    } else if (form.value.answer.length > 5000) {
        errors.value.answer = "Odpowiedź może mieć max 5000 znaków";
    }

    return Object.keys(errors.value).length === 0;
};

const handleSave = () => {
    if (!validate()) return;

    emit("save", {
        ...form.value,
        id: props.flashcard?.id,
        upload_id: props.uploadId || props.flashcard?.upload_id,
    });
};

const handleClose = () => {
    emit("close");
};

const difficultyOptions = [
    {
        value: "easy",
        label: "Łatwa",
        color: "text-green-600 bg-green-50 dark:text-green-400 dark:bg-green-900/30",
    },
    {
        value: "medium",
        label: "Średnia",
        color: "text-yellow-600 bg-yellow-50 dark:text-yellow-400 dark:bg-yellow-900/30",
    },
    {
        value: "hard",
        label: "Trudna",
        color: "text-red-600 bg-red-50 dark:text-red-400 dark:bg-red-900/30",
    },
];
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="show" class="fixed inset-0 z-50 overflow-y-auto">
                <!-- Backdrop -->
                <div
                    class="fixed inset-0 bg-black/50 backdrop-blur-sm"
                    @click="handleClose"
                />

                <!-- Modal -->
                <div class="flex min-h-full items-center justify-center p-4">
                    <Transition
                        enter-active-class="transition ease-out duration-200"
                        enter-from-class="opacity-0 scale-95"
                        enter-to-class="opacity-100 scale-100"
                        leave-active-class="transition ease-in duration-150"
                        leave-from-class="opacity-100 scale-100"
                        leave-to-class="opacity-0 scale-95"
                    >
                        <div
                            v-if="show"
                            class="relative w-full max-w-lg transform rounded-2xl bg-white dark:bg-gray-800 p-6 shadow-2xl"
                        >
                            <!-- Header -->
                            <div class="flex items-center justify-between mb-6">
                                <h3
                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ title }}
                                </h3>
                                <button
                                    @click="handleClose"
                                    class="rounded-lg p-2 text-gray-400 dark:text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700 hover:text-gray-600 dark:hover:text-gray-300 transition-colors"
                                >
                                    <X :size="20" />
                                </button>
                            </div>

                            <!-- Form -->
                            <form
                                @submit.prevent="handleSave"
                                class="space-y-4"
                            >
                                <!-- Question -->
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
                                    >
                                        Pytanie
                                        <span
                                            class="text-red-500 dark:text-red-400"
                                            >*</span
                                        >
                                    </label>
                                    <textarea
                                        v-model="form.question"
                                        rows="3"
                                        :class="[
                                            'w-full rounded-xl border-2 px-4 py-3 text-sm transition-colors resize-none bg-white dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500',
                                            errors.question
                                                ? 'border-red-300 dark:border-red-500 focus:border-red-500 focus:ring-red-500'
                                                : 'border-gray-200 dark:border-gray-600 focus:border-purple-500 dark:focus:border-purple-400 focus:ring-purple-500',
                                        ]"
                                        placeholder="Wpisz pytanie..."
                                    />
                                    <p
                                        v-if="errors.question"
                                        class="mt-1 text-xs text-red-600 dark:text-red-400 flex items-center gap-1"
                                    >
                                        <AlertCircle :size="12" />
                                        {{ errors.question }}
                                    </p>
                                    <p
                                        class="mt-1 text-xs text-gray-400 dark:text-gray-500 text-right"
                                    >
                                        {{ form.question.length }}/2000
                                    </p>
                                </div>

                                <!-- Answer -->
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
                                    >
                                        Odpowiedź
                                        <span
                                            class="text-red-500 dark:text-red-400"
                                            >*</span
                                        >
                                    </label>
                                    <textarea
                                        v-model="form.answer"
                                        rows="4"
                                        :class="[
                                            'w-full rounded-xl border-2 px-4 py-3 text-sm transition-colors resize-none bg-white dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500',
                                            errors.answer
                                                ? 'border-red-300 dark:border-red-500 focus:border-red-500 focus:ring-red-500'
                                                : 'border-gray-200 dark:border-gray-600 focus:border-purple-500 dark:focus:border-purple-400 focus:ring-purple-500',
                                        ]"
                                        placeholder="Wpisz odpowiedź..."
                                    />
                                    <p
                                        v-if="errors.answer"
                                        class="mt-1 text-xs text-red-600 dark:text-red-400 flex items-center gap-1"
                                    >
                                        <AlertCircle :size="12" />
                                        {{ errors.answer }}
                                    </p>
                                    <p
                                        class="mt-1 text-xs text-gray-400 dark:text-gray-500 text-right"
                                    >
                                        {{ form.answer.length }}/5000
                                    </p>
                                </div>

                                <!-- Category & Difficulty Row -->
                                <div class="grid grid-cols-2 gap-4">
                                    <!-- Category -->
                                    <div>
                                        <label
                                            class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
                                        >
                                            Kategoria
                                        </label>
                                        <input
                                            v-model="form.category"
                                            type="text"
                                            class="w-full rounded-xl border-2 border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 px-4 py-2.5 text-sm focus:border-purple-500 dark:focus:border-purple-400 focus:ring-purple-500 transition-colors"
                                            placeholder="np. Historia"
                                        />
                                    </div>

                                    <!-- Difficulty -->
                                    <div>
                                        <label
                                            class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
                                        >
                                            Trudność
                                        </label>
                                        <div class="flex gap-2">
                                            <button
                                                v-for="opt in difficultyOptions"
                                                :key="opt.value"
                                                type="button"
                                                @click="
                                                    form.difficulty = opt.value
                                                "
                                                :class="[
                                                    'flex-1 px-3 py-2 rounded-lg text-xs font-medium transition-all',
                                                    form.difficulty ===
                                                    opt.value
                                                        ? opt.color +
                                                          ' ring-2 ring-offset-1 ring-current dark:ring-offset-gray-800'
                                                        : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-600',
                                                ]"
                                            >
                                                {{ opt.label }}
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Actions -->
                                <div
                                    class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700"
                                >
                                    <button
                                        type="button"
                                        @click="handleClose"
                                        class="px-4 py-2.5 rounded-xl text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors"
                                    >
                                        Anuluj
                                    </button>
                                    <button
                                        type="submit"
                                        :disabled="isLoading"
                                        class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-purple-600 hover:bg-purple-700 dark:bg-purple-500 dark:hover:bg-purple-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors flex items-center gap-2"
                                    >
                                        <Save :size="16" />
                                        {{
                                            isLoading
                                                ? "Zapisywanie..."
                                                : "Zapisz"
                                        }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </Transition>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

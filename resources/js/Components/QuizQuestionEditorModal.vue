<script setup>
import { ref, watch, computed } from "vue";
import {
    X,
    Save,
    Plus,
    Trash2,
    AlertCircle,
    CheckCircle,
} from "lucide-vue-next";

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    question: {
        type: Object,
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
    options: ["", ""],
    correct_answer: 0,
});

const errors = ref({});

const isEditing = computed(() => props.question !== null);
const title = computed(() =>
    isEditing.value ? "Edytuj pytanie" : "Nowe pytanie",
);

// Initialize form when question changes
watch(
    () => props.question,
    (newQuestion) => {
        if (newQuestion) {
            form.value = {
                question: newQuestion.question || "",
                options: [...(newQuestion.options || ["", ""])],
                correct_answer: newQuestion.correct_answer ?? 0,
            };
        } else {
            form.value = {
                question: "",
                options: ["", ""],
                correct_answer: 0,
            };
        }
        errors.value = {};
    },
    { immediate: true },
);

// Reset form when modal closes
watch(
    () => props.show,
    (isShown) => {
        if (!isShown) {
            errors.value = {};
        }
    },
);

const addOption = () => {
    if (form.value.options.length < 6) {
        form.value.options.push("");
    }
};

const removeOption = (index) => {
    if (form.value.options.length > 2) {
        form.value.options.splice(index, 1);
        // Adjust correct_answer if needed
        if (form.value.correct_answer >= form.value.options.length) {
            form.value.correct_answer = form.value.options.length - 1;
        }
        if (form.value.correct_answer === index) {
            form.value.correct_answer = 0;
        } else if (form.value.correct_answer > index) {
            form.value.correct_answer--;
        }
    }
};

const setCorrectAnswer = (index) => {
    form.value.correct_answer = index;
};

const validate = () => {
    errors.value = {};

    if (!form.value.question.trim()) {
        errors.value.question = "Treść pytania jest wymagana";
    } else if (form.value.question.length > 2000) {
        errors.value.question = "Pytanie może mieć max 2000 znaków";
    }

    const filledOptions = form.value.options.filter((o) => o.trim());
    if (filledOptions.length < 2) {
        errors.value.options = "Musisz podać minimum 2 odpowiedzi";
    }

    // Check if all options are filled
    const emptyIndex = form.value.options.findIndex((o) => !o.trim());
    if (emptyIndex !== -1 && emptyIndex < form.value.options.length) {
        // Only error if there are empty options between filled ones
        const hasFilledAfter = form.value.options
            .slice(emptyIndex + 1)
            .some((o) => o.trim());
        if (hasFilledAfter) {
            errors.value.options =
                "Uzupełnij wszystkie odpowiedzi lub usuń puste";
        }
    }

    // Check correct answer is valid
    if (!form.value.options[form.value.correct_answer]?.trim()) {
        errors.value.correct_answer = "Poprawna odpowiedź nie może być pusta";
    }

    return Object.keys(errors.value).length === 0;
};

const handleSave = () => {
    if (!validate()) return;

    // Filter out empty options and adjust correct_answer
    const filledOptions = form.value.options.filter((o) => o.trim());
    const originalCorrectText = form.value.options[form.value.correct_answer];
    const newCorrectIndex = filledOptions.findIndex(
        (o) => o === originalCorrectText,
    );

    emit("save", {
        id: props.question?.id,
        question: form.value.question.trim(),
        options: filledOptions,
        correct_answer: newCorrectIndex >= 0 ? newCorrectIndex : 0,
    });
};

const handleClose = () => {
    emit("close");
};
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
                                class="space-y-5"
                            >
                                <!-- Question -->
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1"
                                    >
                                        Treść pytania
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
                                                : 'border-gray-200 dark:border-gray-600 focus:border-orange-500 dark:focus:border-orange-400 focus:ring-orange-500',
                                        ]"
                                        placeholder="Wpisz treść pytania..."
                                    />
                                    <p
                                        v-if="errors.question"
                                        class="mt-1 text-xs text-red-600 dark:text-red-400 flex items-center gap-1"
                                    >
                                        <AlertCircle :size="12" />
                                        {{ errors.question }}
                                    </p>
                                </div>

                                <!-- Options -->
                                <div>
                                    <label
                                        class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2"
                                    >
                                        Odpowiedzi
                                        <span
                                            class="text-red-500 dark:text-red-400"
                                            >*</span
                                        >
                                        <span
                                            class="text-xs text-gray-400 dark:text-gray-500 font-normal ml-2"
                                        >
                                            (kliknij ✓ aby oznaczyć poprawną)
                                        </span>
                                    </label>

                                    <div class="space-y-2">
                                        <div
                                            v-for="(
                                                option, index
                                            ) in form.options"
                                            :key="index"
                                            class="flex items-center gap-2"
                                        >
                                            <!-- Correct answer indicator/button -->
                                            <button
                                                type="button"
                                                @click="setCorrectAnswer(index)"
                                                :class="[
                                                    'flex-shrink-0 w-8 h-8 rounded-lg flex items-center justify-center transition-all',
                                                    form.correct_answer ===
                                                    index
                                                        ? 'bg-green-100 dark:bg-green-900/30 text-green-600 dark:text-green-400 ring-2 ring-green-500 dark:ring-green-400'
                                                        : 'bg-gray-100 dark:bg-gray-700 text-gray-400 dark:text-gray-500 hover:bg-gray-200 dark:hover:bg-gray-600',
                                                ]"
                                                :title="
                                                    form.correct_answer ===
                                                    index
                                                        ? 'Poprawna odpowiedź'
                                                        : 'Ustaw jako poprawną'
                                                "
                                            >
                                                <CheckCircle :size="18" />
                                            </button>

                                            <!-- Option input -->
                                            <input
                                                v-model="form.options[index]"
                                                type="text"
                                                :class="[
                                                    'flex-1 rounded-xl border-2 px-4 py-2.5 text-sm transition-colors bg-white dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500',
                                                    form.correct_answer ===
                                                    index
                                                        ? 'border-green-300 dark:border-green-600 bg-green-50 dark:bg-green-900/20 focus:border-green-500'
                                                        : 'border-gray-200 dark:border-gray-600 focus:border-orange-500 dark:focus:border-orange-400',
                                                ]"
                                                :placeholder="`Odpowiedź ${index + 1}`"
                                            />

                                            <!-- Remove button -->
                                            <button
                                                v-if="form.options.length > 2"
                                                type="button"
                                                @click="removeOption(index)"
                                                class="flex-shrink-0 w-8 h-8 rounded-lg flex items-center justify-center bg-gray-100 dark:bg-gray-700 text-gray-400 dark:text-gray-500 hover:bg-red-100 dark:hover:bg-red-900/30 hover:text-red-600 dark:hover:text-red-400 transition-colors"
                                                title="Usuń odpowiedź"
                                            >
                                                <Trash2 :size="16" />
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Add option button -->
                                    <button
                                        v-if="form.options.length < 6"
                                        type="button"
                                        @click="addOption"
                                        class="mt-3 w-full py-2 rounded-xl border-2 border-dashed border-gray-300 dark:border-gray-600 text-sm text-gray-500 dark:text-gray-400 hover:border-orange-400 dark:hover:border-orange-500 hover:text-orange-600 dark:hover:text-orange-400 transition-colors flex items-center justify-center gap-2"
                                    >
                                        <Plus :size="16" />
                                        Dodaj odpowiedź (max 6)
                                    </button>

                                    <p
                                        v-if="errors.options"
                                        class="mt-2 text-xs text-red-600 dark:text-red-400 flex items-center gap-1"
                                    >
                                        <AlertCircle :size="12" />
                                        {{ errors.options }}
                                    </p>
                                    <p
                                        v-if="errors.correct_answer"
                                        class="mt-2 text-xs text-red-600 dark:text-red-400 flex items-center gap-1"
                                    >
                                        <AlertCircle :size="12" />
                                        {{ errors.correct_answer }}
                                    </p>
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
                                        class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-orange-600 hover:bg-orange-700 dark:bg-orange-500 dark:hover:bg-orange-600 disabled:opacity-50 disabled:cursor-not-allowed transition-colors flex items-center gap-2"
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

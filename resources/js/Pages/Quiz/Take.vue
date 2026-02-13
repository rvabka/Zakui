<script setup>
import { ref, computed, watch } from "vue";
import { Head, router } from "@inertiajs/vue3";
import { useDebounceFn } from "@vueuse/core";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import {
    ArrowLeft,
    ArrowRight,
    Check,
    X,
    Send,
    AlertCircle,
    Loader2,
} from "lucide-vue-next";

const props = defineProps({
    quiz: Object,
});

const currentQuestionIndex = ref(0);
const answers = ref({});
const isSubmitting = ref(false);
const isSaving = ref(false);
const lastSavedAnswers = ref({});

// Zainicjalizuj odpowiedzi z zapisanych
if (props.quiz.user_answers) {
    answers.value = { ...props.quiz.user_answers };
    lastSavedAnswers.value = { ...props.quiz.user_answers };
}

const questions = computed(() => props.quiz.questions || []);
const currentQuestion = computed(
    () => questions.value[currentQuestionIndex.value],
);
const progress = computed(
    () => ((currentQuestionIndex.value + 1) / questions.value.length) * 100,
);

const answeredCount = computed(() => {
    return Object.keys(answers.value).filter(
        (k) => answers.value[k] !== null && answers.value[k] !== undefined,
    ).length;
});

const canSubmit = computed(
    () => answeredCount.value === questions.value.length,
);

// Auto-save answer to database
const saveAnswerToDb = async (questionId, answer) => {
    if (isSaving.value) return;

    // Skip if answer hasn't changed
    if (lastSavedAnswers.value[questionId] === answer) return;

    isSaving.value = true;
    try {
        const csrfToken =
            document.querySelector('meta[name="csrf-token"]')?.content || "";
        const response = await fetch(`/quizzes/${props.quiz.id}/answer`, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken,
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
            body: JSON.stringify({
                question_id: questionId,
                answer: answer,
            }),
        });

        if (response.ok) {
            lastSavedAnswers.value[questionId] = answer;
        }
    } catch (error) {
        console.error("Failed to save answer:", error);
    } finally {
        isSaving.value = false;
    }
};

// Debounced save to avoid too many requests
const debouncedSave = useDebounceFn(saveAnswerToDb, 300);

const selectAnswer = (optionIndex) => {
    if (!currentQuestion.value) return;
    const questionId = currentQuestion.value.id;
    answers.value[questionId] = optionIndex;

    // Auto-save to database
    debouncedSave(questionId, optionIndex);
};

const isSelected = (optionIndex) => {
    if (!currentQuestion.value) return false;
    return answers.value[currentQuestion.value.id] === optionIndex;
};

const goToQuestion = (index) => {
    if (index >= 0 && index < questions.value.length) {
        currentQuestionIndex.value = index;
    }
};

const nextQuestion = () => {
    if (currentQuestionIndex.value < questions.value.length - 1) {
        currentQuestionIndex.value++;
    }
};

const prevQuestion = () => {
    if (currentQuestionIndex.value > 0) {
        currentQuestionIndex.value--;
    }
};

const submitQuiz = async () => {
    if (!canSubmit.value || isSubmitting.value) return;

    isSubmitting.value = true;

    router.post(
        `/quizzes/${props.quiz.id}/submit`,
        {
            answers: answers.value,
        },
        {
            onFinish: () => {
                isSubmitting.value = false;
            },
        },
    );
};

const goBack = () => {
    router.visit(route("quizzes.index"));
};
</script>

<template>
    <Head :title="`Quiz: ${quiz.title}`" />

    <DashboardLayout>
        <div class="min-h-screen space-y-6 pb-20">
            <div class="flex items-center justify-between">
                <button
                    @click="goBack"
                    class="inline-flex items-center text-sm font-medium text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors"
                >
                    <ArrowLeft :size="18" class="mr-2" />
                    Wróć
                </button>

                <div class="text-right flex items-center gap-3">
                    <div
                        v-if="isSaving"
                        class="flex items-center gap-1.5 text-sm text-gray-400 dark:text-gray-500"
                    >
                        <Loader2 :size="14" class="animate-spin" />
                        <span>Zapisuję...</span>
                    </div>
                    <div>
                        <p
                            class="text-sm text-gray-500 dark:text-gray-400 font-light"
                        >
                            Postęp
                        </p>
                        <p
                            class="text-2xl font-light text-gray-900 dark:text-white tabular-nums"
                        >
                            {{ currentQuestionIndex + 1 }} /
                            {{ questions.length }}
                        </p>
                    </div>
                </div>
            </div>

            <div
                class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700"
            >
                <div
                    class="h-full bg-indigo-600 transition-all duration-300"
                    :style="{ width: `${progress}%` }"
                />
            </div>

            <div class="mx-auto max-w-3xl">
                <div
                    v-if="currentQuestion"
                    class="rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-8"
                >
                    <div class="mb-8">
                        <span
                            class="inline-flex items-center rounded-lg bg-indigo-50 dark:bg-indigo-900/30 px-3 py-1.5 text-sm font-medium text-indigo-700 dark:text-indigo-400 mb-4"
                        >
                            Pytanie {{ currentQuestionIndex + 1 }}
                        </span>
                        <h2
                            class="text-xl font-semibold text-gray-900 dark:text-white"
                        >
                            {{ currentQuestion.question }}
                        </h2>
                    </div>

                    <div class="space-y-3">
                        <button
                            v-for="(option, index) in currentQuestion.options"
                            :key="index"
                            @click="selectAnswer(index)"
                            :class="[
                                'w-full rounded-2xl border-2 p-5 text-left transition-all',
                                isSelected(index)
                                    ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/30'
                                    : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-indigo-300 dark:hover:border-indigo-600 hover:bg-gray-50 dark:hover:bg-gray-700',
                            ]"
                        >
                            <div class="flex items-start gap-4">
                                <div
                                    :class="[
                                        'flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-lg text-sm font-semibold',
                                        isSelected(index)
                                            ? 'bg-indigo-600 text-white'
                                            : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300',
                                    ]"
                                >
                                    {{ ["A", "B", "C", "D"][index] }}
                                </div>
                                <span
                                    class="text-gray-900 dark:text-white pt-1"
                                    >{{ option }}</span
                                >
                            </div>
                        </button>
                    </div>

                    <div
                        class="mt-8 flex items-center justify-between border-t border-gray-200 dark:border-gray-700 pt-6"
                    >
                        <button
                            @click="prevQuestion"
                            :disabled="currentQuestionIndex === 0"
                            :class="[
                                'inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-medium transition-colors',
                                currentQuestionIndex === 0
                                    ? 'text-gray-400 dark:text-gray-600 cursor-not-allowed'
                                    : 'text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700',
                            ]"
                        >
                            <ArrowLeft :size="16" />
                            Poprzednie
                        </button>

                        <button
                            v-if="currentQuestionIndex < questions.length - 1"
                            @click="nextQuestion"
                            class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition-colors"
                        >
                            Następne
                            <ArrowRight :size="16" />
                        </button>

                        <button
                            v-else
                            @click="submitQuiz"
                            :disabled="!canSubmit || isSubmitting"
                            :class="[
                                'inline-flex items-center gap-2 rounded-xl px-6 py-2.5 text-sm font-semibold transition-colors',
                                canSubmit && !isSubmitting
                                    ? 'bg-green-600 text-white hover:bg-green-700'
                                    : 'bg-gray-300 text-gray-500 cursor-not-allowed',
                            ]"
                        >
                            <Send :size="16" />
                            {{ isSubmitting ? "Wysyłanie..." : "Zakończ quiz" }}
                        </button>
                    </div>
                </div>

                <div
                    class="mt-6 rounded-2xl border-2 border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-5"
                >
                    <p
                        class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-4"
                    >
                        Nawigacja ({{ answeredCount }}/{{ questions.length }}
                        odpowiedzi)
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="(q, index) in questions"
                            :key="q.id"
                            @click="goToQuestion(index)"
                            :class="[
                                'h-10 w-10 rounded-xl text-sm font-medium transition-all',
                                currentQuestionIndex === index
                                    ? 'bg-indigo-600 text-white'
                                    : answers[q.id] !== undefined &&
                                        answers[q.id] !== null
                                      ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 border-2 border-green-200 dark:border-green-800'
                                      : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600',
                            ]"
                        >
                            {{ index + 1 }}
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </DashboardLayout>
</template>

<script setup>
import { ref, computed, watch } from "vue";
import { router } from "@inertiajs/vue3";
import {
    ArrowLeft,
    ArrowRight,
    Send,
    AlertCircle,
    RotateCcw,
    Eye,
    Loader2,
} from "lucide-vue-next";
import { useToast } from "vue-toastification";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import QuizScoreCard from "@/Components/Quiz/QuizScoreCard.vue";
import QuizStatsGrid from "@/Components/Quiz/QuizStatsGrid.vue";
import QuizQuestionsReview from "@/Components/Quiz/QuizQuestionsReview.vue";

const props = defineProps({
    quiz: Object,
    onExit: Function,
});

const emit = defineEmits(["completed", "reset"]);

const toast = useToast();
const currentQuestionIndex = ref(0);
const answers = ref(props.quiz?.user_answers || {});
const lastSavedAnswers = ref(
    props.quiz?.user_answers ? { ...props.quiz.user_answers } : {},
);
const isSubmitting = ref(false);
const isSaving = ref(false);
const isCompleted = ref(props.quiz?.status === "completed");
const showReviewMode = ref(false);
const showResetModal = ref(false);
const isResetting = ref(false);

// Watch for quiz changes (after reset)
watch(
    () => props.quiz,
    (newQuiz) => {
        if (newQuiz) {
            answers.value = newQuiz.user_answers || {};
            lastSavedAnswers.value = newQuiz.user_answers
                ? { ...newQuiz.user_answers }
                : {};
            isCompleted.value = newQuiz.status === "completed";
            if (
                newQuiz.status === "draft" ||
                newQuiz.status === "in_progress"
            ) {
                showReviewMode.value = false;
            }
        }
    },
    { deep: true },
);

const questions = computed(() => props.quiz?.questions || []);
const currentQuestion = computed(
    () => questions.value[currentQuestionIndex.value],
);
const progress = computed(() =>
    questions.value.length > 0
        ? ((currentQuestionIndex.value + 1) / questions.value.length) * 100
        : 0,
);
const answeredCount = computed(
    () =>
        Object.keys(answers.value).filter(
            (k) => answers.value[k] !== null && answers.value[k] !== undefined,
        ).length,
);
const canSubmit = computed(
    () => answeredCount.value === questions.value.length,
);

const scoreStats = computed(() => {
    let correct = 0,
        incorrect = 0;
    questions.value.forEach((q) => {
        const a = answers.value[q.id];
        if (a !== undefined && a !== null)
            a === q.correct_answer ? correct++ : incorrect++;
    });
    return {
        correct,
        incorrect,
        total: questions.value.length,
        percentage:
            questions.value.length > 0
                ? Math.round((correct / questions.value.length) * 100)
                : 0,
    };
});

const isPassed = computed(
    () => scoreStats.value.percentage >= (props.quiz?.passing_score || 60),
);

// Auto-save answer to database
let saveTimeout = null;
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

const selectAnswer = (i) => {
    if (!currentQuestion.value || isCompleted.value) return;
    const questionId = currentQuestion.value.id;
    answers.value[questionId] = i;

    // Debounced auto-save to database
    if (saveTimeout) clearTimeout(saveTimeout);
    saveTimeout = setTimeout(() => saveAnswerToDb(questionId, i), 300);
};
const isSelected = (i) =>
    currentQuestion.value
        ? answers.value[currentQuestion.value.id] === i
        : false;
const goToQuestion = (i) => {
    if (i >= 0 && i < questions.value.length) currentQuestionIndex.value = i;
};
const nextQuestion = () => {
    if (currentQuestionIndex.value < questions.value.length - 1)
        currentQuestionIndex.value++;
};
const prevQuestion = () => {
    if (currentQuestionIndex.value > 0) currentQuestionIndex.value--;
};

const submitQuiz = async () => {
    if (!canSubmit.value || isSubmitting.value) return;
    isSubmitting.value = true;
    try {
        await router.post(
            `/quizzes/${props.quiz.id}/submit`,
            { answers: answers.value },
            {
                preserveScroll: true,
                preserveState: false,
                onSuccess: () => {
                    isSubmitting.value = false;
                    isCompleted.value = true;
                    toast.success("Quiz zakończony!");
                    emit("completed");
                },
                onError: () => {
                    isSubmitting.value = false;
                    toast.error("Błąd wysyłania");
                },
            },
        );
    } catch {
        isSubmitting.value = false;
    }
};

const confirmResetQuiz = () => {
    if (!props.quiz) return;
    isResetting.value = true;
    router.post(
        `/quizzes/${props.quiz.id}/reset`,
        {},
        {
            preserveScroll: true,
            preserveState: false,
            onSuccess: () => {
                toast.success("Quiz zresetowany");
                answers.value = {};
                isCompleted.value = false;
                showReviewMode.value = false;
                currentQuestionIndex.value = 0;
                showResetModal.value = false;
                isResetting.value = false;
                emit("reset");
            },
            onError: () => {
                isResetting.value = false;
                showResetModal.value = false;
                toast.error("Błąd resetowania");
            },
        },
    );
};

const toggleReviewMode = () => {
    showReviewMode.value = !showReviewMode.value;
    if (showReviewMode.value) currentQuestionIndex.value = 0;
};
</script>

<template>
    <div class="h-full flex flex-col bg-white dark:bg-gray-800 overflow-hidden">
        <!-- Result View - Using Shared Components -->
        <div
            v-if="
                (isCompleted || quiz.status === 'completed') && !showReviewMode
            "
            class="flex-1 flex flex-col overflow-hidden"
        >
            <!-- Header -->
            <div
                class="flex items-center justify-between px-4 py-2.5 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 flex-shrink-0"
            >
                <button
                    @click="onExit"
                    class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white"
                >
                    <ArrowLeft :size="16" />
                    <span>Wróć do listy</span>
                </button>
                <button
                    @click="showResetModal = true"
                    class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 text-xs font-medium flex items-center gap-1.5"
                >
                    <RotateCcw :size="14" />
                    Ponów
                </button>
            </div>

            <!-- Results Content - Scrollable -->
            <div
                class="flex-1 overflow-y-auto p-3 sm:p-4 space-y-3 sm:space-y-4"
            >
                <div class="text-center mb-2">
                    <h3
                        class="text-sm sm:text-base font-semibold text-gray-900 dark:text-white"
                    >
                        {{ quiz.title }}
                    </h3>
                </div>

                <QuizScoreCard
                    :percentage="scoreStats.percentage"
                    :isPassed="isPassed"
                    compact
                />

                <QuizStatsGrid
                    :correctCount="scoreStats.correct"
                    :incorrectCount="scoreStats.incorrect"
                    :passingScore="quiz.passing_score || 60"
                    compact
                />

                <!-- Review Button -->
                <button
                    @click="toggleReviewMode"
                    class="w-full flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-white dark:bg-gray-700 border-2 border-gray-200 dark:border-gray-600 hover:border-indigo-300 dark:hover:border-indigo-500 text-sm font-medium text-gray-700 dark:text-gray-200 transition-colors"
                >
                    <Eye :size="16" />
                    Przejrzyj odpowiedzi
                </button>

                <QuizQuestionsReview
                    :questions="questions"
                    :userAnswers="answers"
                    compact
                />
            </div>
        </div>

        <!-- Review Mode - Step by Step -->
        <div v-else-if="showReviewMode" class="flex-1 flex flex-col h-full">
            <div
                class="flex items-center justify-between px-4 py-2 bg-gray-50 dark:bg-gray-900 border-b border-gray-200 dark:border-gray-700 flex-shrink-0"
            >
                <button
                    @click="toggleReviewMode"
                    class="flex items-center text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white"
                >
                    <ArrowLeft :size="16" class="mr-1" />Wyniki
                </button>
                <span class="text-xs text-gray-500 dark:text-gray-400"
                    >{{ currentQuestionIndex + 1 }}/{{ questions.length }}</span
                >
            </div>
            <div class="flex-1 overflow-y-auto p-3">
                <div
                    v-if="currentQuestion"
                    class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4"
                >
                    <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">
                        Pytanie {{ currentQuestionIndex + 1 }}
                    </p>
                    <h2
                        class="text-base font-semibold text-gray-900 dark:text-white mb-3"
                    >
                        {{ currentQuestion.question }}
                    </h2>
                    <div class="space-y-2">
                        <div
                            v-for="(opt, i) in currentQuestion.options"
                            :key="i"
                            :class="[
                                'p-3 rounded-lg border-2 text-sm',
                                i === currentQuestion.correct_answer
                                    ? 'border-green-500 bg-green-50 dark:bg-green-900/30'
                                    : answers[currentQuestion.id] === i
                                      ? 'border-red-500 bg-red-50 dark:bg-red-900/30'
                                      : 'border-gray-200 dark:border-gray-600',
                            ]"
                        >
                            <div class="flex items-center gap-2">
                                <span
                                    :class="[
                                        'w-6 h-6 rounded flex items-center justify-center text-xs font-medium',
                                        i === currentQuestion.correct_answer
                                            ? 'bg-green-600 text-white'
                                            : answers[currentQuestion.id] === i
                                              ? 'bg-red-600 text-white'
                                              : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300',
                                    ]"
                                >
                                    {{ ["A", "B", "C", "D"][i] }}
                                </span>
                                <span class="text-gray-900 dark:text-white">{{
                                    opt
                                }}</span>
                            </div>
                        </div>
                    </div>
                    <div
                        class="flex justify-between mt-4 pt-3 border-t border-gray-100 dark:border-gray-700"
                    >
                        <button
                            @click="prevQuestion"
                            :disabled="currentQuestionIndex === 0"
                            class="flex items-center gap-1 px-3 py-1.5 text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded disabled:opacity-40"
                        >
                            <ArrowLeft :size="14" />Poprzednie
                        </button>
                        <button
                            v-if="currentQuestionIndex < questions.length - 1"
                            @click="nextQuestion"
                            class="flex items-center gap-1 px-3 py-1.5 text-sm bg-indigo-600 text-white rounded hover:bg-indigo-700"
                        >
                            Następne<ArrowRight :size="14" />
                        </button>
                        <button
                            v-else
                            @click="toggleReviewMode"
                            class="px-3 py-1.5 text-sm bg-indigo-600 text-white rounded hover:bg-indigo-700"
                        >
                            Zakończ
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quiz Game -->
        <div v-else class="flex-1 flex flex-col h-full">
            <div class="h-1 bg-gray-200 dark:bg-gray-700 w-full flex-shrink-0">
                <div
                    class="h-full bg-indigo-600 transition-all"
                    :style="{ width: `${progress}%` }"
                ></div>
            </div>
            <div
                class="flex items-center justify-between px-4 py-2 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 flex-shrink-0"
            >
                <button
                    @click="onExit"
                    class="flex items-center text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white"
                >
                    <ArrowLeft :size="16" class="mr-1" />Zakończ
                </button>
                <span class="text-sm font-medium text-gray-900 dark:text-white"
                    >{{ currentQuestionIndex + 1 }}/{{ questions.length }}</span
                >
            </div>

            <div class="flex-1 overflow-y-auto p-2 sm:p-3">
                <div
                    v-if="currentQuestion"
                    class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-3 sm:p-4 h-full flex flex-col"
                >
                    <div class="mb-2 sm:mb-3">
                        <span
                            class="inline-block px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 text-xs font-medium mb-1 sm:mb-2"
                            >Pytanie {{ currentQuestionIndex + 1 }}</span
                        >
                        <h2
                            class="text-sm sm:text-base font-semibold text-gray-900 dark:text-white leading-snug"
                        >
                            {{ currentQuestion.question }}
                        </h2>
                    </div>
                    <div class="flex-1 space-y-2">
                        <button
                            v-for="(opt, i) in currentQuestion.options"
                            :key="i"
                            @click="selectAnswer(i)"
                            :class="[
                                'w-full p-2.5 sm:p-3 rounded-lg border-2 text-left text-xs sm:text-sm transition-all',
                                isSelected(i)
                                    ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/30'
                                    : 'border-gray-200 dark:border-gray-600 hover:border-indigo-300 dark:hover:border-indigo-500',
                            ]"
                        >
                            <div class="flex items-center gap-2">
                                <span
                                    :class="[
                                        'w-5 h-5 sm:w-6 sm:h-6 rounded flex items-center justify-center text-[10px] sm:text-xs font-semibold flex-shrink-0',
                                        isSelected(i)
                                            ? 'bg-indigo-600 text-white'
                                            : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300',
                                    ]"
                                    >{{ ["A", "B", "C", "D"][i] }}</span
                                >
                                <span class="text-gray-900 dark:text-white">{{
                                    opt
                                }}</span>
                            </div>
                        </button>
                    </div>
                    <div
                        class="mt-3 bg-gray-50 dark:bg-gray-900/50 rounded-lg p-3 border border-gray-200 dark:border-gray-700"
                    >
                        <p
                            class="text-xs font-medium text-gray-600 dark:text-gray-400 mb-2"
                        >
                            Nawigacja
                        </p>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="(q, i) in questions"
                                :key="q.id"
                                @click="goToQuestion(i)"
                                :class="[
                                    'w-8 h-8 rounded-lg text-xs font-medium transition-all',
                                    currentQuestionIndex === i
                                        ? 'bg-indigo-600 text-white ring-2 ring-indigo-300'
                                        : answers[q.id] !== undefined
                                          ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400'
                                          : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-600 hover:bg-gray-100 dark:hover:bg-gray-600',
                                ]"
                            >
                                {{ i + 1 }}
                            </button>
                        </div>
                    </div>
                    <div
                        class="flex justify-between mt-4 pt-3 border-t border-gray-100 dark:border-gray-700"
                    >
                        <button
                            @click="prevQuestion"
                            :disabled="currentQuestionIndex === 0"
                            class="flex items-center gap-1 px-3 py-1.5 text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded disabled:opacity-40"
                        >
                            <ArrowLeft :size="14" />Wstecz
                        </button>
                        <button
                            v-if="currentQuestionIndex < questions.length - 1"
                            @click="nextQuestion"
                            class="flex items-center gap-1 px-3 py-1.5 text-sm bg-indigo-600 text-white rounded hover:bg-indigo-700"
                        >
                            Dalej<ArrowRight :size="14" />
                        </button>
                        <button
                            v-else
                            @click="submitQuiz"
                            :disabled="!canSubmit || isSubmitting"
                            class="flex items-center gap-1 px-4 py-1.5 text-sm bg-green-600 text-white rounded hover:bg-green-700 disabled:opacity-50"
                        >
                            <Send :size="14" />{{
                                isSubmitting ? "..." : "Zakończ"
                            }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reset Confirmation Modal -->
        <ConfirmModal
            :show="showResetModal"
            title="Zresetować quiz?"
            message="Twój postęp zostanie usunięty i będziesz mógł rozwiązać quiz od nowa."
            confirmText="Resetuj"
            variant="warning"
            :isLoading="isResetting"
            @close="showResetModal = false"
            @confirm="confirmResetQuiz"
        />
    </div>
</template>

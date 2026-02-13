<script setup>
import { computed, ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { useToast } from "vue-toastification";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import ConfirmModal from "@/Components/ConfirmModal.vue";
import QuizScoreCard from "@/Components/Quiz/QuizScoreCard.vue";
import QuizStatsGrid from "@/Components/Quiz/QuizStatsGrid.vue";
import QuizQuestionsReview from "@/Components/Quiz/QuizQuestionsReview.vue";
import { ArrowLeft, RotateCcw } from "lucide-vue-next";

const props = defineProps({
    quiz: Object,
});

const toast = useToast();
const showResetModal = ref(false);
const isResetting = ref(false);

const isPassed = computed(() => {
    return props.quiz.percentage >= (props.quiz.passing_score || 60);
});

const resetQuiz = () => {
    isResetting.value = true;
    router.post(
        `/quizzes/${props.quiz.id}/reset`,
        {},
        {
            onSuccess: () => {
                toast.success("Quiz zresetowany!");
                showResetModal.value = false;
                isResetting.value = false;
            },
            onError: () => {
                toast.error("Błąd resetowania quizu");
                isResetting.value = false;
            },
        },
    );
};

const correctCount = computed(() => props.quiz.score || 0);
const incorrectCount = computed(
    () => (props.quiz.max_score || 0) - (props.quiz.score || 0),
);
</script>

<template>
    <Head :title="`Wyniki: ${quiz.title}`" />

    <DashboardLayout>
        <div class="max-w-3xl mx-auto space-y-6">
            <!-- Back link -->
            <Link
                :href="route('quizzes.index')"
                class="inline-flex items-center text-sm text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"
            >
                <ArrowLeft :size="16" class="mr-1.5" />
                Wróć do quizów
            </Link>

            <!-- Header -->
            <div
                class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4"
            >
                <div>
                    <h1
                        class="text-2xl font-semibold text-gray-900 dark:text-white"
                    >
                        Wyniki quizu
                    </h1>
                    <p
                        class="text-sm text-gray-500 dark:text-gray-400 font-light mt-1"
                    >
                        {{ quiz.title }}
                    </p>
                </div>
                <button
                    @click="showResetModal = true"
                    class="inline-flex items-center gap-2 rounded-xl border-2 border-gray-200 dark:border-gray-600 px-4 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                >
                    <RotateCcw :size="16" />
                    Spróbuj ponownie
                </button>
            </div>

            <!-- Main Score Card -->
            <QuizScoreCard :percentage="quiz.percentage" :isPassed="isPassed" />

            <!-- Stats -->
            <QuizStatsGrid
                :correctCount="correctCount"
                :incorrectCount="incorrectCount"
                :passingScore="quiz.passing_score || 60"
                :timeSpent="quiz.time_spent"
            />

            <!-- Feedback -->
            <div
                v-if="quiz.feedback"
                class="bg-white dark:bg-gray-800 rounded-xl border-2 border-gray-200 dark:border-gray-700 p-5"
            >
                <h3 class="font-medium text-gray-900 dark:text-white mb-2">
                    Podsumowanie
                </h3>
                <p class="text-sm text-gray-600 dark:text-gray-400 font-light">
                    {{ quiz.feedback }}
                </p>
            </div>

            <!-- Questions Review -->
            <QuizQuestionsReview
                :questions="quiz.questions"
                :userAnswers="quiz.user_answers"
            />

            <!-- Bottom Actions -->
            <div class="flex gap-3">
                <Link
                    :href="route('quizzes.index')"
                    class="flex-1 inline-flex items-center justify-center gap-2 rounded-xl border-2 border-gray-200 dark:border-gray-600 px-4 py-3 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                >
                    Wróć do listy
                </Link>
                <button
                    @click="showResetModal = true"
                    class="flex-1 inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-3 text-sm font-semibold text-white hover:bg-indigo-700 transition-colors"
                >
                    <RotateCcw :size="16" />
                    Spróbuj ponownie
                </button>
            </div>
        </div>

        <!-- Reset Modal -->
        <ConfirmModal
            :show="showResetModal"
            title="Zresetować quiz?"
            message="Twój postęp zostanie usunięty i będziesz mógł rozwiązać quiz od nowa."
            confirmText="Resetuj"
            variant="warning"
            :isLoading="isResetting"
            @close="showResetModal = false"
            @confirm="resetQuiz"
        />
    </DashboardLayout>
</template>

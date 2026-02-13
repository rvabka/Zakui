<script setup>
import { ref, computed, onMounted } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import DashboardLayout from "@/Layouts/DashboardLayout.vue";
import { ArrowLeft, Play, FileQuestion, Clock, Target, CheckCircle, Trash2, ExternalLink } from "lucide-vue-next";

const props = defineProps({
    quiz: Object,
});

const cameFromStudyMode = ref(false);

onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);
    const referrer = document.referrer;
    cameFromStudyMode.value = urlParams.get('from') === 'study' || referrer.includes('/uploads/');
});

const goBack = () => {
    if (cameFromStudyMode.value && props.quiz.upload_id) {
        router.visit(`/uploads/${props.quiz.upload_id}`);
    } else {
        router.visit('/quizzes');
    }
};

const getStatusBadge = (status) => {
    switch (status) {
        case "draft": return { label: "Nowy", class: "bg-blue-50 text-blue-700 border-blue-200" };
        case "in_progress": return { label: "W trakcie", class: "bg-yellow-50 text-yellow-700 border-yellow-200" };
        case "completed": return { label: "Ukończony", class: "bg-green-50 text-green-700 border-green-200" };
        default: return { label: status, class: "bg-gray-50 text-gray-700 border-gray-200" };
    }
};

const deleteQuiz = () => {
    if (confirm("Czy na pewno chcesz usunąć ten quiz?")) {
        router.delete(`/quizzes/${props.quiz.id}`, { onSuccess: goBack });
    }
};

const backLabel = computed(() => cameFromStudyMode.value ? 'Wróć do trybu nauki' : 'Wróć do listy');
</script>

<template>
    <Head :title="quiz.title" />

    <DashboardLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <button @click="goBack" class="inline-flex items-center text-sm font-medium text-gray-600 hover:text-gray-900 transition-colors">
                    <ArrowLeft :size="18" class="mr-2" />
                    {{ backLabel }}
                </button>

                <div class="flex items-center gap-3">
                    <Link
                        v-if="quiz.status === 'completed'"
                        :href="`/quizzes/${quiz.id}/results`"
                        class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 transition-colors"
                    >
                        <CheckCircle :size="18" />
                        Zobacz wyniki
                    </Link>
                    <button @click="deleteQuiz" class="rounded-xl border-2 border-red-300 p-2.5 text-red-600 hover:bg-red-50 transition-colors">
                        <Trash2 :size="18" />
                    </button>
                </div>
            </div>

            <div class="mx-auto max-w-3xl space-y-6">
                <div class="rounded-2xl border-2 border-gray-200 bg-white p-8 text-center">
                    <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-indigo-50">
                        <FileQuestion :size="40" class="text-indigo-600" />
                    </div>

                    <span :class="['inline-flex items-center rounded-lg px-3 py-1.5 text-sm font-medium border-2 mb-4', getStatusBadge(quiz.status).class]">
                        {{ getStatusBadge(quiz.status).label }}
                    </span>

                    <h1 class="text-2xl font-semibold text-gray-900 mb-2">{{ quiz.title }}</h1>
                    <p v-if="quiz.description" class="text-gray-600 font-light mb-6">{{ quiz.description }}</p>

                    <div v-if="quiz.upload" class="inline-flex items-center gap-2 text-sm text-gray-500 font-light">
                        <span>Źródło:</span>
                        <Link :href="`/uploads/${quiz.upload.id}`" class="text-indigo-600 hover:text-indigo-700 flex items-center gap-1">
                            {{ quiz.upload.ai_title || quiz.upload.original_name }}
                            <ExternalLink :size="12" />
                        </Link>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-2xl border-2 border-gray-200 bg-white p-5 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-indigo-50">
                            <FileQuestion :size="24" class="text-indigo-600" />
                        </div>
                        <p class="text-2xl font-light text-gray-900 tabular-nums">{{ quiz.questions?.length || 0 }}</p>
                        <p class="text-sm text-gray-500 font-light">pytań</p>
                    </div>
                    <div class="rounded-2xl border-2 border-gray-200 bg-white p-5 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-green-50">
                            <Target :size="24" class="text-green-600" />
                        </div>
                        <p class="text-2xl font-light text-gray-900 tabular-nums">{{ quiz.passing_score || 60 }}%</p>
                        <p class="text-sm text-gray-500 font-light">próg zaliczenia</p>
                    </div>
                    <div class="rounded-2xl border-2 border-gray-200 bg-white p-5 text-center">
                        <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-yellow-50">
                            <Clock :size="24" class="text-yellow-600" />
                        </div>
                        <p class="text-2xl font-light text-gray-900">~{{ Math.ceil((quiz.questions?.length || 0) * 0.5) }}</p>
                        <p class="text-sm text-gray-500 font-light">minut</p>
                    </div>
                </div>

                <div v-if="quiz.status !== 'completed'" class="rounded-2xl border-2 border-indigo-200 bg-indigo-50 p-6">
                    <h3 class="font-semibold text-indigo-900 mb-3">Jak to działa?</h3>
                    <ul class="space-y-2 text-sm text-indigo-800 font-light">
                        <li>• Odpowiadasz na pytania wielokrotnego wyboru</li>
                        <li>• Na każde pytanie jest tylko jedna poprawna odpowiedź</li>
                        <li>• Po zakończeniu zobaczysz wynik i wyjaśnienia</li>
                        <li>• Możesz powtórzyć quiz w dowolnym momencie</li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Floating Action Button for unsolved quiz -->
        <div v-if="quiz.status !== 'completed'" class="sticky bottom-6 z-40 flex justify-center mt-6">
            <Link
                :href="`/quizzes/${quiz.id}/take`"
                class="inline-flex items-center gap-2 rounded-full bg-indigo-600 px-8 py-4 text-base font-semibold text-white hover:bg-indigo-700 transition-all shadow-lg hover:shadow-xl"
            >
                <Play :size="20" />
                {{ quiz.status === 'in_progress' ? 'Kontynuuj quiz' : 'Rozpocznij quiz' }}
            </Link>
        </div>
    </DashboardLayout>
</template>

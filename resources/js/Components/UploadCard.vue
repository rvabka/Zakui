<script setup>
/**
 * UploadCard - Reusable card component for displaying uploads/materials
 */
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import {
    FileText,
    Brain,
    Zap,
    Clock,
    Image as ImageIcon,
    CheckCircle,
    Loader,
    AlertCircle,
    ArrowUpRight,
    Play,
    Calendar,
    ExternalLink,
} from "lucide-vue-next";
import MaterialIcons from "@/Components/MaterialIcons.vue";

const props = defineProps({
    upload: {
        type: Object,
        required: true,
    },
    // Variant: 'default' | 'compact' | 'dashboard'
    variant: {
        type: String,
        default: "default",
    },
    // Show progress bar
    showProgress: {
        type: Boolean,
        default: true,
    },
    // Show action buttons
    showActions: {
        type: Boolean,
        default: true,
    },
});

const getFileIcon = (mimeType) => {
    if (mimeType?.startsWith("image/")) return ImageIcon;
    if (mimeType === "application/pdf") return FileText;
    return FileText;
};

const getStatusConfig = (status) => {
    const configs = {
        completed: {
            icon: CheckCircle,
            label: "Gotowe",
            color: "text-green-600",
            bg: "bg-green-50",
        },
        processing: {
            icon: Loader,
            label: "Przetwarzanie...",
            color: "text-blue-600",
            bg: "bg-blue-50",
            animate: true,
        },
        pending: {
            icon: Clock,
            label: "W kolejce",
            color: "text-gray-600",
            bg: "bg-gray-50",
        },
        failed: {
            icon: AlertCircle,
            label: "Błąd",
            color: "text-red-600",
            bg: "bg-red-50",
        },
    };
    return configs[status] || configs.completed;
};

const formatDate = (date) => {
    if (!date) return "";
    const now = new Date();
    const uploadDate = new Date(date);
    const diffInSeconds = Math.floor((now - uploadDate) / 1000);

    if (diffInSeconds < 60) return "przed chwilą";
    if (diffInSeconds < 3600)
        return `${Math.floor(diffInSeconds / 60)} min temu`;
    if (diffInSeconds < 86400)
        return `${Math.floor(diffInSeconds / 3600)}h temu`;

    return uploadDate.toLocaleDateString("pl-PL", {
        day: "numeric",
        month: "short",
        year: "numeric",
    });
};

const displayTitle = computed(() => {
    return props.upload.ai_title || props.upload.filename || "Bez tytułu";
});

const uploadUrl = computed(() => {
    return props.upload.urls?.hub || `/uploads/${props.upload.id}`;
});

const reviewUrl = computed(() => {
    return props.upload.urls?.review || null;
});

const hasProgress = computed(() => {
    return (
        props.upload.status === "completed" &&
        props.upload.materials?.flashcards > 0 &&
        props.upload.progress?.flashcards
    );
});

const progressPercent = computed(() => {
    return props.upload.progress?.flashcards?.percent || 0;
});
</script>

<template>
    <Link
        :href="uploadUrl"
        class="group bg-white dark:bg-gray-800 rounded-xl border-2 border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-600 hover:shadow-lg transition-all block"
    >
        <div class="p-5 flex flex-col h-full">
            <!-- Header -->
            <div class="flex items-start gap-3 mb-4">
                <div
                    class="rounded-lg bg-indigo-50 dark:bg-indigo-900/30 p-2.5 flex-shrink-0"
                >
                    <component
                        :is="getFileIcon(upload.mime_type)"
                        :size="variant === 'compact' ? 20 : 24"
                        class="text-indigo-600 dark:text-indigo-400"
                    />
                </div>
                <div class="flex-1 min-w-0">
                    <h3
                        :class="[
                            'text-gray-900 dark:text-white line-clamp-2 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors leading-tight',
                            variant === 'compact'
                                ? 'text-sm font-medium'
                                : 'text-[15px] font-light',
                        ]"
                    >
                        {{ displayTitle }}
                    </h3>
                    <div
                        v-if="variant !== 'compact'"
                        class="flex items-center gap-1.5 mt-2"
                    >
                        <Calendar
                            :size="14"
                            class="text-gray-400 dark:text-gray-500"
                        />
                        <p
                            class="text-xs text-gray-500 dark:text-gray-400 font-light"
                        >
                            {{
                                formatDate(
                                    upload.updated_at || upload.created_at,
                                )
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Status: Processing -->
            <div
                v-if="
                    upload.status === 'processing' ||
                    upload.status === 'pending'
                "
                class="flex items-center gap-2 text-gray-500 dark:text-gray-400 mb-3"
            >
                <Loader :size="14" class="animate-spin" />
                <span class="text-xs font-light">Przetwarzanie...</span>
            </div>

            <!-- Materials Icons -->
            <div v-else-if="upload.status === 'completed'" class="mb-3">
                <MaterialIcons
                    :materials="upload.materials"
                    :show-pending="true"
                    :has-requested-summary="upload.has_requested_summary"
                    :has-requested-flashcards="upload.has_requested_flashcards"
                    :has-requested-quiz="upload.has_requested_quiz"
                    :has-requested-podcast="upload.has_requested_podcast"
                    :summary-ready="upload.summary_ready"
                    :flashcards-ready="upload.flashcards_ready"
                    :quiz-ready="upload.quiz_ready"
                    :podcast-status="upload.podcast_status"
                />
            </div>

            <!-- Progress Bar -->
            <div v-if="showProgress && hasProgress" class="mb-4">
                <div
                    class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-400 mb-2"
                >
                    <span class="font-medium">Postęp</span>
                    <span class="font-semibold">{{ progressPercent }}%</span>
                </div>
                <div
                    class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2"
                >
                    <div
                        class="bg-indigo-600 h-2 rounded-full transition-all duration-300"
                        :style="{ width: `${progressPercent}%` }"
                    ></div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div
                v-if="showActions && upload.status === 'completed'"
                class="flex gap-2 mt-auto"
            >
                <a
                    v-if="reviewUrl"
                    :href="reviewUrl"
                    @click.stop
                    class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-indigo-600 text-white dark:text-white rounded-lg text-sm font-semibold hover:bg-indigo-700 transition-colors"
                >
                    <Play :size="16" />
                    Ucz się
                </a>
                <a
                    :href="uploadUrl"
                    class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 border-2 border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg text-sm font-semibold hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                >
                    <ExternalLink :size="16" />
                    Otwórz
                </a>
            </div>

            <!-- Compact Footer (for list view) -->
            <div
                v-if="variant === 'compact'"
                class="flex items-center justify-between text-xs pt-3 border-t border-gray-100 dark:border-gray-700"
            >
                <span class="text-gray-400 dark:text-gray-500 font-light">
                    {{ formatDate(upload.created_at) }}
                </span>
                <span
                    class="text-indigo-600 dark:text-indigo-400 font-medium group-hover:underline flex items-center gap-1"
                >
                    Otwórz
                    <ArrowUpRight :size="12" />
                </span>
            </div>
        </div>
    </Link>
</template>

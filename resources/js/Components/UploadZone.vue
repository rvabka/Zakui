<script setup>
import { Upload } from "lucide-vue-next";

const emit = defineEmits(["file-selected"]);

const handleFileChange = (e) => {
    emit("file-selected", e);
};
</script>

<template>
    <label class="group block cursor-pointer">
        <input
            type="file"
            class="hidden"
            accept=".pdf,.jpg,.jpeg,.png"
            @change="handleFileChange"
        />
        <div
            class="border-2 border-dashed border-gray-200 rounded-xl p-12 text-center transition-colors group-hover:border-gray-400"
        >
            <Upload
                :size="40"
                class="mx-auto mb-4 text-indigo-500 group-hover:text-indigo-600 transition-colors"
                stroke-width="1.5"
            />
            <p class="text-gray-900 font-light mb-1">
                Przeciągnij plik lub kliknij
            </p>
            <p class="text-sm text-indigo-500">PDF, PNG, JPG · max 10MB</p>
        </div>
    </label>
</template>

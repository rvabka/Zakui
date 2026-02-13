<script setup>
import { ref } from "vue";
import { Upload, FileText, Image } from "lucide-vue-next";
import Button from "@/Components/Button.vue";

const isDragging = ref(false);
const fileInput = ref(null);

const handleDragOver = (e) => {
    e.preventDefault();
    isDragging.value = true;
};

const handleDragLeave = () => {
    isDragging.value = false;
};

const handleDrop = (e) => {
    e.preventDefault();
    isDragging.value = false;
    const files = e.dataTransfer.files;
    handleFiles(files);
};

const handleFileSelect = (e) => {
    const files = e.target.files;
    handleFiles(files);
};

const handleFiles = (files) => {
    // console.log("Files:", files);
    // TODO: Handle file upload
};

const openFileDialog = () => {
    fileInput.value.click();
};
</script>

<template>
    <div
        @dragover="handleDragOver"
        @dragleave="handleDragLeave"
        @drop="handleDrop"
        :class="[
            'relative rounded-2xl border-2 border-dashed p-12 text-center transition-all',
            isDragging
                ? 'border-indigo-500 bg-indigo-50'
                : 'border-gray-300 bg-white hover:border-indigo-400 hover:bg-gray-50',
        ]"
    >
        <input
            ref="fileInput"
            type="file"
            class="hidden"
            multiple
            accept=".pdf,.jpg,.jpeg,.png"
            @change="handleFileSelect"
        />

        <div class="mx-auto flex flex-col items-center">
            <div
                :class="[
                    'mb-4 rounded-full p-4',
                    isDragging ? 'bg-indigo-100' : 'bg-gray-100',
                ]"
            >
                <Upload
                    :size="48"
                    :class="[
                        isDragging ? 'text-indigo-600' : 'text-gray-400',
                    ]"
                />
            </div>

            <h3 class="mb-2 text-xl font-semibold text-gray-900">
                Prześlij pliki
            </h3>
            <p class="mb-6 text-sm text-gray-600">
                Przeciągnij i upuść pliki lub kliknij aby wybrać
            </p>

            <Button variant="primary" @click="openFileDialog">
                Wybierz pliki
            </Button>

            <div class="mt-6 flex items-center gap-6 text-sm text-gray-500">
                <div class="flex items-center gap-2">
                    <FileText :size="16" />
                    <span>PDF</span>
                </div>
                <div class="flex items-center gap-2">
                    <Image :size="16" />
                    <span>JPG, PNG</span>
                </div>
            </div>
        </div>
    </div>
</template>
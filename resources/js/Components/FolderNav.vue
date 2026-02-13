<script setup>
import { Link } from '@inertiajs/vue3';
import { Folder } from 'lucide-vue-next';

const props = defineProps({
    folders: { type: Array, default: () => [] },
    currentFolderId: { type: Number, default: null },
    baseUrl: { type: String, default: '/uploads' },
    draggedUpload: { type: Object, default: null },
    dropTargetFolder: { type: Number, default: null },
});

const emit = defineEmits(['folderDragOver', 'folderDragLeave', 'folderDrop']);

const handleDragOver = (e, folderId) => {
    if (props.draggedUpload) {
        e.preventDefault();
        emit('folderDragOver', folderId);
    }
};

const handleDragLeave = () => {
    emit('folderDragLeave');
};

const handleDrop = (e, folderId) => {
    e.preventDefault();
    emit('folderDrop', folderId);
};
</script>

<template>
    <div v-if="folders && folders.length > 0" class="flex items-center gap-2">
        <!-- Separator -->
        <div class="h-6 w-px bg-gray-300"></div>

        <!-- All materials (no folder) -->
        <button
            @click="$inertia.get(baseUrl)"
            @dragover="handleDragOver($event, null)"
            @dragleave="handleDragLeave"
            @drop="handleDrop($event, null)"
            :class="[
                'px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-1.5',
                dropTargetFolder === null && draggedUpload ? 'ring-2 ring-indigo-500 bg-indigo-50' : '',
                !currentFolderId && !draggedUpload ? 'bg-indigo-100 text-indigo-700' : 'bg-white border border-gray-200 text-gray-600 hover:border-indigo-300'
            ]"
        >
            <Folder :size="14" />
            Wszystkie
        </button>

        <!-- Folder buttons -->
        <button
            v-for="folder in folders"
            :key="folder.id"
            @click="$inertia.get(`${baseUrl}?folder=${folder.id}`)"
            @dragover="handleDragOver($event, folder.id)"
            @dragleave="handleDragLeave"
            @drop="handleDrop($event, folder.id)"
            :class="[
                'px-3 py-1.5 rounded-lg text-sm font-medium transition-all flex items-center gap-1.5',
                dropTargetFolder === folder.id ? 'ring-2 ring-indigo-500 bg-indigo-50 scale-105' : '',
                currentFolderId === folder.id && !draggedUpload ? 'bg-indigo-100 text-indigo-700' : 'bg-white border border-gray-200 text-gray-600 hover:border-indigo-300'
            ]"
        >
            <div class="w-2 h-2 rounded-full" :style="{ backgroundColor: folder.color }"></div>
            {{ folder.name }}
            <span class="text-xs opacity-60">{{ folder.uploads_count }}</span>
        </button>
    </div>
</template>

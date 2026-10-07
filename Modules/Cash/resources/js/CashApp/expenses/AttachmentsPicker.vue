<script setup>
import Button from "primevue/button";
import FileUpload from "primevue/fileupload";
import Message from "primevue/message";
import {ref} from "vue";
import {attachmentIcon, fileUploadMessages, formatFileSize} from "./attachments.js";

const props = defineProps({
    attachmentRules: {
        type: Object,
        required: true,
    },
    fileLimit: {
        type: Number,
        default: null,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['change']);

const fileUpload = ref(null);

defineExpose({
    clear: () => fileUpload.value?.clear(),
});
</script>

<template>
    <FileUpload
        ref="fileUpload"
        mode="advanced"
        :multiple="true"
        :auto="false"
        :showUploadButton="false"
        :showCancelButton="false"
        :fileLimit="fileLimit ?? attachmentRules.max_files"
        :maxFileSize="attachmentRules.max_size_kb * 1024"
        :accept="attachmentRules.mime_types.join(',')"
        :disabled="disabled"
        :chooseLabel="fileUploadMessages.chooseLabel"
        :invalidFileSizeMessage="fileUploadMessages.invalidFileSizeMessage"
        :invalidFileTypeMessage="fileUploadMessages.invalidFileTypeMessage"
        :invalidFileLimitMessage="fileUploadMessages.invalidFileLimitMessage"
        :chooseButtonProps="{size: 'small', severity: 'secondary'}"
        @select="emit('change', [...$event.files])"
        @remove="emit('change', [...$event.files])"
        @clear="emit('change', [])"
    >
        <template #content="{ files, messages, removeFileCallback }">
            <Message v-for="message of messages" :key="message" severity="error" size="small">{{ message }}</Message>
            <ul v-if="files.length > 0" class="flex flex-col gap-2">
                <li v-for="(file, index) in files" :key="file.name + file.type + file.size"
                    class="flex items-center gap-3">
                    <img v-if="file.objectURL" :src="file.objectURL" alt=""
                         class="h-10 w-10 shrink-0 rounded object-cover"/>
                    <span v-else
                          class="flex h-10 w-10 shrink-0 items-center justify-center rounded bg-gray-100 text-gray-500">
                        <i :class="attachmentIcon(file.type)" class="text-xl"/>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm font-medium" :title="file.name">{{ file.name }}</div>
                        <div class="text-xs text-gray-500">{{ formatFileSize(file.size) }}</div>
                    </div>
                    <Button icon="pi pi-times" title="Убрать" variant="text" rounded size="small" severity="danger"
                            :disabled="disabled" @click="removeFileCallback(index)"/>
                </li>
            </ul>
        </template>
        <template #empty>
            <slot name="empty"/>
        </template>
    </FileUpload>
</template>

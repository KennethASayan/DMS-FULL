<script setup lang="ts">
import { defineProps, PropType } from 'vue';
import {
  ToastRoot,
  ToastProvider,
  ToastViewport,
  ToastTitle,
  ToastDescription
} from 'reka-ui';

interface Toast {
  id: string | number;
  title: string;
  description: string;
  type?: 'success' | 'error' | 'warning' | 'info';
}

const props = defineProps({
  toasts: {
    type: Array as PropType<Toast[]>,
    default: () => [],
  },
});
</script>

<template>
  <ToastProvider>
    <ToastRoot
      v-for="toast in toasts"
      :key="toast.id"
      :open="true"
      class="bg-emerald-100 rounded-lg shadow-lg border border-emerald-200 p-4 grid grid-cols-[1fr,auto] gap-3 items-start
            transform transition-all duration-300 ease-in-out
            hover:scale-105
            data-[state=open]:animate-toast-slide-in
            data-[state=closed]:animate-toast-slide-out
            data-[swipe=move]:translate-x-[var(--reka-toast-swipe-move-x)]
            data-[swipe=cancel]:translate-x-0
            data-[swipe=end]:animate-swipe-out
            md:max-w-md w-full mx-auto"
    >
      <div class="flex flex-col gap-1">
        <ToastTitle
          class="font-semibold text-emerald-800 text-base"
        >
          {{ toast.title }}
        </ToastTitle>
        <ToastDescription
          class="text-emerald-700 text-sm leading-relaxed"
        >
          {{ toast.description }}
        </ToastDescription>
      </div>

    </ToastRoot>

  <ToastViewport
       class="fixed z-[99999] top-4 left-1/2 -translate-x-1/2 flex flex-col gap-3 w-full max-w-[420px] m-0
              list-none  outline-none pointer-events-none"
  />
  </ToastProvider>
</template>
